<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustConfiguredProxies extends Middleware
{
    /**
     * Resolve trusted proxies from cached config (safe under `php artisan config:cache`).
     *
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        $configured = config('app.trusted_proxies');
        if (! is_string($configured) || trim($configured) === '') {
            return null;
        }

        $trimmed = trim($configured);

        return $trimmed === '*'
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $trimmed))));
    }
}
