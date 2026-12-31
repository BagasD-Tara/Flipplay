<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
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

    // 3. form request validation
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],
            'media_type' => ['required', 'string', 'in:Streaming Video,Digital Reading'],
            'category' => ['required', 'string', 'max:100'],
            'genre' => ['required', 'string', 'max:255'],
            'release_year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['required', 'numeric', 'min:0', 'max:10'],
            'synopsis' => ['required', 'string'],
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
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah terdaftar dan tidak boleh duplikat.',
            'media_type.required' => 'Jenis layanan media wajib diisi.',
            'media_type.in' => 'Jenis layanan media harus berupa Streaming Video atau Digital Reading.',
            'category.required' => 'Kategori media wajib diisi.',
            'genre.required' => 'Genre media wajib diisi.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'rating.required' => 'Rating media wajib diisi.',
            'rating.min' => 'Rating minimal adalah 0.',
            'rating.max' => 'Rating maksimal adalah 10.',
            'synopsis.required' => 'Sinopsis media wajib diisi.',
            'thumbnail.image' => 'Thumbnail harus berupa file gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail harus jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran maksimal thumbnail adalah 2 MB (2048 KB).',
        ];
    }
}

