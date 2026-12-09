<?php

declare(strict_types=1);

use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Matching\Enums\ReviewOutcome;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Settings\Settings;

it('keeps the admin panel for moderators and admins only', function (): void {
    foreach (['/admin', '/admin/reports', '/admin/matches', '/admin/claims', '/admin/users', '/admin/activity'] as $url) {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->moderator()->create())->get($url)->assertOk();
    }
});

it('keeps settings and account controls for admins only', function (): void {
    $moderator = User::factory()->moderator()->create();
    $target = User::factory()->create();

    $this->actingAs($moderator)->get('/admin/settings')->assertForbidden();
    $this->actingAs($moderator)->post(route('admin.users.suspend', $target), ['reason' => 'Spam'])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')->assertOk();
});

it('shows what needs attention on the overview', function (): void {
    Claim::factory()->create(['risk_level' => RiskLevel::High]);

    $this->actingAs(User::factory()->moderator()->create())->get('/admin')
        ->assertOk()
        ->assertSee('High-risk claims waiting');
});

it('says all clear when nothing needs attention', function (): void {
    $this->actingAs(User::factory()->moderator()->create())->get('/admin')->assertSee('All clear');
});

it('lets a moderator review a rejected strong match', function (): void {
    $lost = Report::factory()->lost()->create();
    $found = Report::factory()->found()->create();
    $match = ReportMatch::query()->create(['lost_report_id' => $lost->id, 'found_report_id' => $found->id, 'score' => 90, 'reasons' => ['Same category']]);
    $match->forceFill(['needs_review' => true])->save();
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->get('/admin/matches?tab=review')->assertOk()->assertSee('The score was wrong');
    $this->actingAs($moderator)->post(route('admin.matches.review', $match), ['outcome' => 'scorer_wrong'])->assertRedirect();

    $match = $match->fresh();

    expect($match->needs_review)->toBeFalse()
        ->and($match->review_outcome)->toBe(ReviewOutcome::ScorerWrong)
        ->and($match->reviewed_by)->toBe($moderator->id);
});

it('lets a moderator take a report down and restore it', function (): void {
    $report = Report::factory()->create();
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->post(route('admin.reports.hide', $report), ['reason' => 'Spam']);
    expect($report->fresh()->status)->toBe(ReportStatus::Rejected);

    $this->actingAs($moderator)->post(route('admin.reports.restore', $report));
    expect($report->fresh()->status)->toBe(ReportStatus::Open);
});

it('suspends an account: reports come down and the person is locked out', function (): void {
    $admin = User::factory()->admin()->create();
    $person = User::factory()->create(['email' => 'person@example.com']);
    $report = Report::factory()->for($person, 'owner')->create();

    $this->actingAs($admin)->post(route('admin.users.suspend', $person), ['reason' => 'Spam'])->assertRedirect();

    expect($person->fresh()->isSuspended())->toBeTrue()
        ->and($report->fresh()->status)->toBe(ReportStatus::Rejected);

    auth()->forgetGuards();
    $this->post('/login', ['email' => 'person@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('signs out a suspended person on their next request', function (): void {
    $person = User::factory()->create();
    $person->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Spam'])->save();

    $this->actingAs($person)->get('/my/reports')->assertRedirect(route('suspended'));
});

it('protects admins from being suspended and from changing their own role', function (): void {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.suspend', $other), ['reason' => 'Test'])->assertSessionHasErrors('domain');
    $this->actingAs($admin)->post(route('admin.users.role', $admin), ['role' => 'user'])->assertSessionHasErrors('domain');

    expect($other->fresh()->isSuspended())->toBeFalse()->and($admin->fresh()->isAdmin())->toBeTrue();
});

it('saves settings within limits and uses them', function (): void {
    $admin = User::factory()->admin()->create();
    $payload = collect(Settings::DEFINITIONS)->mapWithKeys(fn ($d, $key) => [str_replace('.', '_', $key) => app(Settings::class)->int($key)])->all();
    $payload['matching_threshold'] = 55;

    $this->actingAs($admin)->put('/admin/settings', $payload)->assertRedirect();

    expect(app(Settings::class)->int('matching.threshold'))->toBe(55);

    $payload['matching_threshold'] = 5;
    $this->actingAs($admin)->put('/admin/settings', $payload)->assertSessionHasErrors('matching_threshold');
});

it('rejects settings where high risk starts below medium', function (): void {
    $admin = User::factory()->admin()->create();
    $payload = collect(Settings::DEFINITIONS)->mapWithKeys(fn ($d, $key) => [str_replace('.', '_', $key) => app(Settings::class)->int($key)])->all();
    $payload['claims_risk_medium_from'] = 80;
    $payload['claims_risk_high_from'] = 40;

    $this->actingAs($admin)->put('/admin/settings', $payload)->assertSessionHasErrors('domain');
});

it('clears the unread badge once notifications are opened', function (): void {
    $user = User::factory()->create();
    $user->notifications()->create(['id' => (string) Illuminate\Support\Str::uuid(), 'type' => 'App\\Domain\\Claims\\Notifications\\ClaimReceived', 'data' => ['title' => 'New claim', 'body' => 'Review it', 'url' => '/'], 'read_at' => null]);

    expect($user->unreadNotifications()->count())->toBe(1);

    $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('New claim');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});
