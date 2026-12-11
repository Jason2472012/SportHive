<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\User;
use App\Models\UserSportProfile;
use App\Rules\ValidEmailDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlayerProfileController extends Controller
{
    /**
     * Display a player's public community profile (skills per sport, rating summary, and recent reviews).
     */
    public function show(Request $request, User $user): View|JsonResponse
    {
        $user->load([
            'sportProfiles.sport',
            'sportProfiles.skillLevel',
            'ratingsReceived' => fn ($q) => $q->with(['rater', 'room'])->latest('created_at')->limit(5),
        ]);

        $joinedRoomsCount = $user->roomMemberships()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'initial' => strtoupper(mb_substr($user->name ?: 'P', 0, 1)),
                'photo_url' => $user->photo_url,
                'role' => $user->role,
                'rating_avg' => number_format((float) ($user->rating_avg ?? 0), 1),
                'rating_count' => (int) ($user->rating_count ?? 0),
                'joined_rooms_count' => $joinedRoomsCount,
                'member_since' => $user->created_at?->format('M Y') ?? '-',
                'profile_url' => route('players.show', $user),
                'sport_profiles' => $user->sportProfiles->map(fn ($profile) => [
                    'sport_name' => $profile->sport?->name ?? 'Olahraga',
                    'skill_name' => $profile->skillLevel?->name ?? 'Belum diatur',
                    'is_favorite' => (bool) $profile->is_favorite,
                ])->values(),
                'recent_ratings' => $user->ratingsReceived->map(fn ($rating) => [
                    'stars' => (int) $rating->stars,
                    'comment' => $rating->comment,
                    'rater_name' => $rating->rater?->name ?? 'Pemain',
                    'room_title' => $rating->room?->title ?? 'Sesi Bermain',
                    'created_at' => $rating->created_at?->format('d M Y') ?? '-',
                ])->values(),
            ]);
        }

        return view('players.show', [
            'player' => $user,
            'joinedRoomsCount' => $joinedRoomsCount,
        ]);
    }

    /**
     * Tampilkan halaman Kelola Profil Pemain beserta daftar skill level olahraga.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $sportProfiles = UserSportProfile::query()
            ->where('user_id', $user->id)
            ->with([
                'sport.skillLevels' => fn ($q) => $q->orderBy('level_order'),
                'skillLevel',
            ])
            ->get()
            ->sortBy(fn ($profile) => $profile->sport?->name ?? '');

        $existingSportIds = $sportProfiles->pluck('sport_id')->all();

        $availableSports = Sport::query()
            ->where('is_active', true)
            ->whereHas('skillLevels')
            ->whereNotIn('id', $existingSportIds)
            ->with(['skillLevels' => fn ($q) => $q->orderBy('level_order')])
            ->orderBy('name')
            ->get();

        return view('profile.edit', [
            'user' => $user,
            'sportProfiles' => $sportProfiles,
            'availableSports' => $availableSports,
        ]);
    }

    /**
     * Perbarui data profil dasar (nama, email, telepon, foto, password).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', new ValidEmailDomain(), Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'remove_photo' => ['nullable', 'boolean'],
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules);

        $photoUrl = $user->photo_url;

        if ($request->boolean('remove_photo')) {
            $this->deleteOldLocalPhoto($photoUrl);
            $photoUrl = null;
        }

        if ($request->hasFile('photo')) {
            $this->deleteOldLocalPhoto($photoUrl);
            $path = $request->file('photo')->store('avatars', 'public');
            $photoUrl = Storage::url($path);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->photo_url = $photoUrl;

        if (! empty($validated['password'])) {
            $user->password_hash = Hash::make($validated['password']);
        }

        $user->save();

        if (Schema::hasTable('activity_logs')) {
            ActivityLog::recordLog(
                $user->id,
                'PROFILE_UPDATE',
                "Pengguna {$user->name} memperbarui profil akun.",
                $request->ip()
            );
        }

        return redirect()->route('profile.edit')->with('success', 'Profil pemain berhasil diperbarui.');
    }

    /**
     * Tambahkan cabang olahraga & skill level baru ke profil pemain.
     */
    public function storeSport(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'sport_id' => ['required', 'integer', Rule::exists('sports', 'id')->where('is_active', true)],
            'skill_level_id' => [
                'required',
                'integer',
                Rule::exists('sport_skill_levels', 'id')->where('sport_id', (int) $request->input('sport_id')),
            ],
            'is_favorite' => ['nullable', 'boolean'],
        ]);

        $sportId = (int) $validated['sport_id'];
        $skillLevelId = (int) $validated['skill_level_id'];
        $isFavorite = $request->boolean('is_favorite');

        $exists = UserSportProfile::query()
            ->where('user_id', $user->id)
            ->where('sport_id', $sportId)
            ->exists();

        if ($exists) {
            UserSportProfile::query()
                ->where('user_id', $user->id)
                ->where('sport_id', $sportId)
                ->update([
                    'skill_level_id' => $skillLevelId,
                    'is_favorite' => $isFavorite,
                ]);
        } else {
            UserSportProfile::query()->create([
                'user_id' => $user->id,
                'sport_id' => $sportId,
                'skill_level_id' => $skillLevelId,
                'is_favorite' => $isFavorite,
            ]);
        }

        $sport = Sport::find($sportId);
        $level = SportSkillLevel::find($skillLevelId);

        if (Schema::hasTable('activity_logs')) {
            ActivityLog::recordLog(
                $user->id,
                'SPORT_PROFILE_ADD',
                "Menambahkan profil olahraga {$sport?->name} dengan level {$level?->name}.",
                $request->ip()
            );
        }

        return redirect()->route('profile.edit')->with('success', "Skill level {$sport?->name} berhasil ditambahkan.");
    }

    /**
     * Ubah skill level atau status favorit cabang olahraga pemain.
     */
    public function updateSport(Request $request, Sport $sport): RedirectResponse
    {
        $user = $request->user();

        $exists = UserSportProfile::query()
            ->where('user_id', $user->id)
            ->where('sport_id', $sport->id)
            ->exists();

        if (! $exists) {
            return redirect()->route('profile.edit')->with('error', 'Profil olahraga tidak ditemukan.');
        }

        $validated = $request->validate([
            'skill_level_id' => [
                'required',
                'integer',
                Rule::exists('sport_skill_levels', 'id')->where('sport_id', $sport->id),
            ],
            'is_favorite' => ['nullable', 'boolean'],
        ]);

        $skillLevelId = (int) $validated['skill_level_id'];
        $isFavorite = $request->boolean('is_favorite');

        UserSportProfile::query()
            ->where('user_id', $user->id)
            ->where('sport_id', $sport->id)
            ->update([
                'skill_level_id' => $skillLevelId,
                'is_favorite' => $isFavorite,
            ]);

        $level = SportSkillLevel::find($skillLevelId);

        if (Schema::hasTable('activity_logs')) {
            ActivityLog::recordLog(
                $user->id,
                'SPORT_PROFILE_UPDATE',
                "Mengubah skill level {$sport->name} menjadi {$level?->name}.",
                $request->ip()
            );
        }

        return redirect()->route('profile.edit')->with('success', "Skill level {$sport->name} berhasil diperbarui.");
    }

    /**
     * Hapus cabang olahraga & skill level dari profil pemain.
     */
    public function destroySport(Request $request, Sport $sport): RedirectResponse
    {
        $user = $request->user();

        $deleted = UserSportProfile::query()
            ->where('user_id', $user->id)
            ->where('sport_id', $sport->id)
            ->delete();

        if (! $deleted) {
            return redirect()->route('profile.edit')->with('error', 'Profil olahraga tidak ditemukan.');
        }

        if (Schema::hasTable('activity_logs')) {
            ActivityLog::recordLog(
                $user->id,
                'SPORT_PROFILE_DELETE',
                "Menghapus profil olahraga {$sport->name}.",
                $request->ip()
            );
        }

        return redirect()->route('profile.edit')->with('success', "Skill level {$sport->name} berhasil dihapus dari profil.");
    }

    private function deleteOldLocalPhoto(?string $photoUrl): void
    {
        if (! $photoUrl || ! str_starts_with($photoUrl, '/storage/')) {
            return;
        }

        $relativePath = substr($photoUrl, strlen('/storage/'));
        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
