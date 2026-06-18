<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'key' => ['sometimes', 'string', 'max:255'],
            'locale' => ['sometimes', 'string', 'max:10', Rule::exists('languages', 'code')],
            'content' => ['sometimes', 'string'],
            'description' => ['nullable', 'string', 'max:500'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:50', Rule::exists('tags', 'slug')],
        ];
    }
}
