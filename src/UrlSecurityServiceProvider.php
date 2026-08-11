<?php

namespace Tuetamsuphu\UrlSecurity;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\ServiceProvider;
use Tuetamsuphu\UrlSecurity\Http\Middleware\DecodeParameters;
use Tuetamsuphu\UrlSecurity\Http\Middleware\DecryptUrl;
use Tuetamsuphu\UrlSecurity\Routing\SecureUrlGenerator;

class UrlSecurityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/url-security.php',
            'url-security'
        );

        $this->app->singleton('url-security', function () {
            return new UrlSecurity();
        });

        $this->app->extend('url', function (UrlGenerator $url, $app) {
            return new SecureUrlGenerator(
                $app['router']->getRoutes(),
                $app->rebinding('request', function ($app, $request) {
                    $app['url']->setRequest($request);
                }),
                $app['config']['app.asset_url']
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/url-security.php' => config_path('url-security.php'),
        ], 'url-security-config');

        if (! config('url-security.enabled', true)) {
            return;
        }

        $this->registerMiddleware();
    }

    protected function registerMiddleware(): void
    {
        /** @var Kernel $kernel */
        $kernel = $this->app->make(Kernel::class);

        $groups = config('url-security.middleware_groups', ['web', 'api']);

        foreach ($groups as $group) {
            // Chèn vào ĐẦU group để đảm bảo chạy TRƯỚC SubstituteBindings,
            // tránh model binding nhận id còn đang bị mã hoá.
            if (! $this->middlewareInGroup($kernel, $group, DecodeParameters::class)) {
                $kernel->prependMiddlewareToGroup($group, DecodeParameters::class);
            }

            if (! $this->middlewareInGroup($kernel, $group, DecryptUrl::class)) {
                $kernel->prependMiddlewareToGroup($group, DecryptUrl::class);
            }
        }
    }

    protected function middlewareInGroup(Kernel $kernel, string $group, string $middleware): bool
    {
        // Laravel Kernel không expose getter công khai để đọc middlewareGroups,
        // nên dùng property ẩn qua reflection để tránh đăng ký trùng
        // (VD khi boot() bị gọi lại trong test, hoặc nhiều lần trong 1 request lifecycle).
        $groups = (fn () => $this->middlewareGroups)->call($kernel);

        return in_array($middleware, $groups[$group] ?? [], true);
    }
}