<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * QUEUE_CONNECTION=sync in testing means jobs like GenerateOrderInvoiceJob
     * and DownloadProductImageJob run inline during any test that reaches
     * them — without this, they'd write real files to the real `local`/
     * `public` disks on every test run. Faked globally so no individual test
     * has to remember to do it.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }
}
