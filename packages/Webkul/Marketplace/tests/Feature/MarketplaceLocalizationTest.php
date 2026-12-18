<?php

use Illuminate\Http\Request;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Webkul\Core\Core;
use Webkul\Core\Models\Currency;
use Webkul\Marketplace\Http\Middleware\SetAdminLocale;
use Webkul\Marketplace\Services\LocalizationSetupService;
use Webkul\Marketplace\Support\LocalizedCore;
use Webkul\Sales\Models\Order;

uses(TestCase::class);

/**
 * Arabic is the platform's main language: translations, money format,
 * locale setup, per-language settings and the admin language.
 */
function l10nCurrency(): Currency
{
    $currency = Currency::query()->firstOrCreate(['code' => 'EGP'], ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'decimal' => 2]);

    $currency->forceFill(['symbol' => 'E£', 'decimal' => 2, 'currency_position' => null]);

    return $currency;
}

function l10nKeys(string $file): array
{
    return array_keys(Arr::dot(require $file));
}

it('has an Arabic translation for every Marketplace string', function () {
    $dir = dirname(__DIR__, 2).'/src/Resources/lang';

    $missing = array_diff(l10nKeys("{$dir}/en/app.php"), l10nKeys("{$dir}/ar/app.php"));

    expect($missing)->toBe([]);
});

it('translates core strings that Bagisto ships in English through the lang/vendor overrides', function () {
    app()->setLocale('ar');

    expect(trans('admin::app.settings.locales.index.datagrid.rtl'))->toBe('من اليمين لليسار')
        ->and(trans('admin::app.settings.locales.index.datagrid.name'))->not->toBe('Name')
        ->and(trans('shop::app.layouts.rma'))->toBe('المرتجعات')
        ->and(trans('b2b::app.admin.layouts.b2b'))->toBe('حلول الشركات (B2B)');
});

it('formats Arabic prices with Western digits and the Arabic pound sign, English prices as before', function () {
    expect(app(Core::class))->toBeInstanceOf(LocalizedCore::class);

    $currency = l10nCurrency();

    app()->setLocale('ar');
    $arabic = core()->formatCurrency(1980.5, $currency);

    app()->setLocale('en');
    $english = core()->formatCurrency(1980.5, $currency);

    config(['marketplace.localization.number_locales.ar' => 'ar_EG']);
    app()->setLocale('ar');
    $arabicDigits = core()->formatCurrency(1980.5, $currency);

    expect($arabic)->toContain('1,980.50')->toContain('ج.م')->not->toContain('E£')
        ->and($english)->toBe('E£1,980.50')
        ->and($arabicDigits)->toContain('١٬٩٨٠٫٥٠');
});

it('sets up Arabic as an RTL locale on every channel, copies and translates content, and is safe to re-run', function () {
    DB::table('locales')->where('code', 'ar')->update(['direction' => 'ltr']);

    $categoryId = DB::table('categories')->value('id');

    DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'ar')->delete();
    DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'en')->update(['name' => 'Root']);

    $egypt = DB::table('countries')->where('code', 'EG')->value('id');
    DB::table('country_translations')->where('country_id', $egypt)->where('locale', 'ar')->delete();

    $service = app(LocalizationSetupService::class);

    $first = $service->setup('ar');

    $ar = DB::table('locales')->where('code', 'ar')->first();

    expect($ar->direction)->toBe('rtl')
        ->and(DB::table('channels')->pluck('default_locale_id')->unique()->all())->toBe([$ar->id])
        ->and(DB::table('channels')->count())->toBe(DB::table('channel_locales')->where('locale_id', $ar->id)->count())
        ->and(DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'ar')->value('name'))->toBe('الرئيسية')
        ->and(DB::table('country_translations')->where('country_id', $egypt)->where('locale', 'ar')->value('name'))->toBe('مصر')
        ->and($first['rows_copied']['category_translations'])->toBeGreaterThanOrEqual(1);

    // An admin's own translation is never overwritten; a re-run adds nothing new.
    DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'ar')->update(['name' => 'كل المنتجات']);

    $second = $service->setup('ar');

    expect(DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'ar')->value('name'))->toBe('كل المنتجات')
        ->and($second['locales_created'])->toBe([])
        ->and($second['channels_attached'])->toBe(0)
        ->and($second['countries'])->toBe(0)
        ->and(DB::table('category_translations')->where('category_id', $categoryId)->where('locale', 'ar')->count())->toBe(1);
});

it('keeps the storefront header offer per language', function () {
    $service = app(LocalizationSetupService::class);
    $service->setup();

    $channel = DB::table('channels')->value('code');

    expect(system_config()->getConfigField('general.content.header_offer.title')['locale_based'] ?? false)->toBeTrue()
        ->and(core()->getConfigData('general.content.header_offer.title', $channel, 'ar'))->toBe('احصل على خصم يصل إلى 40% على طلبك الأول')
        ->and(core()->getConfigData('general.content.header_offer.title', $channel, 'en'))->not->toContain('احصل');
});

it('opens the admin in the channel default language and switches with admin_locale', function () {
    app(LocalizationSetupService::class)->setup('ar');

    $run = function (array $query, $session) {
        $request = Request::create('/admin/dashboard', 'GET', $query);
        $request->setLaravelSession($session);
        $request->setRouteResolver(fn () => (new LaravelRoute('GET', 'admin/dashboard', []))->name('admin.dashboard.index'));

        app(SetAdminLocale::class)->handle($request, fn () => response('ok'));

        return app()->getLocale();
    };

    $session = app('session')->driver();
    $session->forget('admin_locale');

    expect($run([], $session))->toBe('ar')
        ->and($run(['admin_locale' => 'en'], $session))->toBe('en')
        ->and($run([], $session))->toBe('en')
        ->and($run(['admin_locale' => 'xx'], $session))->toBe('en');
});

it('translates order status labels', function () {
    $order = new Order(['status' => Order::STATUS_PENDING]);

    app()->setLocale('ar');
    $arabic = $order->status_label;

    app()->setLocale('en');

    expect($arabic)->toBe('قيد الانتظار')
        ->and($order->status_label)->toBe('Pending');
});
