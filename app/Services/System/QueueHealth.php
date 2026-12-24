<?php

namespace App\Services\System;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\DatabaseManager;

/**
 * Is the queue being worked on? Used by the health check (/up?full=1): media
 * processing and backups wait in the queue, so a stopped worker must be noticed.
 * Only the database driver can tell.
 */
class QueueHealth
{
    /** A runnable job waiting longer than this means a stuck or stopped worker. */
    public const STALLED_AFTER_MINUTES = 15;

    public function __construct(
        private readonly Config $config,
        private readonly DatabaseManager $db,
    ) {}

    public function isStalled(): bool
    {
        $connection = $this->config->get('queue.connections.'.$this->config->get('queue.default'));

        if (($connection['driver'] ?? null) !== 'database') {
            return false;
        }

        return $this->db->connection($connection['connection'] ?? null)
            ->table((string) ($connection['table'] ?? 'jobs'))
            ->whereNull('reserved_at')
            ->where('available_at', '<', now()->subMinutes(self::STALLED_AFTER_MINUTES)->getTimestamp())
            ->exists();
    }
}
