<?php

namespace Tests\Feature;

use App\Services\System\QueueHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The queue part of the health check: GET /up (liveness) and /up?full=1 (monitoring). */
class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_overdue_unreserved_database_job_means_a_stalled_queue(): void
    {
        config(['queue.default' => 'database']);
        $this->queuedJob(availableAt: now()->subMinutes(5));
        $this->queuedJob(availableAt: now()->addHour()); // delayed: waiting, but not overdue
        $this->queuedJob(availableAt: now()->subHour(), reserved: true); // a worker holds it
        $this->assertFalse(app(QueueHealth::class)->isStalled());

        $this->queuedJob(availableAt: now()->subMinutes(QueueHealth::STALLED_AFTER_MINUTES + 5));
        $this->assertTrue(app(QueueHealth::class)->isStalled());

        // Only the database driver can tell.
        config(['queue.default' => 'sync']);
        $this->assertFalse(app(QueueHealth::class)->isStalled());
    }

    public function test_liveness_check_ignores_the_backlog_and_full_check_reports_it(): void
    {
        if (! is_writable(storage_path('app'))) {
            $this->markTestSkipped('/up also requires a writable storage/app');
        }

        config(['queue.default' => 'database']);
        $this->queuedJob(availableAt: now()->subMinutes(5));
        $this->get('/up?full=1')->assertOk();

        $this->queuedJob(availableAt: now()->subMinutes(20));
        // A long backlog must not mark the web container unhealthy: the worker
        // and scheduler containers wait for /up before they start.
        $this->get('/up')->assertOk();
        $this->get('/up?full=1')->assertStatus(500);
    }

    private function queuedJob(Carbon $availableAt, bool $reserved = false): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => $reserved ? 1 : 0,
            'reserved_at' => $reserved ? now()->getTimestamp() : null,
            'available_at' => $availableAt->getTimestamp(),
            'created_at' => $availableAt->getTimestamp(),
        ]);
    }
}
