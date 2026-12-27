<?php

namespace Tests\Feature;

use App\Mail\StaffInvitationMail;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\CreatesAds;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use CreatesAds, RefreshDatabase;

    private const URLS = [
        'moderation' => '/admin/moderation',
        'reports' => '/admin/reports',
        'history' => '/admin/history',
        'ads' => '/admin/ads',
        'categories' => '/categories',
        'locations' => '/locations',
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = $this->user('admin');
    }

    private function moderator(array $permissions): User
    {
        $user = $this->user('moderator');
        $user->saveStaffDetails(['permissions' => $permissions]);

        return $user->fresh();
    }

    private function form(array $changes = []): array
    {
        return $changes + ['name' => 'Amaya Dias', 'email' => 'Amaya@Example.com', 'role' => 'moderator',
            'job_title' => 'Reviewer', 'phone' => '077 123 4567', 'permissions' => ['reports', 'categories']];
    }

    public function test_only_admins_can_see_and_manage_staff(): void
    {
        $member = $this->moderator(array_keys(Staff::PAGES));

        foreach ([$member, $this->user()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/staff')->assertForbidden();
            $this->get('/admin/staff/create')->assertForbidden();
            $this->post('/admin/staff', $this->form())->assertForbidden();
            $this->put("/admin/staff/{$member->id}", $this->form(['role' => 'admin']))->assertForbidden();
            $this->delete("/admin/staff/{$this->admin->id}")->assertForbidden();
        }
        $this->actingAs($member)->get('/admin/moderation')->assertDontSee('/admin/staff')->assertDontSee('/admin/users');
        $this->actingAs($this->admin)->get('/admin/staff')->assertOk()->assertSee($member->name)->assertSee('/admin/staff/create');
    }

    public function test_each_page_opens_only_with_its_permission(): void
    {
        foreach (self::URLS as $page => $url) {
            $member = $this->moderator([$page]);
            $this->assertSame($url, route($member->homeRoute(), absolute: false));

            foreach (self::URLS as $otherPage => $otherUrl) {
                $response = $this->actingAs($member)->get($otherUrl);
                $otherPage === $page ? $response->assertOk() : $response->assertForbidden();
            }

            // The sidebar has exactly the one link
            preg_match('~<nav aria-label="Admin".*?</nav>~s', $this->get($url)->getContent(), $nav);
            $this->assertSame(1, substr_count($nav[0], '<a '), $page);
            $this->assertStringContainsString($url.'"', $nav[0]);
        }
    }

    public function test_actions_follow_page_access(): void
    {
        Queue::fake();
        $reason = ['reason' => 'Wrong category'];
        $pending = $this->ad();
        $active = $this->ad(null, ['status' => 'active']);

        $this->actingAs($this->moderator(['history']));
        $this->get("/admin/moderation/{$pending->id}")->assertOk()->assertDontSee('/approve"', false)->assertDontSee('/reject"', false);
        $this->get("/admin/moderation/{$active->id}")->assertOk()->assertDontSee('/take-down"', false);
        $this->post("/admin/ads/{$pending->id}/approve")->assertForbidden();
        $this->post("/admin/ads/{$pending->id}/reject", $reason)->assertForbidden();
        $this->post("/admin/ads/{$active->id}/take-down", $reason)->assertForbidden();
        $this->post("/admin/reports/{$active->id}/dismiss")->assertForbidden();

        $this->actingAs($this->moderator(['categories']));
        $this->get("/admin/moderation/{$pending->id}")->assertForbidden();
        $this->post('/categories', ['name' => 'Garden'])->assertRedirect('/categories');
        $this->post('/locations', ['name' => 'Ella'])->assertForbidden();

        $this->actingAs($this->moderator(['reports']));
        $this->post("/admin/ads/{$pending->id}/approve")->assertForbidden();
        $this->followingRedirects()->post("/admin/ads/{$active->id}/take-down", $reason)->assertOk();
        $this->assertSame('rejected', $active->refresh()->status);
    }

    /** Adds Amaya as the admin and returns the new account. */
    private function invite(): User
    {
        $this->actingAs($this->admin)->post('/admin/staff', $this->form())->assertRedirect('/admin/staff')->assertSessionHasNoErrors();

        return User::firstWhere('email', 'amaya@example.com');
    }

    public function test_invited_staff_create_their_own_password_and_log_in(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->get('/admin/staff/create')->assertOk()
            ->assertDontSee('type="password"', false)->assertDontSee('name="phone"', false)->assertDontSee('name="job_title"', false);

        // A password sent by the admin is ignored
        $this->post('/admin/staff', $this->form(['password' => 'admin-chosen']))->assertSessionHas('success', 'Invitation sent to amaya@example.com.');
        $member = User::firstWhere('email', 'amaya@example.com');
        $this->assertNull($member->password);
        $this->assertSame(['moderator', ['reports', 'categories'], true], [$member->role->slug, $member->staff->permissions, $member->isInvited()]);
        $this->get('/admin/staff')->assertSee('Invited')->assertSee('Resend invitation');

        $url = null;
        Mail::assertSent(StaffInvitationMail::class, function ($mail) use (&$url) {
            preg_match('~http\S+~', html_entity_decode(view('emails.staff-invitation-text', ['member' => $mail->member, 'url' => $mail->member->invitationUrl()])->render()), $link);
            $url = $link[0];
            $mail->assertSeeInHtml('Create my password')->assertSeeInHtml('Moderator');

            return $mail->hasTo('amaya@example.com');
        });

        // Can't log in before creating a password
        $this->post('/logout');
        $this->post('/login', ['email' => $member->email, 'password' => 'admin-chosen'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Works even if the admin is still logged in on the same browser
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('amaya@example.com');
        foreach ([['short', 'short'], ['my-own-pass', 'different'], ['', '']] as [$password, $confirmation]) {
            $this->post($url, ['password' => $password, 'password_confirmation' => $confirmation])->assertSessionHasErrors('password');
        }
        $this->post($url, ['password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass'])->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/login')->assertSee('Your password is ready')->assertSee('value="amaya@example.com"', false);
        $this->assertNotNull($member->fresh()->email_verified_at);

        $this->post('/login', ['email' => $member->email, 'password' => 'my-own-pass'])->assertRedirect('/admin/reports');
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/locations')->assertNotFound();
        $this->get('/locations')->assertForbidden();

        // The link works only once
        $this->get($url)->assertForbidden()->assertSee('This link does not work');
        $this->post($url, ['password' => 'stolen-pass', 'password_confirmation' => 'stolen-pass'])->assertForbidden();
        $this->assertTrue(password_verify('my-own-pass', $member->fresh()->password));
    }

    public function test_invitation_link_is_safe(): void
    {
        $member = $this->invite();
        $url = $member->invitationUrl();
        $this->post('/logout');

        // Changed link, or another person's id with this signature
        $this->get($url.'x')->assertForbidden();
        $this->get(str_replace("/invitation/{$member->id}/", "/invitation/{$this->admin->id}/", $url))->assertForbidden();
        $this->get(strtok($url, '?'))->assertForbidden();
        $this->get($this->admin->invitationUrl())->assertForbidden();

        // Suspended, removed from the staff, new email address, expired
        $member->update(['status' => 'suspended']);
        $this->get($url)->assertForbidden();
        $member->update(['status' => 'active']);
        $this->get($url)->assertOk();
        $this->travel(User::INVITATION_DAYS * 24 + 1)->hours();
        $this->get($url)->assertForbidden();
        $this->travelBack();
        $member->update(['email' => 'new@example.com']);
        $this->get($url)->assertForbidden();
        $this->get($member->invitationUrl())->assertOk();
        $member->changeRole(\App\Models\Role::firstWhere('slug', 'user'));
        $this->get($member->invitationUrl())->assertForbidden();
    }

    public function test_invitation_can_be_sent_again(): void
    {
        Mail::fake();
        $member = $this->invite();
        $invite = "/admin/staff/{$member->id}/invitation";

        $this->post($invite)->assertRedirect('/admin/staff')->assertSessionHas('success');
        Mail::assertSentCount(2);

        // A new address gets a new email, other changes don't
        $this->put("/admin/staff/{$member->id}", $this->form(['name' => 'Amaya D']));
        Mail::assertSentCount(2);
        $this->put("/admin/staff/{$member->id}", $this->form(['email' => 'amaya2@example.com']));
        Mail::assertSentCount(3);
        Mail::assertSent(StaffInvitationMail::class, fn ($mail) => $mail->hasTo('amaya2@example.com'));

        // Not for people who already have a password, and only by admins
        $moderator = $this->user('moderator');
        $this->post("/admin/staff/{$moderator->id}/invitation")->assertNotFound();
        $this->actingAs($moderator)->post($invite)->assertForbidden();
        Mail::assertSentCount(3);
    }

    public function test_staff_member_is_kept_when_the_email_fails(): void
    {
        Mail::shouldReceive('to->send')->once()->andThrow(new TransportException('Server is down'));

        $this->actingAs($this->admin)->post('/admin/staff', $this->form())->assertRedirect('/admin/staff')->assertSessionHas('error');
        $this->assertTrue(User::firstWhere('email', 'amaya@example.com')->isInvited());
    }

    public function test_staff_form_is_validated(): void
    {
        $customer = $this->user();
        $this->actingAs($this->admin);

        foreach ([['email' => $customer->email], ['role' => 'user'], ['permissions' => []], ['name' => '']] as $bad) {
            $this->post('/admin/staff', $this->form($bad))->assertSessionHasErrors(array_key_first($bad));
        }
        $this->post('/admin/staff', $this->form(['permissions' => ['users']]))->assertSessionHasErrors('permissions.0');
        $this->get('/admin/staff/create')->assertOk();
        $this->assertNull(User::firstWhere('email', 'amaya@example.com'));
    }

    public function test_admin_can_edit_and_remove_staff(): void
    {
        $member = $this->moderator(['moderation']);
        $password = $member->password;
        $this->actingAs($this->admin);
        $url = "/admin/staff/{$member->id}";

        $this->get("{$url}/edit")->assertOk()->assertSee($member->email);
        $this->put($url, $this->form(['phone' => 'call me']))->assertSessionHasErrors('phone');
        $this->put($url, $this->form(['permissions' => ['locations']]))->assertSessionHasNoErrors();
        $member = $member->fresh();
        $this->assertSame(['Amaya Dias', ['locations'], $password], [$member->name, $member->staff->permissions, $member->password]);

        $this->put($url, $this->form(['role' => 'admin']))->assertSessionHasNoErrors();
        $this->assertTrue($member->fresh()->canOpen('ads'));

        $this->delete($url)->assertRedirect('/admin/staff');
        $member = $member->fresh();
        $this->assertSame('user', $member->role->slug);
        $this->assertNull($member->staff);
        $this->get("{$url}/edit")->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->actingAs($member)->get('/admin/moderation')->assertForbidden();
    }

    public function test_admin_cannot_demote_or_remove_themselves(): void
    {
        $this->actingAs($this->admin);
        $url = "/admin/staff/{$this->admin->id}";

        $this->get("{$url}/edit")->assertOk()->assertDontSee('name="role"', false);
        $this->put($url, $this->form(['role' => 'moderator']))->assertSessionHasNoErrors();
        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertSame('Reviewer', $this->admin->fresh()->staff->job_title);
        $this->delete($url)->assertForbidden();
    }

    public function test_admin_can_make_an_existing_customer_staff(): void
    {
        $customer = $this->user('user', ['name' => 'Old Customer', 'email' => 'old@example.com']);
        $ad = $this->ad($customer);
        $data = ['account' => 'existing', 'email' => 'OLD@example.com', 'role' => 'moderator', 'permissions' => ['history']];
        $this->actingAs($this->admin);
        Mail::fake();

        $this->post('/admin/staff', $data + ['name' => 'Changed', 'password' => 'changed-pass'])->assertRedirect('/admin/staff');
        $member = $customer->fresh();
        $this->assertSame(['Old Customer', 'moderator', ['history'], $customer->password],
            [$member->name, $member->role->slug, $member->staff->permissions, $member->password]);
        $this->assertNotNull($ad->fresh());
        Mail::assertNothingSent();

        // Not a customer (already staff) or no account at all
        $this->post('/admin/staff', $data)->assertSessionHasErrors('email');
        $this->post('/admin/staff', ['email' => 'nobody@example.com'] + $data)->assertSessionHasErrors('email');
    }

    public function test_staff_can_be_searched_and_filtered(): void
    {
        $this->user('moderator', ['name' => 'Kamal Mod']);
        $this->user('moderator', ['name' => 'Sunil Mod', 'status' => 'suspended']);
        $this->user('user', ['name' => 'Kamal Customer']);
        $this->actingAs($this->admin);

        $this->get('/admin/staff?q=kamal')->assertSee('Kamal Mod')->assertDontSee('Sunil Mod')->assertDontSee('Kamal Customer');
        $this->get('/admin/staff?status=suspended')->assertSee('Sunil Mod')->assertDontSee('Kamal Mod');
        $this->get('/admin/staff?role=admin')->assertDontSee('Kamal Mod');
    }

    public function test_migration_adds_existing_staff_with_todays_access(): void
    {
        $moderator = $this->user('moderator');
        $this->user();
        $migration = require database_path('migrations/2026_12_27_000000_create_staff_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame([$this->admin->id, $moderator->id], DB::table('staff')->orderBy('user_id')->pluck('user_id')->all());
        $this->assertSame(Staff::DEFAULT_PERMISSIONS, $moderator->fresh()->staff->permissions);
    }
}
