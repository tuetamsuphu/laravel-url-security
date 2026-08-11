<?php

namespace Tuetamsuphu\UrlSecurity\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidSignatureException;
use Tuetamsuphu\UrlSecurity\Services\UrlEncryptor;

class ParameterEncoder
{
    protected UrlEncryptor $encryptor;
    protected string $separator;
    protected array $ignoreList;
    protected array $exceptRoutes;

    public function __construct()
    {
        $this->encryptor = new UrlEncryptor();
        $this->separator = config('url-security.separator', '~');
        $this->ignoreList = config('url-security.ignore', []);
        $this->exceptRoutes = config('url-security.except_routes', []);
    }

    public function encode($route, array $parameters): array
    {
        if (! config('url-security.enabled', true) || $this->routeIsExcepted($route)) {
            return $parameters;
        }

        // QUAN TRỌNG: chuẩn hoá key số (positional) về đúng tên tham số route thật,
        // để chữ ký được ký cùng key mà lúc decode sẽ dùng để verify.
        $parameters = $this->normalizeKeys($route, $parameters);

        /*foreach ($parameters as $key => $value) {
            if (! $this->shouldEncode($key, $value)) {
                continue;
            }

            $encoded = $this->encryptor->encode((int) $value);
            $signature = Signature::sign((string) $key, $encoded);

            $parameters[$key] = $encoded . $this->separator . $signature;
        }*/
        foreach ($parameters as $key => $value) {
            if (! $this->shouldEncode($key, $value)) {
                continue;
            }

            try {
                $encoded = $this->encryptor->encode((int) $value);
                $signature = Signature::sign((string) $key, $encoded);
                $parameters[$key] = $encoded . $this->separator . $signature;
            } catch (\Throwable $e) {
                // Không encode được (vượt giới hạn Sqids...) -> giữ nguyên giá trị gốc,
                // không để cả request bị vỡ vì 1 tham số lỗi.
                \Illuminate\Support\Facades\Log::warning('URL Security: không thể mã hoá tham số', [
                    'key' => $key,
                    'value' => $value,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        return $parameters;
    }

    public function decode($route, array $parameters): array
    {
        if (! config('url-security.enabled', true) || $this->routeIsExcepted($route)) {
            return $parameters;
        }

        foreach ($parameters as $key => $value) {
            if (in_array($key, $this->ignoreList, true)) {
                continue;
            }

            if (! is_string($value) || ! str_contains($value, $this->separator)) {
                continue;
            }

            [$encoded, $signature] = explode($this->separator, $value, 2);

            if (! Signature::verify((string) $key, $encoded, $signature)) {
                throw new InvalidSignatureException("Chữ ký không hợp lệ cho tham số [{$key}]");
            }

            $parameters[$key] = $this->encryptor->decode($encoded);
        }

        return $parameters;
    }

    /**
     * Nếu $parameters có key số (do gọi route('name', $scalarValue) hoặc route('name', [$id])
     * thay vì route('name', ['ten_param' => $id])), đổi key số đó thành đúng tên tham số
     * thật khai báo trong route (theo đúng thứ tự xuất hiện trên URI).
     */
    protected function normalizeKeys($route, array $parameters): array
    {
        if (! $route instanceof Route) {
            return $parameters;
        }

        $names = $route->parameterNames(); // tên tham số theo đúng thứ tự trong URI, vd ['p1_organization']
        $normalized = [];
        $index = 0;

        foreach ($parameters as $key => $value) {
            if (is_int($key)) {
                $normalized[$names[$index] ?? $key] = $value;
                $index++;
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    protected function routeIsExcepted($route): bool
    {
        $name = $route instanceof Route ? $route->getName() : (string) $route;

        if (! $name) {
            return false;
        }

        foreach ($this->exceptRoutes as $pattern) {
            if (Str::is($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    protected function shouldEncode1($key, $value): bool
    {
        if (in_array($key, $this->ignoreList, true)) {
            return false;
        }

        return is_numeric($value);
    }

    protected function shouldEncode($key, $value): bool
    {
        if (in_array($key, $this->ignoreList, true)) {
            return false;
        }

        if (! is_numeric($value)) {
            return false;
        }

        // Sqids chỉ chấp nhận số nguyên không âm — bỏ qua số âm,
        // coi như giá trị đặc biệt (ví dụ id=-1 nghĩa là "tất cả"), giữ nguyên không mã hoá.
        if ((int) $value < 0) {
            return false;
        }

        return true;
    }
}