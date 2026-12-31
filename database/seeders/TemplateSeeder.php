<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Elegant', 'slug' => 'elegant', 'sort_order' => 1],
            ['name' => 'Minimalist', 'slug' => 'minimalist', 'sort_order' => 2],
            ['name' => 'Luxury', 'slug' => 'luxury', 'sort_order' => 3],
            ['name' => 'Romantic', 'slug' => 'romantic', 'sort_order' => 4],
            ['name' => 'Traditional', 'slug' => 'traditional', 'sort_order' => 5],
        ];

        $categoryModels = [];
        foreach ($categories as $cat) {
            $categoryModels[$cat['slug']] = TemplateCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => 'Koleksi template undangan pernikahan bergaya ' . $cat['name'] . '.',
                    'status' => 'active',
                    'sort_order' => $cat['sort_order'],
                ]
            );
        }

        $freePackage = Package::where('slug', 'free')->first();
        $premiumPackage = Package::where('slug', 'premium')->first();

        $templates = [
            [
                'template_category_id' => $categoryModels['elegant']->id,
                'name' => 'Elegant 01',
                'slug' => 'elegant-01',
                'description' => 'Template pernikahan klasik elegan dengan aksen forest green dan champagne gold.',
                'view_path' => 'templates.elegant-01.index',
                'minimum_package_id' => $freePackage?->id,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'template_category_id' => $categoryModels['minimalist']->id,
                'name' => 'Minimalist 01',
                'slug' => 'minimalist-01',
                'description' => 'Template modern minimalis dengan tipografi bersih dan fokus pada detail acara.',
                'view_path' => 'templates.minimalist-01.index',
                'minimum_package_id' => $freePackage?->id,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'template_category_id' => $categoryModels['luxury']->id,
                'name' => 'Luxury 01',
                'slug' => 'luxury-01',
                'description' => 'Template premium bernuansa mewah dengan ornamen keemasan.',
                'view_path' => 'templates.luxury-01.index',
                'minimum_package_id' => $premiumPackage?->id,
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'template_category_id' => $categoryModels['traditional']->id,
                'name' => 'Editorial Dark 01',
                'slug' => 'editorial-dark-01',
                'description' => 'Template dark editorial full-bleed dengan split-screen desktop, monogram arch, slideshow hero, galeri lightbox, kartu ATM gelap, dan ucapan berpaginasi.',
                'view_path' => 'templates.editorial-dark-01.index',
                'minimum_package_id' => $premiumPackage?->id,
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'template_category_id' => $categoryModels['romantic']->id,
                'name' => 'Romantic Reveal 01',
                'slug' => 'romantic-reveal-01',
                'description' => 'Template romantis dengan animasi nama dan data undangan muncul perlahan, dukungan foto background cover, dan musik latar.',
                'view_path' => 'templates.romantic-reveal-01.index',
                'minimum_package_id' => $freePackage?->id,
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'template_category_id' => $categoryModels['traditional']->id,
                'name' => 'Catra Heritage 01',
                'slug' => 'catra-heritage-01',
                'description' => 'Template heritage gelap bernuansa emas dengan slideshow background Ken Burns, animasi muncul perlahan, galeri lightbox, dan kartu ATM digital gift.',
                'view_path' => 'templates.catra-heritage-01.index',
                'minimum_package_id' => $freePackage?->id,
                'is_featured' => true,
                'sort_order' => 6,
            ],
            [
                'template_category_id' => $categoryModels['romantic']->id,
                'name' => 'Nattaya Romantic 01',
                'slug' => 'nattaya-romantic-01',
                'description' => 'Template romantis bernuansa cream-sage dengan bingkai foto polaroid miring, animasi bertahap, kisah cinta step-by-step, dan galeri lightbox.',
                'view_path' => 'templates.nattaya-romantic-01.index',
                'minimum_package_id' => $freePackage?->id,
                'is_featured' => true,
                'sort_order' => 7,
            ],
        ];

        foreach ($templates as $tpl) {
            Template::updateOrCreate(
                ['slug' => $tpl['slug']],
                array_merge($tpl, ['status' => 'active'])
            );
        }
    }
}
