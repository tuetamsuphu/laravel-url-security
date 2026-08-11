<?php

namespace Tuetamsuphu\UrlSecurity\Routing;

use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Log;
use Tuetamsuphu\UrlSecurity\Support\ParameterEncoder;

class SecureUrlGenerator extends UrlGenerator
{
    public function toRoute($route, $parameters, $absolute)
    {
        //Log::info('SecureUrlGenerator đang chạy -tuetamsuphUUUUUUUUUUUU');
        $encoder = new ParameterEncoder();
        $parameters = $encoder->encode($route, (array) $parameters);
        return parent::toRoute($route, $parameters, $absolute);
        
    }
}


