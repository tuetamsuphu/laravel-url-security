<?php

namespace Tuetamsuphu\UrlSecurity\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidSignatureException;
use Tuetamsuphu\UrlSecurity\Exceptions\InvalidUrlException;
use Tuetamsuphu\UrlSecurity\Support\ParameterEncoder;

class DecryptUrl
{
    protected ParameterEncoder $encoder;

    // Các tham số mang giá trị URL/text tự do, không bao giờ đưa vào bước giải mã.
    protected array $skipKeys = [
        'return_url',
        'redirect_to',
        'callback_url',
        'next',
    ];

    public function __construct(ParameterEncoder $encoder)
    {
        $this->encoder = $encoder;
    }

    public function handle($request, Closure $next)
    {
        if (! config('url-security.enabled', true)) {
            return $next($request);
        }

        try {
            $all = $request->query();

            // Tách riêng các key "an toàn tuyệt đối" ra trước, không đưa vào bước decode chung.
            $skipped = array_intersect_key($all, array_flip($this->skipKeys));
            $toDecode = array_diff_key($all, $skipped);

            $decoded = $this->encoder->decode($request->route(), $toDecode);

            $query = array_merge($decoded, $skipped);

            $request->query->replace($query);

            if ($request->isMethod('GET')) {
                $request->request = $request->query;
            } else {
                $request->request->replace(
                    array_merge($request->request->all(), $query)
                );
            }
        } catch (InvalidSignatureException|InvalidUrlException $e) {
            Log::warning('URL Security: query string không hợp lệ', [
                'url' => $request->fullUrl(),
                'error' => $e->getMessage(),
            ]);

            abort(404);
        }

        return $next($request);
    }
}