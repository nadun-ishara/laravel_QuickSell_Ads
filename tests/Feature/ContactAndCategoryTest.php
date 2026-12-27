<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Category;
use Database\Seeders\AdvertisementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CreatesAds;
use Tests\TestCase;

class ContactAndCategoryTest extends TestCase
{
    use CreatesAds, RefreshDatabase;

    private function form(array $changes = []): array
    {
        $ad = $this->ad();

        return $changes + ['title' => 'Honda Dio scooter', 'description' => str_repeat('Good condition. ', 5), 'price' => 350000,
            'category_id' => $ad->category_id, 'location_id' => $ad->location_id, 'phone' => '077 000 0009',
            'images' => [UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')]];
    }

    public function test_seller_adds_a_phone_number_and_buyers_can_call(): void
    {
        Storage::fake('public');
        $seller = $this->user();
        $this->actingAs($seller)->get('/ads/create')->assertOk()->assertSee('name="phone"', false);
        $this->post('/ads/store', $this->form())->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $ad = $seller->advertisements()->sole();
        $this->assertSame('077 000 0009', $ad->phone);
        $this->get('/ads/create')->assertSee('value="077 000 0009"', false);

        $ad->update(['status' => 'active']);
        $this->post('/logout');
        $this->get("/view-ad/{$ad->id}")->assertOk()->assertSee($seller->name)->assertSee('href="tel:0770000009"', false);
    }

    public function test_phone_number_is_checked(): void
    {
        $this->actingAs($this->user());

        foreach (['', 'call me', '12345', '077 000 00091', '-------', '<b>0770000009</b>'] as $bad) {
            $this->post('/ads/store', $this->form(['phone' => $bad]))->assertSessionHasErrors('phone');
        }
        foreach (['0770000009', '077-000-0009', '+94 77 000 0009', '94770000009', '011 200 0000'] as $good) {
            $this->post('/ads/store', $this->form(['phone' => $good, 'title' => '']))->assertSessionDoesntHaveErrors('phone');
        }
    }

    public function test_owner_can_add_a_number_to_an_old_ad(): void
    {
        $ad = $this->ad(null, ['status' => 'active']);
        $this->get("/view-ad/{$ad->id}")->assertOk()->assertDontSee('href="tel:', false)->assertSee('has not added a phone number');

        $this->actingAs($ad->user)->get("/ads/{$ad->id}")->assertSee('Add your phone number');
        $this->get("/ads/{$ad->id}/edit")->assertOk()->assertSee('name="phone"', false);
        $data = ['title' => 'Better title', 'price' => 500, 'description' => 'A long enough description'];
        $this->patch("/ads/{$ad->id}", $data)->assertSessionHasErrors('phone');
        $this->patch("/ads/{$ad->id}", $data + ['phone' => '+94 77 000 0009'])->assertSessionHasNoErrors();
        $this->assertSame('+94 77 000 0009', $ad->fresh()->phone);

        // Moderators see the number when they review the ad
        $this->actingAs($this->user('moderator'))->get("/admin/moderation/{$ad->id}")->assertSee('+94 77 000 0009');
    }

    public function test_home_page_shows_real_category_counts(): void
    {
        $this->ad(null, ['status' => 'active']);
        $this->ad(null, ['status' => 'active']);
        $this->ad();
        $this->ad(null, ['status' => 'rejected']);
        $garden = Category::create(['name' => 'Garden', 'slug' => 'garden']);
        $this->ad(null, ['status' => 'active', 'category_id' => $garden->id]);
        Category::create(['name' => 'Books', 'slug' => 'books']);

        $response = $this->get('/')->assertOk();
        $counts = $response->viewData('categories')->pluck('active_ads_count', 'name')->all();
        $this->assertSame(['Vehicles' => 2, 'Garden' => 1, 'Books' => 0], $counts);
        $response->assertSeeInOrder(['Vehicles', '2 ads', 'Garden', '1 ad', 'Books', '0 ads'])->assertDontSee('1,240');

        // The number is the same as the search results
        foreach ($response->viewData('categories') as $category) {
            $this->assertSame($category->active_ads_count, $this->get("/search?category={$category->id}")->viewData('ads')->total());
        }
    }

    public function test_seeder_adds_numbers_to_old_sample_ads_only(): void
    {
        Storage::fake('public');
        $this->seed(AdvertisementSeeder::class);
        $sample = Advertisement::where('slug', 'like', 'sample-%')->get();
        $sample[0]->update(['phone' => null]);
        $sample[1]->update(['phone' => '011 200 0000']);
        $own = $this->ad();

        $this->seed(AdvertisementSeeder::class);

        $this->assertNotNull($sample[0]->fresh()->phone);
        $this->assertSame('011 200 0000', $sample[1]->fresh()->phone);
        $this->assertNull($own->fresh()->phone);
    }
}
