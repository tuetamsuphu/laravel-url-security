<?php

namespace Tuetamsuphu\UrlSecurity;

use Illuminate\Support\ServiceProvider;

class UrlSecurityServiceProvider extends ServiceProvider
{
    

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/url-security.php' =>
                config_path('url-security.php'),
        ], 'url-security-config');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/url-security.php',
            'url-security'
        );

        $this->app->singleton('url-security', function () {
            return new UrlSecurity();
        });
    }
}