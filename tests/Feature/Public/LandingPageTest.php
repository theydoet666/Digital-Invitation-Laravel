<?php

namespace Tests\Feature\Public;

use App\Models\Package;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_active_templates_and_packages_from_database(): void
    {
        $category = TemplateCategory::factory()->create(['name' => 'Elegant', 'status' => 'active']);
        Template::factory()->create([
            'template_category_id' => $category->id,
            'name' => 'Elegant 01',
            'status' => 'active',
        ]);
        Template::factory()->create([
            'template_category_id' => $category->id,
            'name' => 'Hidden Draft Template',
            'status' => 'inactive',
        ]);

        Package::factory()->create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 99000,
            'status' => 'active',
        ]);
        Package::factory()->create([
            'name' => 'Hidden Package',
            'slug' => 'hidden',
            'status' => 'inactive',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Elegant 01');
        $response->assertDontSee('Hidden Draft Template');
        $response->assertSee('Basic');
        $response->assertDontSee('Hidden Package');
    }

    public function test_landing_page_handles_empty_database_gracefully(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Template belum tersedia');
        $response->assertSee('Paket belum tersedia');
    }
}
