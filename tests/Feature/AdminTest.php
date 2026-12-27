<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesAds;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use CreatesAds, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = $this->user('admin');
    }

    public function test_page_access_by_role(): void
    {
        $adminOnly = ['/admin/dashboard', '/admin/ads', '/admin/users'];
        $staff = ['/admin/moderation', '/admin/reports', '/admin/history'];

        foreach ([...$adminOnly, ...$staff] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
            $this->actingAs($this->user())->get($url)->assertForbidden();
        }
        $this->actingAs($this->user('moderator'));
        foreach ($staff as $url) {
            $this->get($url)->assertOk()->assertDontSee('All ads');
        }
        foreach ($adminOnly as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->patch("/admin/users/{$this->admin->id}/status", ['status' => 'suspended'])->assertForbidden();
        $this->actingAs($this->admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_admins_get_their_own_layout_and_customers_keep_theirs(): void
    {
        $sidebar = 'id="admin-sidebar"';

        foreach (['/admin/dashboard', '/categories', '/categories/create', '/locations', '/locations/create', '/profile'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk()->assertSee($sidebar, false)->assertDontSee('Post Your Ad');
        }
        $this->get('/admin/dashboard')->assertDontSee('View website');

        foreach (['user', 'moderator'] as $role) {
            $this->actingAs($this->user($role))->get('/profile')->assertOk()->assertDontSee($sidebar, false);
            $this->get('/')->assertOk()->assertDontSee($sidebar, false);
        }
        $this->get('/admin/moderation')->assertSee($sidebar, false);
    }

    public function test_admins_never_see_the_customer_website(): void
    {
        $ad = $this->ad(null, ['status' => 'active']);
        $this->actingAs($this->admin);

        foreach (['/', '/search', '/dashboard', '/ads/create', "/ads/{$ad->id}/edit", '/login'] as $url) {
            $this->followingRedirects()->get($url)->assertOk()->assertSee('Welcome back')->assertSee('id="admin-sidebar"', false);
        }
        foreach (["/view-ad/{$ad->id}", "/ads/{$ad->id}"] as $url) {
            $this->get($url)->assertRedirect("/admin/moderation/{$ad->id}");
        }
    }

    public function test_each_role_lands_on_its_own_page_after_login(): void
    {
        foreach (['admin' => '/admin/dashboard', 'moderator' => '/admin/moderation', 'user' => '/'] as $role => $page) {
            $this->post('/login', ['email' => $this->user($role)->email, 'password' => 'password'])->assertRedirect($page);
            $this->post('/logout');
        }
    }

    #[DataProvider('landingPages')]
    public function test_google_login_uses_the_same_landing_pages(string $role, string $page): void
    {
        $google = (new GoogleUser)->map(['id' => 'g1', 'name' => 'G', 'email' => $this->user($role)->email])->setToken('token');
        Socialite::shouldReceive('driver->stateless->user')->andReturn($google);

        // The first login links the account, the second one uses that link
        $this->get('/auth/google/callback')->assertRedirect($page);
        $this->post('/logout');
        $this->get('/auth/google/callback')->assertRedirect($page);
    }

    public static function landingPages(): array
    {
        return [['admin', '/admin/dashboard'], ['moderator', '/admin/moderation'], ['user', '/']];
    }

    public function test_dashboard_numbers_are_real(): void
    {
        $seller = $this->user();
        $moderator = $this->user('moderator');
        $this->ad($seller, ['status' => 'active']);
        $this->ad($seller, ['status' => 'rejected']);
        $pending = $this->ad($seller);
        Category::create(['name' => 'Empty', 'slug' => 'empty']);
        $this->actingAs($moderator)->post("/admin/ads/{$pending->id}/approve");

        $response = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame(3, $response->viewData('userCount'));
        $this->assertEquals(['active' => 2, 'rejected' => 1], $response->viewData('adsByStatus')->all());
        $this->assertSame(['Vehicles' => 3, 'Empty' => 0], $response->viewData('categories')->pluck('advertisements_count', 'name')->all());

        $activity = $response->viewData('moderators')->firstWhere('id', $moderator->id);
        $this->assertSame([1, 1, 0, 0], [$activity->moderations_count, $activity->approved_count, $activity->rejected_count, $activity->taken_down_count]);
    }

    public function test_users_page_is_view_only_with_percentages(): void
    {
        $this->user('user', ['name' => 'Saman Kumara', 'status' => 'suspended']);
        $seller = $this->user('user', ['name' => 'Someone Else']);
        $this->ad($seller);
        $this->ad($seller);
        $this->user('moderator');
        $this->actingAs($this->admin);

        $response = $this->get('/admin/users')->assertOk()->assertSee('Saman Kumara');
        $stats = $response->viewData('stats');
        $this->assertSame([4, 3, 1, 1], [$stats['total'], $stats['active'], $stats['suspended'], $stats['sellers']]);
        $this->assertEquals([1 => 1, 2 => 1, 3 => 2], $stats['roles']->all());
        $response->assertSeeInOrder(['Active users', '75%', 'Suspended users', '25%', 'Users with ads', '25%', 'Users by role', '50%']);

        // Nothing on the page can change a user: the only POST form is the log out button
        $this->assertSame(1, substr_count($response->getContent(), 'method="POST"'));
        $response->assertDontSee('name="role_id"', false)->assertDontSee('Suspend<', false);

        // Filters change the list, not the percentages
        $filtered = $this->get('/admin/users?q=saman')->assertSee('Saman Kumara')->assertDontSee('Someone Else');
        $this->assertSame(4, $filtered->viewData('stats')['total']);
    }

    public function test_admin_can_suspend_a_seller_from_the_review_page(): void
    {
        $ad = $this->ad();
        $form = "/admin/users/{$ad->user_id}/status";

        $this->actingAs($this->user('moderator'))->get("/admin/moderation/{$ad->id}")->assertOk()->assertDontSee($form);
        $this->actingAs($this->admin)->get("/admin/moderation/{$ad->id}")->assertSee($form);

        $this->patch($form, ['status' => 'suspended'])->assertSessionHas('success');
        $this->assertTrue($ad->user->refresh()->isSuspended());
        $this->patch($form, ['status' => 'active']);
        $this->assertFalse($ad->user->refresh()->isSuspended());
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin);
        $this->patch("/admin/users/{$this->admin->id}/status", ['status' => 'suspended'])->assertForbidden();
    }

    public function test_all_ads_can_be_searched_and_filtered(): void
    {
        $this->ad(null, ['title' => 'Live Car', 'status' => 'active']);
        $this->ad(null, ['title' => 'Waiting Car']);
        $this->actingAs($this->admin);

        $this->get('/admin/ads')->assertSee('Live Car')->assertSee('Waiting Car');
        $this->get('/admin/ads?status=active&q=car')->assertSee('Live Car')->assertDontSee('Waiting Car');
    }

    public function test_categories_and_locations_can_be_managed(): void
    {
        foreach ([['categories', Category::class], ['locations', Location::class]] as [$path, $model]) {
            $this->actingAs($this->admin);
            $this->post("/{$path}", ['name' => 'Home Garden'])->assertRedirect("/{$path}");
            $item = $model::firstWhere('slug', 'home-garden');

            $this->get("/{$path}/{$item->id}/edit")->assertOk()->assertSee('Home Garden');

            // Duplicates, also with other capital letters, give a message instead of a crash
            $this->post("/{$path}", ['name' => 'home GARDEN'])->assertSessionHasErrors('slug');
            $this->post("/{$path}", ['name' => '!!!'])->assertSessionHasErrors('name');

            $this->put("/{$path}/{$item->id}", ['name' => 'Home Garden'])->assertSessionHasNoErrors();
            $this->put("/{$path}/{$item->id}", ['name' => 'Garden'])->assertRedirect("/{$path}");
            $this->assertSame('garden', $item->refresh()->slug);

            // No loops: an item can't go under itself or its own child
            $child = $model::create(['name' => 'Child', 'slug' => 'child', 'parent_id' => $item->id]);
            foreach ([$item->id, $child->id] as $parent) {
                $this->put("/{$path}/{$item->id}", ['name' => 'Garden', 'parent_id' => $parent])->assertSessionHasErrors('parent_id');
            }

            $this->delete("/{$path}/{$item->id}")->assertSessionHas('error');
            $this->delete("/{$path}/{$child->id}")->assertSessionHas('success');
            $this->delete("/{$path}/{$item->id}")->assertSessionHas('success');
            $this->assertNull($item->fresh());
            $this->post("/{$path}", ['name' => ['x']])->assertSessionHasErrors('name');

            $this->actingAs($this->user('moderator'))->post("/{$path}", ['name' => 'X'])->assertForbidden();
        }
    }

    public function test_categories_and_locations_in_use_cannot_be_deleted(): void
    {
        $ad = $this->ad();
        $this->actingAs($this->admin);

        $this->delete("/categories/{$ad->category_id}")->assertSessionHas('error');
        $this->delete("/locations/{$ad->location_id}")->assertSessionHas('error');
        $this->assertNotNull($ad->fresh());
        $this->get('/categories')->assertOk();
        $this->get('/locations')->assertOk();
    }
}
