<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $categories = TemplateCategory::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get();

        $templates = Template::query()
            ->with(['category', 'minimumPackage'])
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();

        $packages = Package::query()
            ->with('features')
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get();

        return view('landing.index', compact('categories', 'templates', 'packages'));
    }
}
