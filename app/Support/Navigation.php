<?php

namespace App\Support;

use App\Models\User;

/**
 * Sidebar sections of the admin panel. Content goes first (add project sections
 * there): it is the daily work of most users, access and system pages are rare.
 *
 * Item: route — the link; active — route names that highlight it; permission —
 * null for everyone; count — key of SidebarCounts for the badge.
 */
class Navigation
{
    private const SECTIONS = [
        'Обзор' => [
            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Главная', 'icon' => 'home', 'permission' => null],
        ],
        'Контент' => [
            ['route' => 'admin.media.index', 'active' => 'admin.media.*', 'label' => 'Медиатека', 'icon' => 'image', 'permission' => 'media.view', 'count' => 'media'],
        ],
        'Доступ' => [
            ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Пользователи', 'icon' => 'users', 'permission' => 'users.view', 'count' => 'users'],
            ['route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'label' => 'Роли', 'icon' => 'shield', 'permission' => 'roles.view', 'count' => 'roles'],
            ['route' => 'admin.permissions.index', 'active' => 'admin.permissions.*', 'label' => 'Разрешения', 'icon' => 'lock', 'permission' => 'permissions.view', 'count' => 'permissions'],
        ],
        'Система' => [
            ['route' => 'admin.activity-log.index', 'active' => 'admin.activity-log.*', 'label' => 'Журнал действий', 'icon' => 'activity', 'permission' => 'activity-log.view'],
            ['route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'label' => 'Настройки', 'icon' => 'settings', 'permission' => 'settings.view'],
            ['route' => 'admin.backups.index', 'active' => 'admin.backups.*', 'label' => 'Резервные копии', 'icon' => 'database', 'permission' => 'backups.view'],
        ],
    ];

    /** Quick actions of the command palette (Cmd+K). */
    private const ACTIONS = [
        ['route' => 'admin.users.create', 'label' => 'Создать пользователя', 'icon' => 'plus', 'permission' => 'users.create'],
        ['route' => 'admin.roles.create', 'label' => 'Создать роль', 'icon' => 'plus', 'permission' => 'roles.create'],
        ['route' => 'admin.media.index', 'label' => 'Загрузить файлы', 'icon' => 'upload', 'permission' => 'media.upload'],
        ['route' => 'admin.profile.show', 'label' => 'Мой профиль', 'icon' => 'user', 'permission' => null],
    ];

    /**
     * Command palette entries: the sections of the sidebar and the quick actions
     * the user may run.
     *
     * @param  array<string, list<array{route: string, label: string, icon: string}>>  $sections  Result of for()
     * @return list<array{label: string, type: string, icon: string, url: string}>
     */
    public function commands(User $user, array $sections): array
    {
        $command = fn (array $item, string $type) => [
            'label' => $item['label'],
            'type' => $type,
            'icon' => $item['icon'],
            'url' => route($item['route']),
        ];
        $actions = array_filter(
            self::ACTIONS,
            fn (array $item) => $item['permission'] === null || $user->can($item['permission']),
        );

        return [
            ...array_map(fn (array $item) => $command($item, 'Переход'), array_merge(...array_values($sections))),
            ...array_map(fn (array $item) => $command($item, 'Действие'), array_values($actions)),
        ];
    }

    /**
     * Sections the user can open, with badge numbers.
     *
     * @param  array<string, int|null>  $counts
     * @return array<string, list<array{route: string, active: string, label: string, icon: string, badge: int|null}>>
     */
    public function for(User $user, array $counts): array
    {
        $sections = [];

        foreach (self::SECTIONS as $label => $items) {
            foreach ($items as $item) {
                if ($item['permission'] !== null && ! $user->can($item['permission'])) {
                    continue;
                }

                $sections[$label][] = [
                    'route' => $item['route'],
                    'active' => $item['active'],
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'badge' => isset($item['count']) ? $counts[$item['count']] ?? null : null,
                ];
            }
        }

        return $sections;
    }
}
