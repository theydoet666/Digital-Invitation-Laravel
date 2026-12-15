<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateCategoryRequest;
use App\Models\TemplateCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateCategoryController extends Controller
{
    public function index(): View
    {
        $categories = TemplateCategory::query()
            ->withCount('templates')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.template-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.template-categories.create');
    }

    public function store(TemplateCategoryRequest $request): RedirectResponse
    {
        $name = $request->string('name')->trim()->toString();
        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : Str::slug($name);

        TemplateCategory::create([
            'name' => $name,
            'slug' => $slug,
            'description' => $request->input('description'),
            'status' => $request->input('status'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.template-categories.index')
            ->with('success', 'Kategori template berhasil ditambahkan.');
    }

    public function edit(TemplateCategory $templateCategory): View
    {
        return view('admin.template-categories.edit', ['category' => $templateCategory]);
    }

    public function update(TemplateCategoryRequest $request, TemplateCategory $templateCategory): RedirectResponse
    {
        $name = $request->string('name')->trim()->toString();
        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : Str::slug($name);

        $templateCategory->update([
            'name' => $name,
            'slug' => $slug,
            'description' => $request->input('description'),
            'status' => $request->input('status'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.template-categories.index')
            ->with('success', 'Kategori template berhasil diperbarui.');
    }

    public function destroy(TemplateCategory $templateCategory): RedirectResponse
    {
        if ($templateCategory->templates()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh template.');
        }

        $templateCategory->delete();

        return redirect()->route('admin.template-categories.index')
            ->with('success', 'Kategori template berhasil dihapus.');
    }
}
