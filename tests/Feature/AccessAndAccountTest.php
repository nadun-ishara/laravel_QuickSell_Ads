<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Location;
use App\Models\OauthIdentity;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessAndAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(string $role = 'user', array $attributes = []): User
    {
        return User::factory()->create(['role_id' => Role::firstWhere('slug', $role)->id] + $attributes);
    }

    private function ad(User $owner, array $attributes = []): Advertisement
    {
        return Advertisement::factory()->create($attributes + [
            'user_id' => $owner->id,
            'category_id' => Category::firstOrCreate(['slug' => 'vehicles'], ['name' => 'Vehicles'])->id,
            'location_id' => Location::firstOrCreate(['slug' => 'galle'], ['name' => 'Galle'])->id,
        ]);
    }

    private function mockGoogle(string $id, string $email): void
    {
        $google = (new GoogleUser)->map(['id' => $id, 'name' => 'G', 'email' => $email])->setToken('token');
        Socialite::shouldReceive('driver->stateless->user')->andReturn($google);
    }

    #[DataProvider('hiddenStatuses')]
    public function test_unapproved_ads_are_only_visible_to_owner_and_staff(string $status): void
    {
        $owner = $this->user();
        $ad = $this->ad($owner, ['status' => $status]);

        $this->get("/view-ad/{$ad->id}")->assertNotFound();

        foreach (["/view-ad/{$ad->id}", "/ads/{$ad->id}"] as $url) {
            $this->actingAs($this->user())->get($url)->assertNotFound();
            $this->actingAs($owner)->get($url)->assertOk();
            $this->actingAs($this->user('moderator'))->get($url)->assertOk();
            $this->actingAs($this->user('admin'))->get($url)->assertRedirect("/admin/moderation/{$ad->id}");
        }
    }

    public static function hiddenStatuses(): array
    {
        return [['pending'], ['rejected']];
    }

    public function test_active_ads_are_visible_to_everyone(): void
    {
        $ad = $this->ad($this->user(), ['status' => 'active']);

        $this->get("/view-ad/{$ad->id}")->assertOk();
        $this->actingAs($this->user())->get("/ads/{$ad->id}")->assertOk();
    }

    public function test_only_admins_can_manage_categories_and_locations(): void
    {
        foreach (['/categories', '/categories/create', '/locations', '/locations/create'] as $url) {
            $this->actingAs($this->user('moderator'))->get($url)->assertForbidden();
            $this->actingAs($this->user())->get($url)->assertForbidden();
            $this->actingAs($this->user('admin'))->get($url)->assertOk();
        }

        $this->actingAs($this->user('moderator'))->post('/categories', ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->user('moderator'))->post('/locations', ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->user('moderator'))->get('/admin/moderation')->assertOk();
    }

    public function test_guests_are_sent_to_login_from_admin_pages(): void
    {
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_suspended_user_cannot_log_in_with_password(): void
    {
        $user = $this->user('user', ['status' => 'suspended']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => User::SUSPENDED_MESSAGE]);
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    public function test_user_suspended_while_logged_in_is_logged_out(): void
    {
        $this->actingAs($this->user('user', ['status' => 'suspended']))
            ->get('/profile')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in_with_google(): void
    {
        $user = $this->user('user', ['status' => 'suspended']);
        $this->mockGoogle('g1', $user->email);

        // Matched by email, then by an already linked identity
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->oauthIdentities()->create(['provider_name' => 'google', 'provider_id' => 'g1', 'access_token' => 't']);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_and_new_users_can_log_in_with_google(): void
    {
        $this->mockGoogle('g2', 'new@example.com');

        $this->get('/auth/google/callback')->assertRedirect('/');
        $this->assertAuthenticatedAs(User::firstWhere('email', 'new@example.com'));
    }

    public function test_search_ignores_case(): void
    {
        $this->ad($this->user(), ['status' => 'active', 'title' => 'Toyota Corolla']);

        $this->get('/search?query=toyota')->assertOk()->assertSee('Toyota Corolla');
        $this->get('/search?query=honda')->assertOk()->assertDontSee('Toyota Corolla');
    }

    public function test_deleting_an_account_removes_only_its_own_data(): void
    {
        Storage::fake('public');
        $user = $this->user();
        $other = $this->user();

        foreach ([[$user, 'mine'], [$other, 'theirs']] as [$owner, $name]) {
            Storage::disk('public')->put("ads/{$name}.jpg", 'x');
            $this->ad($owner)->images()->create(['file_path' => "ads/{$name}.jpg"]);
            $owner->oauthIdentities()->create(['provider_name' => 'google', 'provider_id' => $name, 'access_token' => 't']);
        }

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        $this->assertSame([$other->id], Advertisement::pluck('user_id')->all());
        $this->assertSame([$other->id], OauthIdentity::pluck('user_id')->all());
        $this->assertDatabaseCount('ad_images', 1);
        Storage::disk('public')->assertMissing('ads/mine.jpg');
        Storage::disk('public')->assertExists('ads/theirs.jpg');
    }

    public function test_delete_account_form_posts_to_the_right_url(): void
    {
        $this->actingAs($this->user())->get('/profile')
            ->assertSee('action="'.route('profile.destroy').'" class="p-8"', false);
    }
}
