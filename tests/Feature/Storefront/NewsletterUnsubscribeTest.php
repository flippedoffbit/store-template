<?php

use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('a valid signed unsubscribe link marks the subscriber unsubscribed', function () {
    $subscriber = NewsletterSubscriber::factory()->create(['status' => NewsletterStatus::Subscribed]);

    $url = URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber]);

    $this->get($url)->assertSuccessful();

    $fresh = $subscriber->fresh();
    expect($fresh->status)->toBe(NewsletterStatus::Unsubscribed)
        ->and($fresh->unsubscribed_at)->not->toBeNull();
});

test('an unsigned unsubscribe link is rejected', function () {
    $subscriber = NewsletterSubscriber::factory()->create(['status' => NewsletterStatus::Subscribed]);

    $this->get(route('newsletter.unsubscribe', ['subscriber' => $subscriber]))->assertForbidden();

    expect($subscriber->fresh()->status)->toBe(NewsletterStatus::Subscribed);
});
