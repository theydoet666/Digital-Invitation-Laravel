<?php

namespace App\Services;

use App\Models\Template;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;

class TemplateResolver
{
    /**
     * Daftar view_path resmi yang diizinkan (whitelist developer).
     *
     * @return array<string, string>
     */
    public function allowedViews(): array
    {
        return [
            'templates.elegant-01.index' => 'Elegant 01 (resources/views/templates/elegant-01/index.blade.php)',
            'templates.minimalist-01.index' => 'Minimalist 01 (resources/views/templates/minimalist-01/index.blade.php)',
            'templates.luxury-01.index' => 'Luxury 01 (resources/views/templates/luxury-01/index.blade.php)',
            'templates.editorial-dark-01.index' => 'Editorial Dark 01 (resources/views/templates/editorial-dark-01/index.blade.php)',
            'templates.romantic-reveal-01.index' => 'Romantic Reveal 01 (resources/views/templates/romantic-reveal-01/index.blade.php)',
            'templates.catra-heritage-01.index' => 'Catra Heritage 01 (resources/views/templates/catra-heritage-01/index.blade.php)',
            'templates.nattaya-romantic-01.index' => 'Nattaya Romantic 01 (resources/views/templates/nattaya-romantic-01/index.blade.php)',
        ];
    }

    public function isWhitelisted(string $viewPath): bool
    {
        return array_key_exists($viewPath, $this->allowedViews());
    }

    public function exists(string $viewPath): bool
    {
        return $this->isWhitelisted($viewPath) && View::exists($viewPath);
    }

    public function resolve(Template $template): string
    {
        if (! $this->exists($template->view_path)) {
            throw new InvalidArgumentException("Template view [{$template->view_path}] tidak tersedia atau tidak terdaftar dalam whitelist.");
        }

        return $template->view_path;
    }
}
