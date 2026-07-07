<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function runInstall(array $extra = []): int
{
    $args = array_merge([
        '--no-interaction' => true,
        '--owner-email' => 'owner@example.test',
        '--owner-name' => 'Test Owner',
        '--base-password' => 'BasePass123',
        '--company' => 'Test Store',
        '--no-samples' => true,
    ], $extra);

    return Artisan::call('app:install', $args);
}

it('creates the roles and the admin trio with the base password', function () {
    runInstall();

    expect(Role::pluck('name')->all())->toContain('owner', 'manager', 'support');

    $owner = User::where('email', 'owner@example.test')->first();
    expect($owner)->not->toBeNull()
        ->and($owner->is_admin)->toBeTrue()
        ->and($owner->hasRole('owner'))->toBeTrue()
        ->and($owner->must_change_password)->toBeTrue()
        ->and(Hash::check('BasePass123', $owner->password))->toBeTrue();

    $domain = 'example.test';
    expect(User::where('email', "manager@{$domain}")->first()?->hasRole('manager'))->toBeTrue()
        ->and(User::where('email', "support@{$domain}")->first()?->hasRole('support'))->toBeTrue()
        ->and(User::whereIn('email', ['owner@example.test', "manager@{$domain}", "support@{$domain}"])->count())->toBe(3);
});

it('seeds baseline settings and marks itself installed', function () {
    runInstall();

    expect(Setting::where('group', 'company')->where('key', 'name')->value('value'))->toBe('Test Store')
        ->and(Setting::where('group', 'store')->where('key', 'admin_alert_email')->value('value'))->toBe('owner@example.test')
        ->and(Setting::where('group', 'tax')->where('key', 'round_at')->value('value'))->toBe('line')
        ->and(Setting::where('group', 'system')->where('key', 'installed_at')->exists())->toBeTrue();
});

it('is idempotent and does not reset an existing password on re-run', function () {
    runInstall();

    // Simulate the owner having changed their password after first login.
    $owner = User::where('email', 'owner@example.test')->first();
    $owner->forceFill(['password' => Hash::make('MyOwnPassword'), 'must_change_password' => false])->save();

    // Re-run: already installed, so it should no-op (no --force).
    runInstall();

    $owner->refresh();
    expect(User::count())->toBe(3)
        ->and(Hash::check('MyOwnPassword', $owner->password))->toBeTrue()
        ->and($owner->must_change_password)->toBeFalse();
});

it('only skips onboarding, still respects --force to reconfigure', function () {
    runInstall();
    expect(runInstall(['--force' => true]))->toBe(0);
    expect(User::count())->toBe(3);
});

it('clears must_change_password when the user changes their own password', function () {
    runInstall();
    $owner = User::where('email', 'owner@example.test')->first();
    expect($owner->must_change_password)->toBeTrue();

    $owner->password = 'ANewSecret123';
    $owner->save();

    expect($owner->fresh()->must_change_password)->toBeFalse();
});
