<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ListingPhotoControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('photos');
        $this->seller = User::factory()->create();
        $this->listing = Listing::factory()->create(['seller_id' => $this->seller->id]);
    }

    private function upload(User $user, UploadedFile $photo): TestResponse
    {
        $this->forgetAuthenticatedRequest();

        return $this->withToken(JWTAuth::fromUser($user))
            ->post(route('api.v1.listings.photos.store', $this->listing), ['photo' => $photo], ['Accept' => 'application/json']);
    }

    /**
     * A 60x40 JPEG that carries what a phone writes: rotated (orientation 6) and a GPS block.
     */
    private function phonePhoto(): UploadedFile
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(60, 40));
        $jpeg = (string) ob_get_clean();

        $entry = fn (int $tag, int $type, int $count, string $value): string => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");
        $tiff = "II*\0".pack('V', 8)
            .pack('v', 2).$entry(0x0112, 3, 1, pack('v', 6)).$entry(0x8825, 4, 1, pack('V', 38)).pack('V', 0)
            .pack('v', 1).$entry(0x0001, 2, 2, "N\0").pack('V', 0);
        $exif = "Exif\0\0".$tiff;
        $path = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

        $this->assertSame('N', exif_read_data($path)['GPSLatitudeRef']);

        return new UploadedFile($path, 'IMG_1.jpg', 'image/jpeg', null, true);
    }

    public function test_the_seller_adds_a_photo_and_students_can_see_it(): void
    {
        $url = $this->upload($this->seller, UploadedFile::fake()->image('book.png', 300, 200))
            ->assertCreated()
            ->assertJsonCount(1, 'data.photos')
            ->json('data.photos.0.url');

        $this->withToken(JWTAuth::fromUser(User::factory()->create()))
            ->getJson(route('api.v1.listings.index'))->assertOk()->assertJsonPath('data.0.photos.0.url', $url);

        $photo = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertCookieMissing('laravel-session');
        $this->assertStringContainsString('immutable', (string) $photo->headers->get('Cache-Control'));
    }

    public function test_location_and_other_hidden_data_is_removed_and_the_photo_is_turned_upright(): void
    {
        $this->upload($this->seller, $this->phonePhoto())->assertCreated();

        $saved = Storage::disk('photos')->path($this->listing->photos()->sole()->file);
        $this->assertStringNotContainsString('Exif', (string) file_get_contents($saved));
        $this->assertSame([40, 60], array_slice((array) getimagesize($saved), 0, 2));
    }

    public function test_large_photos_are_made_smaller(): void
    {
        $this->upload($this->seller, UploadedFile::fake()->image('big.jpg', 3200, 2400))->assertCreated();

        $size = getimagesize(Storage::disk('photos')->path($this->listing->photos()->sole()->file));
        $this->assertSame([1600, 1200], array_slice((array) $size, 0, 2));
    }

    public function test_only_real_and_reasonable_photos_are_accepted(): void
    {
        $script = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "hi";');
        $broken = UploadedFile::fake()->createWithContent('photo.jpg', "\xFF\xD8\xFF\xE0broken");

        foreach ([$script, $broken, UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'), UploadedFile::fake()->image('wide.jpg', 5001, 10), UploadedFile::fake()->image('heavy.jpg')->size(9000)] as $file) {
            $this->upload($this->seller, $file)->assertUnprocessable()->assertJsonValidationErrors('photo');
        }

        $this->assertSame([], Storage::disk('photos')->allFiles());
    }

    public function test_only_the_seller_can_add_or_remove_photos(): void
    {
        $other = User::factory()->create();
        $this->upload($this->seller, UploadedFile::fake()->image('a.jpg'))->assertCreated();
        $this->upload($other, UploadedFile::fake()->image('b.jpg'))->assertForbidden();

        $photo = $this->listing->photos()->sole();
        $this->deleteJson(route('api.v1.listings.photos.destroy', [$this->listing, $photo]))->assertForbidden();

        // Nor through a listing of their own.
        $own = Listing::factory()->create(['seller_id' => $other->id]);
        $this->deleteJson(route('api.v1.listings.photos.destroy', [$own, $photo]))->assertNotFound();
        $this->assertModelExists($photo);
    }

    public function test_a_listing_has_at_most_four_photos_and_none_after_it_is_sold(): void
    {
        foreach (range(1, 4) as $i) {
            $this->upload($this->seller, UploadedFile::fake()->image("{$i}.jpg"))->assertCreated();
        }
        $this->upload($this->seller, UploadedFile::fake()->image('5.jpg'))->assertConflict();

        $this->listing->photos()->first()->delete();
        $this->listing->forceFill(['status' => ListingStatus::Sold])->save();
        $this->upload($this->seller, UploadedFile::fake()->image('6.jpg'))->assertConflict();
        $this->assertCount(3, Storage::disk('photos')->allFiles());
    }

    public function test_removing_a_photo_or_the_listing_removes_the_files(): void
    {
        $this->upload($this->seller, UploadedFile::fake()->image('a.jpg'));
        $this->upload($this->seller, UploadedFile::fake()->image('b.jpg'));

        $this->deleteJson(route('api.v1.listings.photos.destroy', [$this->listing, $this->listing->photos()->first()]))
            ->assertOk()->assertJsonCount(1, 'data.photos');
        $this->assertCount(1, Storage::disk('photos')->allFiles());

        $this->deleteJson(route('api.v1.listings.destroy', $this->listing))->assertNoContent();
        $this->assertSame([], Storage::disk('photos')->allFiles());
    }

    public function test_guessing_file_names_leads_nowhere(): void
    {
        $this->get('/photos/'.str_repeat('a', 40).'.jpg')->assertNotFound();
        $this->get('/photos/..%2F..%2F.env')->assertNotFound();
    }
}
