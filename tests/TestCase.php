<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * QUEUE_CONNECTION=sync in testing means jobs like GenerateOrderInvoiceJob,
     * DownloadProductImageJob, and DeliverWebhookJob run inline during any
     * test that reaches them — without this, they'd write real files to the
     * real `local`/`public` disks, or make real outbound HTTP calls, on
     * every test run. Storage is faked outright (no test needs the real
     * disk). HTTP is handled differently: preventStrayRequests() alone
     * (without a blanket Http::fake()) throws on any unfaked request rather
     * than silently returning a fake 200 — a blanket Http::fake() here would
     * shadow every test's own Http::fake([...]) patterns, since Laravel
     * matches stubs in registration order and a catch-all registered first
     * always wins.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Http::preventStrayRequests();
    }
}
