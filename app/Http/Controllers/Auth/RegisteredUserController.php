<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\User;
use App\Models\UserSportProfile;
use App\Rules\ValidEmailDomain;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $sports = Sport::query()
            ->where('is_active', true)
            ->with(['skillLevels' => fn ($q) => $q->orderBy('level_order')])
            ->orderBy('name')
            ->get();

        return view('auth.register', [
            'sports' => $sports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', new ValidEmailDomain(), Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'sports' => ['nullable', 'array'],
        ]);

        $selectedSports = $this->extractAndValidateSportProfiles($request);

        $user = DB::transaction(function () use ($validated, $selectedSports, $request) {
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;
            $user->password_hash = Hash::make($validated['password']);
            $user->role = 'PLAYER';
            $user->is_active = true;
            $user->save();

            foreach ($selectedSports as $profile) {
                UserSportProfile::query()->create([
                    'user_id' => $user->id,
                    'sport_id' => $profile['sport_id'],
                    'skill_level_id' => $profile['skill_level_id'],
                    'is_favorite' => $profile['is_favorite'],
                ]);
            }

            if (Schema::hasTable('activity_logs')) {
                ActivityLog::recordLog(
                    $user->id,
                    'AUTH_REGISTER',
                    "Pengguna baru {$user->name} ({$user->email}) mendaftar sebagai PLAYER.",
                    $request->ip()
                );
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('register.success');
    }

    public function success(Request $request): View
    {
        $user = $request->user()->loadMissing(['sportProfiles.sport', 'sportProfiles.skillLevel']);

        return view('auth.register-success', [
            'user' => $user,
        ]);
    }

    /**
     * Normalize and validate selected sport & skill level (self-rating) entries.
     *
     * @return array<int, array{sport_id: int, skill_level_id: int, is_favorite: bool}>
     */
    private function extractAndValidateSportProfiles(Request $request): array
    {
        $selectableSports = Sport::query()
            ->where('is_active', true)
            ->whereHas('skillLevels')
            ->pluck('id')
            ->all();

        $rawSports = $request->input('sports', []);
        $normalized = [];

        if (is_array($rawSports)) {
            foreach ($rawSports as $key => $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                // Supports keyed form input sports[sport_id][selected]=1 and list input [['sport_id'=>..]]
                $sportId = isset($entry['sport_id']) ? (int) $entry['sport_id'] : (int) $key;
                $isSelected = isset($entry['sport_id']) || ! empty($entry['selected']);

                if (! $isSelected || $sportId <= 0) {
                    continue;
                }

                $skillLevelId = isset($entry['skill_level_id']) ? (int) $entry['skill_level_id'] : 0;

                if (! in_array($sportId, $selectableSports, true)) {
                    throw ValidationException::withMessages([
                        'sports' => 'Cabang olahraga yang dipilih tidak valid atau sedang nonaktif.',
                    ]);
                }

                $skillExists = $skillLevelId > 0 && SportSkillLevel::query()
                    ->where('id', $skillLevelId)
                    ->where('sport_id', $sportId)
                    ->exists();

                if (! $skillExists) {
                    throw ValidationException::withMessages([
                        'sports' => 'Silakan pilih skill level (self-rating) yang valid untuk setiap cabang olahraga yang dipilih.',
                    ]);
                }

                $normalized[$sportId] = [
                    'sport_id' => $sportId,
                    'skill_level_id' => $skillLevelId,
                    'is_favorite' => ! empty($entry['is_favorite']),
                ];
            }
        }

        if ($selectableSports !== [] && $normalized === []) {
            throw ValidationException::withMessages([
                'sports' => 'Pilih minimal satu cabang olahraga dan skill level (self-rating) Anda.',
            ]);
        }

        return array_values($normalized);
    }
}
