<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateRequest;
use App\Models\Package;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Services\TemplateResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function __construct(
        private readonly TemplateResolver $templateResolver
    ) {}

    public function index(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $status = $request->query('status');

        $templates = Template::query()
            ->with(['category:id,name', 'minimumPackage:id,name'])
            ->when($categoryId, fn ($q) => $q->where('template_category_id', $categoryId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $categories = TemplateCategory::orderBy('sort_order')->get();

        return view('admin.templates.index', compact('templates', 'categories', 'categoryId', 'status'));
    }

    public function create(): View
    {
        return view('admin.templates.create', [
            'categories' => TemplateCategory::where('status', 'active')->orderBy('sort_order')->get(),
            'packages' => Package::where('status', 'active')->orderBy('sort_order')->get(),
            'allowedViews' => $this->templateResolver->allowedViews(),
        ]);
    }

    public function store(TemplateRequest $request): RedirectResponse
    {
        $viewPath = $request->string('view_path')->toString();
        if ($request->input('status') === 'active' && ! $this->templateResolver->exists($viewPath)) {
            return back()->withInput()->withErrors([
                'view_path' => 'File Blade untuk template ini belum tersedia sehingga tidak dapat diaktifkan.',
            ]);
        }

        $name = $request->string('name')->trim()->toString();
        $slug = $request->filled('slug') ? $request->string('slug')->toString() : Str::slug($name);

        $thumbnailPath = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('templates/thumbnails', 'public')
            : null;

        $previewPath = $request->hasFile('preview')
            ? $request->file('preview')->store('templates/previews', 'public')
            : null;

        Template::create([
            'template_category_id' => $request->integer('template_category_id'),
            'name' => $name,
            'slug' => $slug,
            'description' => $request->input('description'),
            'thumbnail_path' => $thumbnailPath,
            'preview_path' => $previewPath,
            'view_path' => $viewPath,
            'minimum_package_id' => $request->filled('minimum_package_id') ? $request->integer('minimum_package_id') : null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $request->input('status'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.templates.index')
            ->with('success', 'Template berhasil ditambahkan.');
    }

    public function edit(Template $template): View
    {
        return view('admin.templates.edit', [
            'template' => $template,
            'categories' => TemplateCategory::orderBy('sort_order')->get(),
            'packages' => Package::orderBy('sort_order')->get(),
            'allowedViews' => $this->templateResolver->allowedViews(),
        ]);
    }

    public function update(TemplateRequest $request, Template $template): RedirectResponse
    {
        $viewPath = $request->string('view_path')->toString();
        if ($request->input('status') === 'active' && ! $this->templateResolver->exists($viewPath)) {
            return back()->withInput()->withErrors([
                'view_path' => 'File Blade untuk template ini belum tersedia sehingga tidak dapat diaktifkan.',
            ]);
        }

        $name = $request->string('name')->trim()->toString();
        $slug = $request->filled('slug') ? $request->string('slug')->toString() : Str::slug($name);

        $thumbnailPath = $template->thumbnail_path;
        if ($request->hasFile('thumbnail')) {
            if ($thumbnailPath) {
                Storage::disk('public')->delete($thumbnailPath);
            }
            $thumbnailPath = $request->file('thumbnail')->store('templates/thumbnails', 'public');
        }

        $previewPath = $template->preview_path;
        if ($request->hasFile('preview')) {
            if ($previewPath) {
                Storage::disk('public')->delete($previewPath);
            }
            $previewPath = $request->file('preview')->store('templates/previews', 'public');
        }

        $template->update([
            'template_category_id' => $request->integer('template_category_id'),
            'name' => $name,
            'slug' => $slug,
            'description' => $request->input('description'),
            'thumbnail_path' => $thumbnailPath,
            'preview_path' => $previewPath,
            'view_path' => $viewPath,
            'minimum_package_id' => $request->filled('minimum_package_id') ? $request->integer('minimum_package_id') : null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $request->input('status'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.templates.index')
            ->with('success', 'Metadata template berhasil diperbarui.');
    }

    public function preview(Template $template): View
    {
        $viewPath = $this->templateResolver->resolve($template);

        return view($viewPath, [
            'template' => $template,
            'invitation' => null,
            'features' => [
                'rsvp' => true,
                'guestbook' => true,
                'digital_gift' => true,
                'music' => true,
                'qr_code' => true,
            ],
            'guest' => null,
            'isPreview' => true,
        ]);
    }

    public function destroy(Template $template): RedirectResponse
    {
        if ($template->invitations()->exists()) {
            return back()->with('error', 'Template tidak dapat dihapus karena sedang digunakan oleh undangan.');
        }

        $template->delete();

        return redirect()->route('admin.templates.index')
            ->with('success', 'Template berhasil dihapus.');
    }
}
