<?php

namespace app\middleware;

use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

final class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $origin = trim((string)$request->header('origin', ''));
        $allowedOrigins = $this->allowedOrigins();

        if (strtoupper($request->method()) === 'OPTIONS') {
            $response = response('', 204);
        } else {
            $response = $handler($request);
        }

        if ($origin === '' || !in_array($origin, $allowedOrigins, true)) {
            return $response;
        }

        return $response->withHeaders([
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Authorization, Content-Type, X-Requested-With, X-Request-Id, Accept, Origin',
            'Access-Control-Expose-Headers' => 'X-Request-Id',
            'Access-Control-Allow-Credentials' => 'true',
            'Access-Control-Max-Age' => '86400',
            'Vary' => 'Origin',
        ]);
    }

    /** @return list<string> */
    private function allowedOrigins(): array
    {
        $configured = trim((string)env('CORS_ALLOWED_ORIGINS', ''));
        $defaults = [
            'https://admin.niusir.com',
            'https://www.niusir.com',
            'https://niusir.com',
            'http://localhost:3000',
            'http://localhost:5173',
            'http://127.0.0.1:3000',
            'http://127.0.0.1:5173',
        ];

        if ($configured === '') {
            return $defaults;
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (string $origin): string => rtrim(trim($origin), '/'),
            explode(',', $configured)
        ))));
    }
}

