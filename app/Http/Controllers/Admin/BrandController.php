<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function index()
    {
        return view('admin.brands.index', [
            'brands' => Brand::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.brands.create', ['brand' => new Brand()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);

        Brand::create($data);

        return redirect()->route('admin.brands.index')->with('status', 'Brand created.');
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.create', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $data = $this->validated($request, $brand->id);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);

        $brand->update($data);

        return redirect()->route('admin.brands.index')->with('status', 'Brand updated.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('status', "Can't delete — {$brand->products()->count()} products still use this brand.");
        }

        $brand->delete();

        return back()->with('status', 'Brand deleted.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:brands,slug'.($ignoreId ? ",{$ignoreId}" : '')],
            'country' => ['nullable', 'string', 'max:255'],
            'blurb' => ['nullable', 'string'],
            'house' => ['nullable', 'boolean'],
        ]);

        $data['house'] = $request->boolean('house');

        return $data;
    }
}
