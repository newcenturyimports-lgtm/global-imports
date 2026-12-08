<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PhotoEnhancement;
use App\Models\Product;
use App\Services\ImageEnhancer;
use App\Services\ProductImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Shop photo → AI-enhanced draft → human approval → product picture.
 */
class PhotoStudioController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->get('show', 'open');

        $photos = PhotoEnhancement::with('product')
            ->when($show === 'open', fn ($q) => $q->whereIn('status', [PhotoEnhancement::UPLOADED, PhotoEnhancement::READY, PhotoEnhancement::FAILED]))
            ->when($show === 'done', fn ($q) => $q->whereIn('status', [PhotoEnhancement::APPROVED, PhotoEnhancement::REJECTED]))
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.photos.index', [
            'photos' => $photos,
            'show' => $show,
            'products' => Product::orderBy('name')->get(['id', 'name', 'weight', 'slug']),
            'selected' => $request->integer('product') ?: null,
            'configured' => ImageEnhancer::isConfigured(),
            'models' => ImageEnhancer::models(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:12288'],
            'background' => ['required', Rule::in(array_keys(PhotoEnhancement::BACKGROUNDS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $photo = PhotoEnhancement::create([
            'product_id' => $data['product_id'],
            'background' => $data['background'],
            'notes' => $data['notes'] ?? null,
            'model' => config('services.openrouter.image_model'),
            'original_path' => '',
            'uploaded_by' => $request->user()->id,
        ]);

        $file = $request->file('photo');
        $photo->update(['original_path' => $file->storeAs($photo->directory(), 'original.'.$file->extension(), 'local')]);

        // Go straight on to enhancing when we can; staff can still approve
        // the original as-is if there's no key yet.
        if (ImageEnhancer::isConfigured() && $request->boolean('enhance_now')) {
            return $this->runEnhancement($photo, app(ImageEnhancer::class));
        }

        return redirect()->route('admin.photos.show', $photo)->with('status', 'Photo uploaded.');
    }

    public function show(PhotoEnhancement $photo)
    {
        return view('admin.photos.show', [
            'photo' => $photo->load('product', 'uploader', 'reviewer'),
            'configured' => ImageEnhancer::isConfigured(),
            'models' => ImageEnhancer::models(),
        ]);
    }

    /** Send the original to the model again, optionally with new settings. */
    public function enhance(Request $request, PhotoEnhancement $photo, ImageEnhancer $enhancer)
    {
        abort_unless($photo->isOpen(), 409, 'This photo has already been decided.');

        $data = $request->validate([
            'model' => ['required', 'string', 'max:120', Rule::in(ImageEnhancer::models())],
            'background' => ['required', Rule::in(array_keys(PhotoEnhancement::BACKGROUNDS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $photo->update($data);

        return $this->runEnhancement($photo, $enhancer);
    }

    public function approve(Request $request, PhotoEnhancement $photo, ProductImageStore $store)
    {
        abort_unless($photo->isOpen(), 409, 'This photo has already been decided.');

        // "original" publishes the shop photo untouched, for when it's
        // already good enough or the model keeps getting the label wrong.
        $use = $request->input('use') === 'original' ? 'original_path' : 'enhanced_path';
        abort_unless($photo->{$use}, 422, 'There is no enhanced version to approve yet.');

        try {
            $filename = $store->publish($photo->product, Storage::disk('local')->get($photo->{$use}));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $photo->update([
            'status' => PhotoEnhancement::APPROVED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'published_image' => $filename,
        ]);

        return redirect()->route('admin.photos.show', $photo)
            ->with('status', "Published. This is now the photo for {$photo->product->name}.");
    }

    public function reject(Request $request, PhotoEnhancement $photo)
    {
        abort_unless($photo->isOpen(), 409, 'This photo has already been decided.');

        $photo->update(['status' => PhotoEnhancement::REJECTED, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return redirect()->route('admin.photos.index')->with('status', 'Photo rejected. The product picture was not changed.');
    }

    /** Stream the private original or draft to a logged-in admin. */
    public function file(PhotoEnhancement $photo, string $which)
    {
        $path = match ($which) {
            'original' => $photo->original_path,
            'enhanced' => $photo->enhanced_path,
            default => null,
        };

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    protected function runEnhancement(PhotoEnhancement $photo, ImageEnhancer $enhancer)
    {
        // Image models routinely take a minute or more.
        @set_time_limit((int) config('services.openrouter.timeout') + 60);

        $disk = Storage::disk('local');
        $photo->increment('attempts');

        try {
            $result = $enhancer->enhance(
                $disk->get($photo->original_path),
                $disk->mimeType($photo->original_path) ?: 'image/jpeg',
                $photo->product,
                $photo->model ?: config('services.openrouter.image_model'),
                $photo->background,
                $photo->notes,
            );

            // Each attempt is kept, so an earlier draft is never lost by retrying.
            $path = $photo->directory().'/enhanced-'.$photo->attempts.'.jpg';
            $disk->put($path, app(ProductImageStore::class)->normalise($result['image']));
        } catch (RuntimeException $e) {
            $photo->update(['status' => PhotoEnhancement::FAILED, 'error' => $e->getMessage()]);

            return redirect()->route('admin.photos.show', $photo)->with('error', $e->getMessage());
        }

        $photo->update([
            'status' => PhotoEnhancement::READY,
            'enhanced_path' => $path,
            'error' => null,
            'cost' => $result['cost'] !== null ? (float) $photo->cost + $result['cost'] : $photo->cost,
        ]);

        return redirect()->route('admin.photos.show', $photo)->with('status', 'Enhanced. Compare the two and approve the one you want on the site.');
    }
}
