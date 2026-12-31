<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadThumbnailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'thumbnail' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'thumbnail.required' => 'File thumbnail wajib diunggah.',
            'thumbnail.image' => 'Thumbnail harus berupa file gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail harus jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran maksimal thumbnail adalah 2 MB (2048 KB).',
        ];
    }
}

