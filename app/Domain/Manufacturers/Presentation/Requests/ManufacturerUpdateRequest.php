<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManufacturerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('manufacturer');

        return [
            'name' => [
                'nullable', 'string', 'max:255', Rule::unique('manufacturers', 'name')->ignore($id),
            ],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('manufacturers', 'slug')->ignore($id),
            ],
            'description' => 'nullable|string',
            'image' => 'nullable|url|max:255',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'country_id' => 'nullable|integer|exists:countries,id',
        ];
    }
}
