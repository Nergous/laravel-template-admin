<?php

namespace App\View\Composers;

use App\Services\System\AccentColor;
use App\Services\System\Settings;
use App\Services\System\SidebarCounts;
use App\Support\Navigation;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Data of the admin layouts: app name, favicon, accent color, sidebar sections
 * and the idle session lifetime.
 */
class AdminLayoutComposer
{
    public function __construct(
        private readonly Settings $settings,
        private readonly AccentColor $accentColor,
        private readonly SidebarCounts $sidebarCounts,
        private readonly Navigation $navigation,
        private readonly Request $request,
        private readonly UrlGenerator $url,
        #[Config('app.name')] private readonly string $defaultAppName,
        #[Auth('web')] private readonly Guard $guard,
    ) {}

    public function compose(View $view): void
    {
        // The layout also renders the error pages, so a dead database must not
        // break it.
        try {
            $appName = $this->settings->value('general', 'app_name') ?: $this->defaultAppName;
            $favicon = $this->settings->value('general', 'favicon') ?: '/favicon.svg';
            $accent = $this->accentColor->current()->value;
        } catch (Throwable) {
            $appName = $this->defaultAppName;
            $favicon = '/favicon.svg';
            $accent = AccentColor::DEFAULT->value;
        }

        $view->with([
            'appName' => $appName,
            'favicon' => $favicon,
            'accent' => $accent,
        ]);

        // The login and error pages need only the above.
        if ($view->name() !== 'admin.layouts.app') {
            return;
        }

        $user = $this->guard->user();

        $sections = $user ? $this->navigation->for($user, $this->sidebarCounts->for($user)) : [];

        $view->with([
            'navSections' => $sections,
            'searchCommands' => $user ? $this->navigation->commands($user, $sections) : [],
            'roleNames' => $user?->getRoleNames()->implode(', '),
            // Minutes of an idle session; null with a "remember me" cookie: an
            // expired session then signs back in silently.
            'sessionLifetime' => $this->request->hasCookie($this->guard->getRecallerName())
                ? null
                : (int) config('session.lifetime'),
        ]);
    }
}
