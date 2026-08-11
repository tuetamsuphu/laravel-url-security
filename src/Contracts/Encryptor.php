<?php

namespace Tuetamsuphu\UrlSecurity\Contracts;

interface Encryptor
{
    public function encode(int $value): string;

    public function decode(string $value): int;
}