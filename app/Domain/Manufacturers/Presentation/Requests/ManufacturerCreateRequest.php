<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ManufacturerCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:manufacturers,name',
            'slug' => 'required|string|max:255|unique:manufacturers,slug|regex:/^[a-z0-9-]+$/',
            'description' => 'nullable|string',
            'image' => 'nullable|url|max:255',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'country_id' => 'nullable|integer|exists:countries,id',
        ];
    }
}



