<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use Faker\Factory;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\note;
use function Laravel\Prompts\password;
use function Laravel\Prompts\table;
use function Laravel\Prompts\text;

/**
 * First-run onboarding for the store. Idempotent and safe to re-run: it creates
 * the admin roles, a prepared owner/manager/support account trio sharing a base
 * password, baseline store settings, and (optionally) demo data — then records
 * that setup ran so redeploys don't force the operator back through the prompts.
 *
 * Designed to be driven either interactively (deploy.sh) or unattended via
 * flags / env vars (ADMIN_EMAIL, ADMIN_NAME, ADMIN_BASE_PASSWORD) for CI.
 */
class InstallCommand extends Command
{
    protected $signature = 'app:install
        {--owner-name= : Display name for the owner account}
        {--owner-email= : Email for the owner account (falls back to ADMIN_EMAIL)}
        {--base-password= : Shared password for the prepared accounts (falls back to ADMIN_BASE_PASSWORD)}
        {--company= : Store / company name}
        {--url= : Application URL to write to .env (APP_URL)}
        {--prepared : Force-create the manager & support accounts}
        {--no-prepared : Skip the manager & support accounts (owner only)}
        {--samples : Seed the demo catalog & content}
        {--no-samples : Skip demo data}
        {--reset-passwords : Reset existing admin accounts to the base password}
        {--force : Re-run onboarding even if the store is already set up}';

    protected $description = 'Onboard the store: roles, admin accounts, base settings and optional demo data.';

    /** @var array<int, array{string, string, string, string}> */
    private array $accountSummary = [];

    public function handle(): int
    {
        $interactive = ! $this->option('no-interaction') && $this->input->isInteractive();

        note('Store setup');

        if (! $this->confirmReconfigureIfInstalled($interactive)) {
            $this->info('Setup left unchanged.');

            return self::SUCCESS;
        }

        $this->ensureRoles();

        $company = $this->resolveCompany($interactive);
        $this->applyAppIdentity($company, $interactive);

        $ownerName = $this->option('owner-name') ?: env('ADMIN_NAME') ?: 'Store Owner';
        $ownerEmail = $this->resolveOwnerEmail($interactive);
        [$basePassword, $generated] = $this->resolveBasePassword($interactive);

        $this->upsertAdmin($ownerName, $ownerEmail, $basePassword, 'owner');

        if ($this->wantsPreparedAccounts($interactive)) {
            $domain = Str::after($ownerEmail, '@') ?: 'example.com';
            $this->createPreparedAccount($interactive, 'Store Manager', "manager@{$domain}", $basePassword, 'manager');
            $this->createPreparedAccount($interactive, 'Support Agent', "support@{$domain}", $basePassword, 'support');
        }

        $this->applyStoreSettings($company, $ownerEmail, $interactive);

        if ($this->wantsSampleData($interactive)) {
            $this->seedSampleData();
        }

        $this->markInstalled();
        $this->printSummary($basePassword, $generated);

        return self::SUCCESS;
    }

    private function confirmReconfigureIfInstalled(bool $interactive): bool
    {
        $installed = Setting::query()->where('group', 'system')->where('key', 'installed_at')->exists();

        if (! $installed || $this->option('force')) {
            return true;
        }

        if (! $interactive) {
            $this->info('Store already set up — skipping (pass --force to re-run).');

            return false;
        }

        return confirm('This store is already set up. Reconfigure? Existing data is preserved.', default: false);
    }

