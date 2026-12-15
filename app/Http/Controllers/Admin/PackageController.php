<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Services\PackageFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(
        private readonly PackageFeatureService $featureService
    ) {}

    public function index(): View
    {
        $packages = Package::query()
            ->with('features')
            ->orderBy('sort_order')
            ->orderBy('price')
            ->paginate(15);

        return view('admin.packages.index', [
            'packages' => $packages,
            'definitions' => $this->featureService->featureDefinitions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create', [
            'definitions' => $this->featureService->featureDefinitions(),
        ]);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $name = $request->string('name')->trim()->toString();
            $slug = $request->filled('slug') ? $request->string('slug')->toString() : Str::slug($name);

            $package = Package::create([
                'name' => $name,
                'slug' => $slug,
                'description' => $request->input('description'),
                'price' => $request->input('price'),
                'duration_days' => $request->filled('duration_days') ? $request->integer('duration_days') : null,
                'status' => $request->input('status'),
                'sort_order' => (int) $request->input('sort_order', 0),
            ]);

            $this->syncFeatures($package, $request->input('features', []));
        });

        return redirect()->route('admin.packages.index')
            ->with('success', 'Paket berhasil ditambahkan.');
    }

    public function edit(Package $package): View
    {
        $package->load('features');

        return view('admin.packages.edit', [
            'package' => $package,
            'definitions' => $this->featureService->featureDefinitions(),
            'featureValues' => $package->features->pluck('feature_value', 'feature_key'),
        ]);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        DB::transaction(function () use ($request, $package) {
            $name = $request->string('name')->trim()->toString();
            $slug = $request->filled('slug') ? $request->string('slug')->toString() : Str::slug($name);

            $package->update([
                'name' => $name,
                'slug' => $slug,
                'description' => $request->input('description'),
                'price' => $request->input('price'),
                'duration_days' => $request->filled('duration_days') ? $request->integer('duration_days') : null,
                'status' => $request->input('status'),
                'sort_order' => (int) $request->input('sort_order', 0),
            ]);

            $this->syncFeatures($package, $request->input('features', []));
        });

        return redirect()->route('admin.packages.index')
            ->with('success', 'Paket dan fitur berhasil diperbarui.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->orders()->exists() || $package->subscriptions()->exists() || $package->templates()->exists()) {
            return back()->with('error', 'Paket tidak dapat dihapus karena masih memiliki referensi transaksi atau template.');
        }

        $package->delete();

        return redirect()->route('admin.packages.index')
            ->with('success', 'Paket berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $inputFeatures
     */
    private function syncFeatures(Package $package, array $inputFeatures): void
    {
        foreach ($this->featureService->featureDefinitions() as $key => $meta) {
            $rawValue = $meta['type'] === 'boolean'
                ? (filter_var($inputFeatures[$key] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0')
                : (string) ((int) ($inputFeatures[$key] ?? $meta['default']));

            PackageFeature::updateOrCreate(
                [
                    'package_id' => $package->id,
                    'feature_key' => $key,
                ],
                [
                    'feature_value' => $rawValue,
                    'value_type' => $meta['type'],
                ]
            );
        }
    }
}
