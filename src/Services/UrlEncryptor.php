<?php

namespace Tuetamsuphu\UrlSecurity\Services;

use Sqids\Sqids;
use Tuetamsuphu\UrlSecurity\Contracts\Encryptor;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidUrlException;

class UrlEncryptor implements Encryptor
{
    protected Sqids $sqids;

    public function __construct()
    {
        $config = config('url-security.sqids', []);

        $this->sqids = new Sqids(
            alphabet: $config['alphabet'] ?: 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
            minLength: $config['min_length'] ?? 8,
        );
    }

    public function encode(int $value): string
    {
        return $this->sqids->encode([$value]);
    }

    public function decode(string $value): int
    {
        $decoded = $this->sqids->decode($value);

        if (empty($decoded)) {
            throw new InvalidUrlException("Không thể giải mã giá trị: {$value}");
        }

        return (int) $decoded[0];
    }
}