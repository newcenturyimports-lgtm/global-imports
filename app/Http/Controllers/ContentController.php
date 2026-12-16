<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Cookbook;

/**
 * Recipes, guides and the store page: the reading side of the site, written
 * to answer the questions people search for and lead them to the products.
 */
class ContentController extends Controller
{
    public function recipes()
    {
        return view('recipes.index', [
            'regions' => Cookbook::byRegion(),
            'guides'  => collect(Cookbook::guides())->map(fn ($g, $slug) => ['slug' => $slug] + $g),
        ]);
    }

    public function recipe(string $slug)
    {
        $recipe = Cookbook::recipe($slug) ?? abort(404);

        return view('recipes.show', [
            'recipe'   => $recipe,
            'products' => Cookbook::products(Cookbook::productSlugs($recipe)),
            'related'  => collect($recipe['related'])->map(fn ($s) => Cookbook::recipe($s))->filter(),
        ]);
    }

    public function guide(string $slug)
    {
        $guide = Cookbook::guide($slug) ?? abort(404);

        $slugs = collect($guide['products'] ?? [])
            ->merge(collect($guide['glossary'] ?? [])->flatten(1)->flatMap(fn ($entry) => $entry[3]))
            ->unique()->all();

        return view('guides.show', [
            'guide'    => $guide,
            'products' => Cookbook::products($slugs),
            'recipes'  => collect($guide['recipes'])->map(fn ($s) => Cookbook::recipe($s))->filter(),
        ]);
    }

    public function visit()
    {
        return view('pages.visit', [
            'categories' => Category::orderBy('sort')->withCount('products')->get()->where('products_count', '>', 0),
        ]);
    }

    public function sitemap()
    {
        $urls = collect([
            [route('home'), 'daily', '1.0'],
            [route('recipes.index'), 'weekly', '0.8'],
            [route('visit'), 'monthly', '0.8'],
            [route('our-story'), 'yearly', '0.5'],
            [route('wholesale'), 'yearly', '0.5'],
            [route('contact'), 'yearly', '0.5'],
            [route('policies.refunds'), 'yearly', '0.3'],
            [route('policies.pickup'), 'yearly', '0.3'],
            [route('policies.privacy'), 'yearly', '0.2'],
            [route('policies.terms'), 'yearly', '0.2'],
        ])
            ->merge(collect(Cookbook::recipes())->keys()->map(fn ($s) => [route('recipes.show', $s), 'monthly', '0.7']))
            ->merge(collect(Cookbook::guides())->keys()->map(fn ($s) => [route('guides.show', $s), 'monthly', '0.7']))
            ->merge(Category::orderBy('sort')->pluck('slug')->map(fn ($s) => [route('shop.category', $s), 'weekly', '0.7']))
            ->merge(Brand::orderBy('sort')->pluck('slug')->map(fn ($s) => [route('shop.brand', $s), 'weekly', '0.5']))
            ->merge(Product::orderBy('id')->pluck('slug')->map(fn ($s) => [route('product.show', $s), 'weekly', '0.6']));

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
