<?php

namespace Tests\Feature;

use App\Jobs\SendAdStatusEmail;
use App\Models\AdModeration;
use App\Models\AdReport;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\CreatesAds;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use CreatesAds, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Queue::fake();
    }

    public function test_review_page_shows_the_whole_ad(): void
    {
        $ad = $this->ad(null, ['description' => 'A very detailed description']);
        $ad->images()->createMany([['file_path' => 'ads/1.jpg'], ['file_path' => 'ads/2.jpg']]);

        $this->actingAs($this->user('moderator'))->get("/admin/moderation/{$ad->id}")->assertOk()
            ->assertSee('A very detailed description')->assertSee('ads/1.jpg')->assertSee('ads/2.jpg')->assertSee($ad->user->email);
    }

    public function test_approving_publishes_the_ad_and_records_who_did_it(): void
    {
        $ad = $this->ad();
        $moderator = $this->user('moderator');

        $this->actingAs($moderator)->post("/admin/ads/{$ad->id}/approve")->assertSessionHas('success');

        $this->assertSame('active', $ad->refresh()->status);
        $this->assertNotNull($ad->published_at);
        $this->assertDatabaseHas('ad_moderations', ['advertisement_id' => $ad->id, 'moderator_id' => $moderator->id, 'action' => 'approved']);
        Queue::assertPushed(SendAdStatusEmail::class, 1);
    }

    public function test_rejecting_needs_a_valid_reason(): void
    {
        $ad = $this->ad();
        $this->actingAs($this->user('moderator'));

        $this->post("/admin/ads/{$ad->id}/reject")->assertSessionHasErrors('reason');
        $this->post("/admin/ads/{$ad->id}/reject", ['reason' => 'Made up'])->assertSessionHasErrors('reason');
        $this->post("/admin/ads/{$ad->id}/reject", ['reason' => 'Other'])->assertSessionHasErrors('note');

        $this->assertSame('pending', $ad->refresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_rejection_reason_is_emailed_and_recorded(): void
    {
        $ad = $this->ad();

        $this->actingAs($this->user('moderator'))
            ->post("/admin/ads/{$ad->id}/reject", ['reason' => 'Wrong category', 'note' => 'Use Electronics'])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $ad->refresh()->status);
        $this->assertDatabaseHas('ad_moderations', ['action' => 'rejected', 'reason' => 'Wrong category', 'note' => 'Use Electronics']);
        Queue::assertPushed(SendAdStatusEmail::class, fn ($job) => str_contains($job->messageBody, 'Reason: Wrong category')
            && str_contains($job->messageBody, 'Details: Use Electronics'));
    }

    public function test_nobody_can_review_their_own_ad(): void
    {
        foreach (['moderator', 'admin'] as $role) {
            $staff = $this->user($role);
            $pending = $this->ad($staff);
            $active = $this->ad($staff, ['status' => 'active']);
            $this->actingAs($staff);

            $this->post("/admin/ads/{$pending->id}/approve")->assertForbidden();
            $this->post("/admin/ads/{$pending->id}/reject", ['reason' => 'Wrong category'])->assertForbidden();
            $this->post("/admin/ads/{$active->id}/take-down", ['reason' => 'Wrong category'])->assertForbidden();
            $this->post("/admin/reports/{$active->id}/dismiss")->assertForbidden();
            $this->get("/admin/moderation/{$pending->id}")->assertOk()->assertDontSee('ads/'.$pending->id.'/approve');
        }

        $this->assertDatabaseCount('ad_moderations', 0);
    }

    public function test_an_ad_is_only_decided_once(): void
    {
        $ad = $this->ad();

        $this->actingAs($this->user('moderator'))->post("/admin/ads/{$ad->id}/approve");
        $this->actingAs($this->user('moderator'))->post("/admin/ads/{$ad->id}/reject", ['reason' => 'Wrong category'])->assertSessionHas('error');

        $this->assertSame('active', $ad->refresh()->status);
        $this->assertDatabaseCount('ad_moderations', 1);
        Queue::assertPushed(SendAdStatusEmail::class, 1);
    }

    public function test_queue_can_be_searched_filtered_and_paginated(): void
    {
        $this->ad($this->user('user', ['name' => 'Nimal']), ['title' => 'Blue Bicycle']);
        $this->ad(null, ['title' => 'Old Radio']);
        $this->actingAs($this->user('moderator'));

        $this->get('/admin/moderation?q=bicycle')->assertSee('Blue Bicycle')->assertDontSee('Old Radio');
        $this->get('/admin/moderation?q=nimal')->assertSee('Blue Bicycle')->assertDontSee('Old Radio');
        $this->get('/admin/moderation?category=99')->assertDontSee('Blue Bicycle');

        foreach (range(1, 15) as $i) {
            $this->ad();
        }
        $this->assertCount(15, $this->get('/admin/moderation')->viewData('ads'));
        $this->assertCount(2, $this->get('/admin/moderation?page=2')->viewData('ads'));
    }

    public function test_history_is_kept_and_can_be_filtered(): void
    {
        $moderator = $this->user('moderator');
        $approved = $this->ad(null, ['title' => 'Approved One']);
        $rejected = $this->ad(null, ['title' => 'Rejected One']);
        $this->actingAs($moderator)->post("/admin/ads/{$approved->id}/approve");
        $this->post("/admin/ads/{$rejected->id}/reject", ['reason' => 'Spam or duplicate']);

        $this->get('/admin/history')->assertSee('Approved One')->assertSee('Rejected One')->assertSee($moderator->name);
        $this->get('/admin/history?action=rejected')->assertDontSee('Approved One')->assertSee('Spam or duplicate');

        $approved->delete();
        $moderator->delete();
        $this->assertSame(2, AdModeration::count());
        $this->actingAs($this->user('admin'))->get('/admin/history')->assertOk()->assertSee('Approved One')->assertSee('Deleted account');
    }

    public function test_users_can_report_live_ads_of_others(): void
    {
        $owner = $this->user();
        $ad = $this->ad($owner, ['status' => 'active']);
        $url = "/ads/{$ad->id}/report";

        $this->post($url, ['reason' => 'Scam or fraud'])->assertRedirect('/login');
        $this->actingAs($owner)->post($url, ['reason' => 'Scam or fraud'])->assertForbidden();

        $this->actingAs($this->user());
        $this->get("/view-ad/{$ad->id}")->assertSee('Report this ad');
        $this->post($url)->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'Scam or fraud'])->assertSessionHas('success');
        $this->post($url, ['reason' => 'Already sold'])->assertSessionHas('success');
        $this->assertSame(['Already sold'], AdReport::pluck('reason')->all());

        $this->post('/ads/'.$this->ad()->id.'/report', ['reason' => 'Already sold'])->assertForbidden();
    }

    public function test_reports_queue_dismiss_and_take_down(): void
    {
        $first = $this->ad(null, ['status' => 'active', 'title' => 'First Reported']);
        $second = $this->ad(null, ['status' => 'active', 'title' => 'Second Reported']);
        $first->reports()->create(['user_id' => $this->user()->id, 'reason' => 'Already sold']);
        $second->reports()->create(['user_id' => $this->user()->id, 'reason' => 'Scam or fraud']);
        $this->actingAs($this->user('moderator'));

        $this->get('/admin/reports')->assertSee('First Reported')->assertSee('Second Reported');
        $this->get('/admin/reports?reason=Already+sold')->assertSee('First Reported')->assertDontSee('Second Reported');

        $this->post("/admin/reports/{$first->id}/dismiss")->assertSessionHas('success');
        $this->assertSame('active', $first->refresh()->status);

        $this->post("/admin/ads/{$second->id}/take-down")->assertSessionHasErrors('reason');
        $this->post("/admin/ads/{$second->id}/take-down", ['reason' => 'Prohibited item'])->assertSessionHas('success');
        $this->assertSame('rejected', $second->refresh()->status);
        $this->assertDatabaseHas('ad_moderations', ['action' => 'taken_down', 'reason' => 'Prohibited item']);

        $this->assertSame(0, AdReport::open()->count());
        $this->get('/admin/reports')->assertDontSee('Second Reported');
    }
}
