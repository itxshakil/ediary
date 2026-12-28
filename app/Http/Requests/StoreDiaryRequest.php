<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Mood;
use App\Enums\Privacy;
use App\Rules\TagsThatFit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreDiaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'entry' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'mood' => ['nullable', Rule::enum(Mood::class)],
            'tags' => ['nullable', 'string', new TagsThatFit()],
            'privacy' => ['nullable', Rule::enum(Privacy::class)],
            'is_featured' => ['nullable', 'boolean'],
            'allow_comments' => ['nullable', 'boolean'],
            'created_at' => ['nullable', 'date', 'after:1899-12-30'],
            // The day it is about, on the writer's own calendar.
            'written_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:' . $this->user()->localDay()->toDateString()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'written_on.before_or_equal' => "That day hasn't happened yet.",
            'written_on.after_or_equal' => 'Entries can go back to 1900.',
        ];
    }
}
