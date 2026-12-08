<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PhotoEnhancement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoStudioTest extends TestCase
{
    use RefreshDatabase;

    private string $checkout;
    private string $webroot;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // Stand-ins for the git checkout's public/ and the separate public_html.
        $this->checkout = sys_get_temp_dir().'/gm-public-'.uniqid();
        $this->webroot = sys_get_temp_dir().'/gm-webroot-'.uniqid();
        File::ensureDirectoryExists($this->checkout.'/images/products');
        $this->app->usePublicPath($this->checkout);

        Storage::fake('local');
        config([
            'filesystems.product_images' => $this->webroot.'/images/products',
            'services.openrouter.key' => 'test-key',
            'services.openrouter.image_model' => 'openai/gpt-5.4-image-2',
            'services.openrouter.image_models' => ['openai/gpt-5.4-image-2', 'google/gemini-3-pro-image'],
        ]);

        Brand::create(['slug' => 'traditional-taste', 'name' => 'Traditional Taste']);
        Category::create(['slug' => 'grains-flours', 'name' => 'Grains & Flours']);
        $this->product = Product::create(['slug' => 'white-gari', 'name' => 'Traditional Taste · White Gari', 'brand' => 'traditional-taste', 'category' => 'grains-flours', 'weight' => '3 lb', 'image' => 'white-gari.jpg']);
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->checkout);
        File::deleteDirectory($this->webroot);

        parent::tearDown();
    }

    /** What OpenRouter sends back when the model returns an image. */
    private function modelReply(int $width = 1024, int $height = 1536): array
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        return [
            'choices' => [['message' => ['content' => '', 'images' => [['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,'.base64_encode($png)]]]]]],
            'usage' => ['cost' => 0.042],
        ];
    }

    private function fakeModel(int $width = 1024, int $height = 1536): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($this->modelReply($width, $height))]);
    }

    private function upload(array $extra = [])
    {
        return $this->post(route('admin.photos.store'), $extra + [
            'product_id' => $this->product->id,
            'photo' => UploadedFile::fake()->image('shop.jpg', 900, 1200),
            'background' => 'white',
            'enhance_now' => '1',
        ]);
    }

    public function test_a_shop_photo_is_enhanced_but_not_published_until_approved(): void
    {
        $this->fakeModel();

        $this->upload()->assertRedirect();

        $photo = PhotoEnhancement::sole();
        $this->assertSame(PhotoEnhancement::READY, $photo->status);
        $this->assertSame(0.042, (float) $photo->cost);
        Storage::disk('local')->assertExists($photo->enhanced_path);

        Http::assertSent(function (Request $request) {
            $prompt = $request['messages'][0]['content'][0]['text'];

            return $request->hasHeader('Authorization', 'Bearer test-key')
                && $request['model'] === 'openai/gpt-5.4-image-2'
                && str_starts_with($request['messages'][0]['content'][1]['image_url']['url'], 'data:image/jpeg;base64,')
                && str_contains($prompt, 'Traditional Taste · White Gari (3 lb)')
                && str_contains($prompt, 'Do not change');
        });

        // Still the old picture: nothing goes live without a person saying so.
        $this->assertSame('white-gari.jpg', $this->product->fresh()->image);

        $this->get(route('admin.photos.show', $photo))->assertOk()->assertSee('Approve the AI photo and publish it');
        $this->get(route('admin.photos.file', [$photo, 'enhanced']))->assertOk();
    }

    public function test_approving_publishes_a_catalogue_sized_photo_that_survives_a_deploy(): void
    {
        $this->fakeModel(1024, 1536);
        $this->upload();
        $photo = PhotoEnhancement::sole();

        $this->post(route('admin.photos.approve', $photo))->assertRedirect();

        $image = $this->product->fresh()->image;
        $this->assertStringStartsWith('uploads/white-gari-', $image);
        $this->assertSame(PhotoEnhancement::APPROVED, $photo->fresh()->status);

        // Written to the checkout (which a deploy copies back into the web
        // root) and to the web root itself, so it shows immediately.
        foreach ([$this->checkout, $this->webroot] as $root) {
            [$w, $h] = getimagesize($root.'/images/products/'.$image);
            $this->assertSame([1200, 1600], [$w, $h]);
        }

        $this->post(route('admin.photos.approve', $photo))->assertStatus(409);
    }

    public function test_a_failed_enhancement_is_recorded_and_can_be_retried_with_notes(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push(['error' => ['message' => 'Insufficient credits']], 402)
            ->push($this->modelReply())]);

        $this->upload();
        $photo = PhotoEnhancement::sole();

        $this->assertSame(PhotoEnhancement::FAILED, $photo->status);
        $this->assertStringContainsString('Insufficient credits', $photo->error);
        $this->get(route('admin.photos.show', $photo))->assertSee('Insufficient credits');

        $this->post(route('admin.photos.enhance', $photo), ['model' => 'google/gemini-3-pro-image', 'background' => 'brand', 'notes' => 'The lid is red'])
            ->assertRedirect();

        $this->assertSame(PhotoEnhancement::READY, $photo->fresh()->status);
        Http::assertSent(fn (Request $r) => $r['model'] === 'google/gemini-3-pro-image'
            && str_contains($r['messages'][0]['content'][0]['text'], 'The lid is red'));

        // Only offered models can be used, so a key can't be spent on anything.
        $this->post(route('admin.photos.enhance', $photo), ['model' => 'some/expensive-model', 'background' => 'white'])
            ->assertSessionHasErrors('model');
    }

    public function test_without_a_key_the_original_can_still_be_published(): void
    {
        config(['services.openrouter.key' => null]);
        Http::fake();

        $this->get(route('admin.photos.index'))->assertSee('AI enhancing is switched off');
        $this->upload();
        $photo = PhotoEnhancement::sole();
        Http::assertNothingSent();

        $this->post(route('admin.photos.approve', $photo), ['use' => 'original'])->assertRedirect();
        $this->assertStringStartsWith('uploads/white-gari-', $this->product->fresh()->image);
    }

    public function test_rejecting_leaves_the_product_alone(): void
    {
        $this->fakeModel();
        $this->upload();

        $this->post(route('admin.photos.reject', PhotoEnhancement::sole()))->assertRedirect(route('admin.photos.index'));

        $this->assertSame('white-gari.jpg', $this->product->fresh()->image);
    }

    public function test_photos_are_private_to_logged_in_staff(): void
    {
        $this->fakeModel();
        $this->upload();
        $photo = PhotoEnhancement::sole();

        auth()->logout();

        $this->get(route('admin.photos.file', [$photo, 'original']))->assertRedirect(route('login'));
        $this->get(route('admin.photos.index'))->assertRedirect(route('login'));
    }

    public function test_the_product_form_upload_lands_where_the_site_can_show_it(): void
    {
        $this->put(route('admin.products.update', $this->product), [
            'name' => $this->product->name, 'brand' => 'traditional-taste', 'category' => 'grains-flours',
            'photo' => UploadedFile::fake()->image('new.png', 600, 600),
        ])->assertRedirect();

        $image = $this->product->fresh()->image;
        $this->assertStringStartsWith('uploads/white-gari-', $image);
        $this->assertFileExists($this->checkout.'/images/products/'.$image);
        $this->assertFileExists($this->webroot.'/images/products/'.$image);
    }
}
