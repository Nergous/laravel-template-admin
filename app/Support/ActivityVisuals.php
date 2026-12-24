<?php

namespace App\Support;

/** Icon (Feather) and badge tone of an activity log action. */
final class ActivityVisuals
{
    private const VISUALS = [
        'created' => ['success', 'plus'],
        'updated' => ['info', 'edit-2'],
        'deleted' => ['danger', 'trash-2'],
        'force_deleted' => ['danger', 'trash-2'],
        'restored' => ['success', 'rotate-ccw'],
        'duplicated' => ['primary', 'copy'],
        'login' => ['info', 'log-in'],
        'login_failed' => ['danger', 'alert-triangle'],
        'cleared' => ['danger', 'delete'],
        'backup_created' => ['primary', 'database'],
        'backup_downloaded' => ['info', 'download'],
        'backup_deleted' => ['danger', 'trash-2'],
        'backup_restored' => ['primary', 'database'],
        'logout' => ['info', 'log-out'],
        'session_ended' => ['info', 'lock'],
        'sessions_ended' => ['info', 'lock'],
        'settings_updated' => ['info', 'settings'],
        'users_exported' => ['info', 'download'],
        'upload_failed' => ['danger', 'alert-triangle'],
        'upload_duplicate' => ['info', 'copy'],
        'media_cropped' => ['info', 'crop'],
        'media_links_updated' => ['info', 'link'],
        'folder_created' => ['success', 'folder-plus'],
        'folder_renamed' => ['info', 'folder'],
        'folder_cleared' => ['danger', 'folder-minus'],
        'backup_failed' => ['danger', 'alert-triangle'],
        'media_exported' => ['info', 'download'],
        // Entries of the removed queue section.
        'job_retried' => ['primary', 'zap'],
        'job_deleted' => ['danger', 'trash-2'],
    ];

    /** @return array{tone: string, icon: string} */
    public static function for(string $action): array
    {
        [$tone, $icon] = self::VISUALS[$action] ?? ['info', 'edit-2'];

        return ['tone' => $tone, 'icon' => $icon];
    }
}
