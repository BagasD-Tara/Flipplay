<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('available') && is_string($this->input('available'))) {
            $parsed = filter_var($this->input('available'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                $this->merge(['available' => $parsed]);
            }
        }
    }

    public function rules(): array
    {
        $media = $this->route('media');

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($media),
            ],
            'media_type' => ['sometimes', 'required', 'string', 'in:Streaming Video,Digital Reading'],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'genre' => ['sometimes', 'required', 'string', 'max:255'],
            'release_year' => ['sometimes', 'required', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['sometimes', 'required', 'numeric', 'min:0', 'max:10'],
            'synopsis' => ['sometimes', 'required', 'string'],
            'available' => ['sometimes', 'boolean'],
            'total_episodes' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'studio' => ['nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'total_chapters' => ['nullable', 'integer', 'min:1'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media tidak boleh kosong.',
            'title.unique' => 'Judul media sudah digunakan oleh media lain.',
            'media_type.in' => 'Jenis layanan media harus berupa Streaming Video atau Digital Reading.',
            'rating.min' => 'Rating minimal adalah 0.',
            'rating.max' => 'Rating maksimal adalah 10.',
            'thumbnail.image' => 'Thumbnail harus berupa file gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail harus jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran maksimal thumbnail adalah 2 MB (2048 KB).',
        ];
    }
}

