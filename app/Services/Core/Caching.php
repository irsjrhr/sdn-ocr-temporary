<?php

namespace App\Services\Core;

use Illuminate\Support\Facades\Cache;

class Caching
{
    /**
     * Store data in cache.
     */
    public function set(string $key, $value, $ttl = null)
    {
        return Cache::put($key, $value, $ttl);
    }

    /**
     * Retrieve data from cache.
     */
    public function get(string $key, $default = null)
    {
        return Cache::get($key, $default);
    }
}
