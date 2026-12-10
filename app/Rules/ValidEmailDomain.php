<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidEmailDomain implements ValidationRule
{
    /**
     * Common domain typos mapped to the intended provider domain.
     *
     * @var array<string, string>
     */
    private const TYPO_SUGGESTIONS = [
        'gmail.co' => 'gmail.com',
        'gmail.con' => 'gmail.com',
        'gmail.cm' => 'gmail.com',
        'gmail.om' => 'gmail.com',
        'gamil.com' => 'gmail.com',
        'gmial.com' => 'gmail.com',
        'gmal.com' => 'gmail.com',
        'gmaill.com' => 'gmail.com',
        'yahoo.co' => 'yahoo.com',
        'yahoo.con' => 'yahoo.com',
        'yaho.com' => 'yahoo.com',
        'yhoo.com' => 'yahoo.com',
        'hotmail.co' => 'hotmail.com',
        'hotmail.con' => 'hotmail.com',
        'hotmal.com' => 'hotmail.com',
        'outlook.co' => 'outlook.com',
        'outlook.con' => 'outlook.com',
        'outlok.com' => 'outlook.com',
        'icloud.co' => 'icloud.com',
        'icloud.con' => 'icloud.com',
        'iclod.com' => 'icloud.com',
    ];

    /**
     * Validate that the email has a proper domain + TLD, isn't a common typo,
     * and resolves in DNS (MX/A record) outside automated tests.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));

        if (! preg_match('/^[^\s@]+@([a-z0-9-]+\.)+[a-z]{2,}$/', $email)) {
            $fail('Format email tidak valid. Gunakan email aktif seperti nama@gmail.com.');

            return;
        }

        [, $domain] = explode('@', $email, 2);

        if (isset(self::TYPO_SUGGESTIONS[$domain])) {
            $suggestion = self::TYPO_SUGGESTIONS[$domain];
            $fail("Domain email '@{$domain}' tidak valid. Apakah maksud Anda '@{$suggestion}'?");

            return;
        }

        if (! app()->environment('testing')) {
            $hasDns = checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
            if (! $hasDns) {
                $fail("Domain email '@{$domain}' tidak ditemukan atau tidak dapat menerima email.");
            }
        }
    }

    /**
     * Expose typo map so Blade views can enforce matching client-side checks.
     *
     * @return array<string, string>
     */
    public static function typoSuggestions(): array
    {
        return self::TYPO_SUGGESTIONS;
    }
}
