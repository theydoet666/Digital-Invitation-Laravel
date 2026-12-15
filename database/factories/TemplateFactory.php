<?php

namespace Database\Factories;

use App\Models\TemplateCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Template>
 */
class TemplateFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'template_category_id' => TemplateCategory::factory(),
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'thumbnail_path' => null,
            'preview_path' => null,
            'view_path' => 'templates.elegant-01.index',
            'minimum_package_id' => null,
            'is_featured' => false,
            'status' => 'active',
            'sort_order' => 0,
        ];
    }
}
