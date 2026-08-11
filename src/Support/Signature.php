<?php

namespace Tuetamsuphu\UrlSecurity\Support;

class Signature
{
    public static function sign(string $key, string $encodedValue): string
    {
        $secret = config('url-security.key');
        $length = (int) config('url-security.signature_length', 10);

        $hash = hash_hmac('sha256', $key . ':' . $encodedValue, $secret);

        return substr($hash, 0, $length);
    }

    public static function verify(string $key, string $encodedValue, string $signature): bool
    {
        return hash_equals(static::sign($key, $encodedValue), $signature);
    }
}