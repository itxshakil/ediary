<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\TagList;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class TagsThatFit implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (array_any(TagList::parse($value), static fn (string $tag): bool => mb_strlen($tag) > TagList::LONGEST_TAG)) {
            $fail('A tag can have up to ' . TagList::LONGEST_TAG . ' characters.');
        }
    }
}
