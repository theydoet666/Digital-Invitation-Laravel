<?php

namespace App\Http\Requests\Admin;

use App\Services\TemplateResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(TemplateResolver $resolver): array
    {
        $templateId = $this->route('template')?->id;

        return [
            'template_category_id' => ['required', 'exists:template_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:160',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('templates', 'slug')->ignore($templateId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'view_path' => ['required', 'string', Rule::in(array_keys($resolver->allowedViews()))],
            'minimum_package_id' => ['nullable', 'exists:packages,id'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'preview' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
