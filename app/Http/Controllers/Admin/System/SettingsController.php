<?php

namespace App\Http\Controllers\Admin\System;

use App\Enums\AccentPreset;
use App\Enums\SettingsPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\UpdateSettingsRequest;
use App\Services\System\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Application settings: reading and saving the SettingsPage::Settings fields.
 */
class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * The settings form (grouped). Favicon and OG images are picked from the
     * media library.
     */
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => $this->settings->values(SettingsPage::Settings),
            'accents' => AccentPreset::options(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->settings->save($request->validated('settings'), $request->page(), $request->user());

        return back()->with('success', 'Настройки сохранены');
    }
}
