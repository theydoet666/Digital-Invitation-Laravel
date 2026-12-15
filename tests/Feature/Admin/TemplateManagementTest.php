<?php

namespace Tests\Feature\Admin;

use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_template_category_and_block_delete_if_used(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.template-categories.store'), [
                'name' => 'Botanical',
                'status' => 'active',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.template-categories.index'));

        $category = TemplateCategory::where('slug', 'botanical')->firstOrFail();

        Template::factory()->create([
            'template_category_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.template-categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('template_categories', ['id' => $category->id, 'deleted_at' => null]);
    }

    public function test_admin_can_create_template_with_whitelisted_view_path_and_preview(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $category = TemplateCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'template_category_id' => $category->id,
                'name' => 'Elegant Test',
                'view_path' => 'templates.elegant-01.index',
                'status' => 'active',
                'sort_order' => 1,
                'is_featured' => true,
                'thumbnail' => UploadedFile::fake()->image('thumb.jpg', 400, 300),
            ])
            ->assertRedirect(route('admin.templates.index'));

        $template = Template::where('slug', 'elegant-test')->firstOrFail();
        $this->assertNotNull($template->thumbnail_path);
        Storage::disk('public')->assertExists($template->thumbnail_path);

        $this->actingAs($admin)
            ->get(route('admin.templates.preview', $template))
            ->assertOk()
            ->assertSee('Elegant 01');
    }

    public function test_non_whitelisted_view_path_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TemplateCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'template_category_id' => $category->id,
                'name' => 'Malicious Template',
                'view_path' => 'layouts.admin',
                'status' => 'active',
                'sort_order' => 1,
            ])
            ->assertSessionHasErrors('view_path');

        $this->assertDatabaseMissing('templates', ['name' => 'Malicious Template']);
    }

    public function test_customer_cannot_access_template_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.templates.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.template-categories.index'))
            ->assertForbidden();
    }
}
