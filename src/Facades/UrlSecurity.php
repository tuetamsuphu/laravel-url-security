<?php

namespace Tuetamsuphu\UrlSecurity\Facades;

use Illuminate\Support\Facades\Facade;

class UrlSecurity extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'url-security';
    }
}