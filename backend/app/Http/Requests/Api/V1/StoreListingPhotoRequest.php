<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreListingPhotoRequest extends FormRequest
{
    /**
     * Only the seller adds photos.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('listing'));
    }

    /**
     * The size in pixels is limited too: a small file can still unpack into a picture that fills the memory.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => ['bail', 'required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.uploaded' => 'This photo is too big. The limit is 8 MB.',
            'photo.max' => 'This photo is too big. The limit is 8 MB.',
            'photo.mimetypes' => 'Use a JPG, PNG or WebP photo.',
            'photo.dimensions' => 'This photo is too large. The limit is 5000 by 5000 pixels.',
        ];
    }
}
