<?php

namespace App\Http\Controllers;

use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterUnsubscribeController extends Controller
{
    public function __invoke(Request $request, NewsletterSubscriber $subscriber)
    {
        abort_unless($request->hasValidSignature(), 403);

        $subscriber->update(['status' => NewsletterStatus::Unsubscribed, 'unsubscribed_at' => now()]);

        return view('theme::pages.newsletter-unsubscribed');
    }
}