    private function ensureRoles(): void
    {
        foreach (['owner', 'manager', 'support'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function resolveCompany(bool $interactive): string
    {
        $current = (string) (Setting::query()->where('group', 'company')->where('key', 'name')->value('value')
            ?? config('app.name'));

        if ($fromOption = $this->option('company')) {
            return $fromOption;
        }

        if ($current === 'Laravel') {
            $current = '';
        }

        return $interactive
            ? text('Store / company name', default: $current, required: true)
            : ($current ?: 'My Store');
    }

    private function applyAppIdentity(string $company, bool $interactive): void
    {
        $url = $this->option('url')
            ?: ($interactive ? text('Application URL', default: (string) config('app.url')) : (string) config('app.url'));

        $this->writeEnv([
            'APP_NAME' => $company,
            'APP_URL' => $url,
        ]);

        // Keep the running process consistent for the rest of this command.
        config(['app.name' => $company, 'app.url' => $url]);
    }

    private function resolveOwnerEmail(bool $interactive): string
    {
        $email = $this->option('owner-email') ?: env('ADMIN_EMAIL');

        if ($email) {
            return $email;
        }

        if (! $interactive) {
            return 'admin@example.com';
        }

        return text(
            'Owner account email',
            placeholder: 'you@yourstore.com',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
        );
    }

    /**
     * @return array{0: string, 1: bool} the password and whether it was generated
     */
    private function resolveBasePassword(bool $interactive): array
    {
        if ($provided = ($this->option('base-password') ?: env('ADMIN_BASE_PASSWORD'))) {
            return [$provided, false];
        }

        if ($interactive && ! confirm('Generate a secure base password automatically?', default: true)) {
            $entered = password(
                'Base password for the admin accounts',
                required: true,
                validate: fn (string $value) => strlen($value) < 8 ? 'Use at least 8 characters.' : null,
            );

            return [$entered, false];
        }

        return [Str::password(16), true];
    }

    private function wantsPreparedAccounts(bool $interactive): bool
    {
        if ($this->option('no-prepared')) {
            return false;
        }

        if ($this->option('prepared')) {
            return true;
        }

        return $interactive
            ? confirm('Create prepared manager and support accounts (sharing the base password)?', default: true)
            : true;
    }

    private function createPreparedAccount(bool $interactive, string $defaultName, string $defaultEmail, string $password, string $role): void
    {
        $email = $interactive
            ? text(ucfirst($role).' account email', default: $defaultEmail, required: true,
                validate: fn (string $v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.')
            : $defaultEmail;

        $this->upsertAdmin($defaultName, $email, $password, $role);
    }

    private function upsertAdmin(string $name, string $email, string $password, string $role): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->name = $name;

        // Only (re)set the password for brand-new accounts, or when explicitly
        // asked — re-running setup must never silently reset a live admin login.
        // The shared base password must be changed on first login (the flag is
        // cleared automatically then).
        if ($isNew || $this->option('reset-passwords')) {
            $user->password = $password; // hashed by the model's cast
            $user->must_change_password = true;
        }

        $user->is_admin = true; // not mass-assignable; set directly
        $user->save();
        $user->syncRoles([$role]);

        $this->accountSummary[] = [$name, $email, $role, $isNew ? 'created' : 'existing'];
    }

    private function applyStoreSettings(string $company, string $ownerEmail, bool $interactive): void
    {
        // Baseline settings the pricing/checkout code expects — created only if
        // missing so an operator's later edits are never clobbered on redeploy.
        $baseline = [
            ['tax', 'home_state_code', '27'],
            ['tax', 'prices_include_tax', false],
            ['tax', 'display_shop', 'excl'],
            ['tax', 'display_cart', 'excl'],
            ['tax', 'round_at', 'line'],
            ['store', 'checkout_reservation_minutes', 30],
            ['payment', 'ttl_minutes', 20],
        ];

        foreach ($baseline as [$group, $key, $value]) {
            Setting::query()->firstOrCreate(['group' => $group, 'key' => $key], ['value' => $value]);
        }

        $alertEmail = $interactive
            ? text('Admin alert email (order/payment notifications)', default: $ownerEmail, required: true)
            : $ownerEmail;

        Setting::query()->updateOrCreate(['group' => 'company', 'key' => 'name'], ['value' => $company]);
        Setting::query()->updateOrCreate(['group' => 'store', 'key' => 'admin_alert_email'], ['value' => $alertEmail]);
    }

    private function wantsSampleData(bool $interactive): bool
    {
        $default = ! app()->environment('production');

        if ($this->option('no-samples')) {
            return false;
        }

        if ($this->option('samples')) {
            return true;
        }

        return $interactive
            ? confirm('Seed demo catalog and content (sample data)?', default: $default)
            : $default;
    }

    private function seedSampleData(): void
    {
        // The demo seeders use model factories, which depend on fakerphp/faker —
        // a dev dependency absent from a --no-dev production build. Skip cleanly
        // rather than fataling (which would leave setup half-done and loop).
        if (! function_exists('fake') && ! class_exists(Factory::class)) {
            $this->warn('Skipping demo data: it needs dev dependencies (faker) not present in this build.');

            return;
        }

        try {
            foreach (['Database\\Seeders\\CatalogSeeder', 'Database\\Seeders\\ContentSeeder'] as $seeder) {
                $this->callSilently('db:seed', ['--class' => $seeder, '--force' => true]);
            }

            $this->info('Demo catalog and content seeded.');
        } catch (\Throwable $e) {
            $this->warn('Demo data seeding failed and was skipped: '.$e->getMessage());
        }
    }

    private function markInstalled(): void
    {
        Setting::query()->updateOrCreate(
            ['group' => 'system', 'key' => 'installed_at'],
            ['value' => now()->toIso8601String()],
        );
    }

    private function printSummary(string $basePassword, bool $generated): void
    {
        $this->newLine();
        table(['Name', 'Email', 'Role', 'Status'], $this->accountSummary);

        if ($generated) {
            note("Generated base password: {$basePassword}");
            $this->warn('Save this password now — it will not be shown again. Change it after first login.');
        } else {
            note('Admin accounts use the base password you provided.');
        }

        $this->newLine();
        $this->info('Setup complete. Sign in at: '.rtrim((string) config('app.url'), '/').'/admin');
    }

    /**
     * Update or append keys in the project .env file.
     *
     * @param  array<string, string|null>  $values
     */
    private function writeEnv(array $values): void
    {
        // Never touch the developer's .env from the test suite.
        if (app()->environment('testing')) {
            return;
        }

        $path = base_path('.env');

        if (! is_file($path)) {
            return;
        }

        $content = (string) file_get_contents($path);

        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }

            $line = $key.'='.$this->escapeEnvValue($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            $content = preg_match($pattern, $content)
                ? preg_replace_callback($pattern, fn () => $line, $content)
                : rtrim($content, "\n")."\n".$line."\n";
        }

        file_put_contents($path, $content);
    }

    private function escapeEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s"\'#=]/', $value)) {
            return '"'.str_replace('"', '\"', $value).'"';
        }

        return $value;
    }
}
