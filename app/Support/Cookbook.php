<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Recipes and guides, read from resources/content. They are written content
 * rather than shop data, so they live in files (reviewed like code) instead
 * of the database.
 */
class Cookbook
{
    /** When the written content was last reviewed (shown on pages and in schema). */
    public const UPDATED = '2026-12-13';

    protected static ?array $recipes = null;
    protected static ?array $guides = null;

    public static function recipes(): array
    {
        return static::$recipes ??= require resource_path('content/recipes.php');
    }

    public static function guides(): array
    {
        return static::$guides ??= require resource_path('content/guides.php');
    }

    /**
     * The dish photo and its credit, or null. Photos come from
     * resources/content/dish-photos.php; a listed file that is missing on
     * disk is treated as no photo rather than a broken image.
     */
    public static function photo(string $slug): ?array
    {
        static $photos;
        $photos ??= require resource_path('content/dish-photos.php');

        $photo = $photos[$slug] ?? null;
        $path = 'images/dishes/'.($photo['file'] ?? '');

        return $photo && file_exists(public_path($path)) ? $photo + ['url' => asset($path)] : null;
    }

    public static function recipe(string $slug): ?array
    {
        $recipe = static::recipes()[$slug] ?? null;

        return $recipe ? ['slug' => $slug] + $recipe : null;
    }

    public static function guide(string $slug): ?array
    {
        $guide = static::guides()[$slug] ?? null;

        return $guide ? ['slug' => $slug] + $guide : null;
    }

    /** Every product slug a recipe mentions, in the order it mentions them. */
    public static function productSlugs(array $recipe): array
    {
        return collect($recipe['ingredients'])
            ->flatMap(fn ($line) => (array) $line[1])
            ->filter()->unique()->values()->all();
    }

    /** The first available product for each ingredient line: what "Add all" adds. */
    public static function primarySlugs(array $recipe, Collection $products): array
    {
        return collect($recipe['ingredients'])
            ->map(fn ($line) => collect((array) $line[1])->first(fn ($slug) => $slug && $products->has($slug)))
            ->filter()->unique()->values()->all();
    }

    /**
     * Products keyed by slug. Slugs not in this catalogue (the live store can
     * lag behind) simply drop out, so a page never links to a 404.
     */
    public static function products(array $slugs): Collection
    {
        $order = array_flip(array_values($slugs));

        return Product::whereIn('slug', $slugs)->get()
            ->sortBy(fn ($p) => $order[$p->slug])
            ->keyBy('slug');
    }

    /** Recipes that use a product, for the "Cook with this" box on its page. */
    public static function usingProduct(string $slug): Collection
    {
        return collect(static::recipes())
            ->filter(fn ($recipe) => in_array($slug, static::productSlugs($recipe), true))
            ->map(fn ($recipe, $key) => ['slug' => $key] + $recipe)
            ->values();
    }

    public static function byRegion(): Collection
    {
        return collect(static::recipes())
            ->map(fn ($recipe, $key) => ['slug' => $key] + $recipe)
            ->groupBy(fn ($recipe) => match (true) {
                str_contains($recipe['region'], 'Jamaica') => 'Caribbean',
                in_array($recipe['region'], ['East Africa', 'Kenya', 'Kenya and East Africa', 'Kenya and the Swahili coast'], true) => 'East Africa',
                default => 'West Africa',
            });
    }

    /** The dish's plain name for headings: "Palm nut soup (abenkwan)" → "Palm nut soup". */
    public static function term(array $recipe): string
    {
        return preg_replace('/\s*\(.*\)$/', '', $recipe['name']);
    }

    /** ISO 8601 duration for schema.org, e.g. 45 → PT45M. */
    public static function duration(int $minutes): string
    {
        return 'PT'.$minutes.'M';
    }
}
