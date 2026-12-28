<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Turns away temporary mail services, whose inboxes are gone when a password reset is needed. The
 * public-domain list lives in the project, so no address is sent anywhere; a monthly pull request
 * updates it (.github/workflows/temporary-mail.yml).
 */
final class LastingEmail implements ValidationRule
{
    public static function listPath(): string
    {
        return resource_path('data/temporary-mail-domains.txt');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = is_string($value) ? mb_strtolower(Str::afterLast($value, '@')) : '';
        $listed = "\n" . File::get(self::listPath());

        // The services hand out subdomains too, so a.b.example is also looked up as b.example.
        for (; str_contains($domain, '.'); $domain = Str::after($domain, '.')) {
            if (str_contains($listed, "\n{$domain}\n")) {
                $fail("Please use an email you can keep. You'll need it if you forget your password.");

                return;
            }
        }
    }
}
