<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->get('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->get('brand'), fn ($q, $slug) => $q->where('brand', $slug))
            ->when($request->get('category'), fn ($q, $slug) => $q->where('category', $slug))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'filters' => $request->only(['q', 'brand', 'category']),
        ]);
    }

    public function create()
    {
        return view('admin.products.create', [
            'product' => new Product(),
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);

        $product = Product::create($data);

        if ($request->hasFile('photo')) {
            $this->storePhoto($request->file('photo'), $product);
        }

        return redirect()->route('admin.products.index')->with('status', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product' => $product,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product->id);
        // On edit, blank slug means "keep the current one" — falling back to
        // Str::slug($name) here would silently rename the image file's slug
        // out from under any photo already saved under the old one.
        $data['slug'] = ($data['slug'] ?? null) ?: $product->slug;

        $product->update($data);

        if ($request->hasFile('photo')) {
            $this->storePhoto($request->file('photo'), $product);
        }

        return redirect()->route('admin.products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('status', 'Product deleted.');
    }

    /* ============== helpers ============== */

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:products,slug'.($ignoreId ? ",{$ignoreId}" : '')],
            'brand' => ['required', 'exists:brands,slug'],
            'category' => ['required', 'exists:categories,slug'],
            'weight' => ['nullable', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'short' => ['nullable', 'string', 'max:255'],
            'long' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'badges' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $validated['featured'] = $request->boolean('featured');
        $validated['is_new'] = $request->boolean('is_new');
        $validated['badges'] = $validated['badges'] ?? ''
            ? array_values(array_filter(array_map('trim', explode(',', $validated['badges']))))
            : null;

        unset($validated['photo']);

        return $validated;
    }

    /** See ProductImageStore for why a photo can't simply be moved into place on this host. */
    protected function storePhoto($file, Product $product): void
    {
        app(ProductImageStore::class)->publish($product, $file->get());
    }
}
