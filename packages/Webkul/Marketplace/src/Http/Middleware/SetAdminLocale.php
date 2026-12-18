<?php

namespace Webkul\Marketplace\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Language of the admin panel. Bagisto's admin has no language switch and
 * always uses APP_LOCALE; with Arabic as the platform's main language the
 * admin follows the channel's default locale (Arabic), and each admin can
 * switch with `?admin_locale=en|ar`, remembered in the session.
 *
 * Appended to the `web` group; a no-op outside admin routes.
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next)
    {
        $routeName = $request->route()?->getName() ?? '';

        if (! str_starts_with($routeName, 'admin.') && ! str_starts_with($routeName, 'marketplace.admin.')) {
            return $next($request);
        }

        $available = DB::table('locales')->pluck('code')->all();

        $locale = $request->query('admin_locale');

        if (! in_array($locale, $available, true)) {
            $locale = $request->session()->get('admin_locale');
        }

        if (! in_array($locale, $available, true)) {
            $locale = core()->getDefaultChannel()?->default_locale?->code;
        }

        if (! in_array($locale, $available, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);

        $request->session()->put('admin_locale', $locale);

        return $next($request);
    }
}
