<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdvertisementSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_ads_are_seeded_once_with_images_in_every_category(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('advertisements', 21);
        $this->assertDatabaseCount('ad_images', 42);
        $this->assertSame(3, User::count());
        $this->assertSame(16, Advertisement::where('status', 'active')->count());
        $this->assertSame(Category::count(), Advertisement::where('status', 'active')->distinct()->count('category_id'));

        foreach (Advertisement::with('images')->get() as $ad) {
            foreach ($ad->images as $image) {
                Storage::disk('public')->assertExists($image->file_path);
                $this->assertNotFalse(simplexml_load_string(Storage::disk('public')->get($image->file_path)));
            }
        }

        $this->get('/')->assertOk()->assertSee('Toyota Corolla 2015');
        $this->get('/search')->assertOk()->assertDontSee('Suzuki Alto 2016');
        $this->post('/login', ['email' => 'kasun.perera@example.com', 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_home_page_category_links_match_the_seeded_categories(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $html = $this->get('/')->getContent();

        foreach (Category::all() as $category) {
            $this->assertMatchesRegularExpression('~category='.$category->id.'"(?:(?!</a>).)*>'.$category->name.'<~s', $html);
        }
    }
}
