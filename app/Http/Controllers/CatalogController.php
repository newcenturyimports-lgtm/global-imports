<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CatalogController extends Controller
{
    public function home()
    {
        $products = $this->products();

        return view('home', [
            'featured' => $products->filter(fn ($p) => $p['featured'] ?? false)->values(),
            'brands'   => $this->brands(),
            'categories' => $this->categories(),
            'productCount' => $products->count(),
            'tembo' => $products->where('brand', 'tembo')->take(4)->values(),
            'categoryCounts' => $products->groupBy('category')->map->count(),
        ]);
    }

    public function shop(Request $request)
    {
        // Every product ships to the page; filtering and sorting happen
        // client-side so narrowing the list doesn't cost a round trip.
        $products = $this->bestMatchOrder($this->newProducts());

        $categories = $this->categories()
            ->map(fn ($c) => tap($c)->setAttribute('product_count', $products->where('category', $c['slug'])->count()))
            ->filter(fn ($c) => $c['product_count'] > 0)
            ->values();

        $brands = $this->brands()
            ->map(fn ($b) => tap($b)->setAttribute('product_count', $products->where('brand', $b['slug'])->count()))
            ->filter(fn ($b) => $b['product_count'] > 0)
            ->sortBy('name')
            ->values();

        $origins = $products->groupBy('origin')
            ->map->count()
            ->sortKeys()
            ->map(fn ($count, $origin) => ['name' => $origin, 'product_count' => $count])
            ->values();

        return view('shop.index', [
            'products' => $products,
            'brands' => $brands,
            'categories' => $categories,
            'origins' => $origins,
            'filters' => $request->only(['brand', 'category', 'origin', 'q']),
        ]);
    }

    /**
     * Default "best match" order: round-robin across categories so the top of
     * the grid shows the breadth of the catalogue rather than one long run of
     * whichever batch was imported first.
     */
    protected function bestMatchOrder(Collection $products): Collection
    {
        $buckets = $products->groupBy('category')->map->values()->values();

        $ordered = collect();
        for ($i = 0; $ordered->count() < $products->count(); $i++) {
            foreach ($buckets as $bucket) {
                if ($bucket->has($i)) {
                    $ordered->push($bucket[$i]);
                }
            }
        }

        return $ordered;
    }

    public function category(string $slug)
    {
        $category = $this->categories()->firstWhere('slug', $slug);
        abort_unless($category, 404);

        return view('shop.category', [
            'category' => $category,
            'products' => $this->newProducts()->where('category', $slug)->values(),
        ]);
    }

    public function brand(string $slug)
    {
        $brand = $this->brands()->firstWhere('slug', $slug);
        abort_unless($brand, 404);

        return view('shop.brand', [
            'brand' => $brand,
            'products' => $this->newProducts()->where('brand', $slug)->values(),
        ]);
    }

    public function product(string $slug)
    {
        $product = $this->products()->firstWhere('slug', $slug);
        abort_unless($product, 404);

        $brand = $this->brands()->firstWhere('slug', $product['brand']);
        $category = $this->categories()->firstWhere('slug', $product['category']);

        $related = $this->products()
            ->where('slug', '!=', $slug)
            ->where('category', $product['category'])
            ->take(4)
            ->values();

        return view('product.show', compact('product', 'brand', 'category', 'related'));
    }

    /* ============== helpers ============== */

    protected function products(): Collection
    {
        return Product::orderBy('id')->get();
    }

    protected function newProducts(): Collection
    {
        return Product::where('is_new', true)->orderBy('id')->get();
    }

    protected function brands(): Collection
    {
        return Brand::orderBy('sort')->get();
    }

    protected function categories(): Collection
    {
        return Category::orderBy('sort')->get();
    }
}
