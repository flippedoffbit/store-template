<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

/**
 * Static guard for the "no SQLite-only SQL, painless swap to MySQL/Postgres"
 * convention (BUILD_PLAN.md §2). This repo's sandbox only has the sqlite PDO
 * driver installed, so this cannot be a literal two-driver migrate run —
 * instead it scans every migration file for the patterns that would break
 * portability if they slipped in.
 */
uses(RefreshDatabase::class);

function migrationFiles(): array
{
    return glob(database_path('migrations/*.php'));
}

/**
 * Strip comments so commented-out sample code (e.g. Spatie's stubbed-out
 * `// $table->engine('InnoDB');` MySQL hint) doesn't trip the guard below.
 */
function stripPhpComments(string $source): string
{
    $stripped = '';

    foreach (token_get_all($source) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }

        $stripped .= is_array($token) ? $token[1] : $token;
    }

    return $stripped;
}

test('migrations exist to scan', function () {
    expect(migrationFiles())->not->toBeEmpty();
});

test('no migration uses the DB enum column type', function () {
    foreach (migrationFiles() as $file) {
        expect(stripPhpComments(file_get_contents($file)))
            ->not->toMatch('/->enum\(/', 'Forbidden ->enum() column in '.basename($file));
    }
});

test('no migration contains raw driver-specific SQL', function () {
    $forbiddenPatterns = [
        '/PRAGMA\s/i' => 'raw PRAGMA statement (sqlite-only; belongs in AppServiceProvider\'s ConnectionEstablished listener)',
        '/AUTO_INCREMENT/i' => 'MySQL-only AUTO_INCREMENT',
        '/SERIAL\b/i' => 'Postgres-only SERIAL type',
        '/NEXTVAL\(/i' => 'Postgres-only sequence call',
        '/ENGINE\s*=/i' => 'MySQL-only ENGINE clause',
        '/->engine\(/' => 'MySQL-only Schema::engine()',
    ];

    foreach (migrationFiles() as $file) {
        $contents = stripPhpComments(file_get_contents($file));

        foreach ($forbiddenPatterns as $pattern => $description) {
            expect($contents)->not->toMatch($pattern, "Forbidden {$description} in ".basename($file));
        }
    }
});

test('migrations run cleanly against sqlite', function () {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('permissions'))->toBeTrue()
        ->and(Schema::hasTable('activity_log'))->toBeTrue()
        ->and(Schema::hasTable('features'))->toBeTrue();
});
