<?php

namespace App\Http\Requests\Admin;

use App\Services\PackageFeatureService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(PackageFeatureService $featureService): array
    {
        $packageId = $this->route('package')?->id;

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:140',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('packages', 'slug')->ignore($packageId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'features' => ['nullable', 'array'],
        ];

        foreach ($featureService->featureDefinitions() as $key => $meta) {
            if ($meta['type'] === 'integer') {
                $rules["features.{$key}"] = ['required', 'integer', 'min:0', 'max:1000000'];
            } else {
                $rules["features.{$key}"] = ['nullable', 'boolean'];
            }
        }

        return $rules;
    }
}
