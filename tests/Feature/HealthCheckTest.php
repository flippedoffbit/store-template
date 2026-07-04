<?php

use App\Jobs\DownloadProductImageJob;
use Illuminate\Support\Facades\Queue;

test('/up is healthy under normal conditions', function () {
    $this->get('/up')->assertSuccessful();
});

test('/up reports down when queue depth exceeds the configured threshold', function () {
    $originalDefault = config('queue.default');
    $originalThreshold = config('health.queue_depth_threshold');

    config(['queue.default' => 'redis', 'health.queue_depth_threshold' => 0]);
    Queue::connection('redis')->push(new DownloadProductImageJob(1, 'https://example.test/a.jpg'));

    try {
        $this->get('/up')->assertServerError();
    } finally {
        Queue::connection('redis')->pop();
        config(['queue.default' => $originalDefault, 'health.queue_depth_threshold' => $originalThreshold]);
    }
});
