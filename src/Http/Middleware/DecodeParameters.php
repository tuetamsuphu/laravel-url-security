<?php

namespace Tuetamsuphu\UrlSecurity\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidSignatureException;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidUrlException;
use Tuetamsuphu\UrlSecurity\Support\ParameterEncoder;

class DecodeParameters
{
    protected ParameterEncoder $encoder;

    public function __construct(ParameterEncoder $encoder)
    {
        $this->encoder = $encoder;
    }

    public function handle($request, Closure $next)
    {
        $route = $request->route();

        if ($route) {
            $encoder = new \Tuetamsuphu\UrlSecurity\Support\ParameterEncoder();
            $decoded = $encoder->decode($route, $route->parameters());

            foreach ($decoded as $key => $value) {
                $route->setParameter($key, $value);
            }
        }

        return $next($request);
    }
}