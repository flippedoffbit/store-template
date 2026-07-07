<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Crawls every resource's view/edit page against a real seeded record — the
 * "click a row" links the index-only smoke test never exercises.
 */
test('every admin view/edit page renders for a seeded record', function () {
    $this->seed();
    $this->actingAs(User::where('email', 'admin@example.com')->first());

    $failures = [];

    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        $record = $resource::getModel()::query()->first();

        if (! $record) {
            continue;
        }

        foreach (['view', 'edit'] as $page) {
            if (! array_key_exists($page, $resource::getPages())) {
                continue;
            }

            try {
                $url = $resource::getUrl($page, ['record' => $record]);
                $status = $this->get($url)->status();
            } catch (\Throwable $e) {
                $failures[class_basename($resource)." {$page}"] = substr($e->getMessage(), 0, 80);

                continue;
            }

            if ($status !== 200) {
                $failures[class_basename($resource)." {$page}"] = $status;
            }
        }
    }

    expect($failures)->toBe([]);
});
