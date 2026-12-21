<?php
/**
 * Request & Persistent Schema / Catalog Micro-Cache Helper
 * Eliminates repeated CREATE TABLE / ALTER TABLE DDL checks and duplicate read queries per page load.
 */

if (!function_exists('ezymart_cache_dir')) {
    function ezymart_cache_dir(): string
    {
        $dir = dirname(__DIR__) . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}

if (!function_exists('ezymart_schema_once')) {
    /**
     * Run a schema migration / DDL check only once across requests for a given version key.
     */
    function ezymart_schema_once(string $schemaKey, callable $callback): void
    {
        static $inMemoryDone = [];
        static $stamps = null;

        if (!empty($inMemoryDone[$schemaKey])) {
            return;
        }

        $stampFile = ezymart_cache_dir() . '/schema_stamps.json';
        if ($stamps === null) {
            $stamps = [];
            if (is_file($stampFile)) {
                $raw = @file_get_contents($stampFile);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($decoded)) {
                    $stamps = $decoded;
                }
            }
        }

        if (!empty($stamps[$schemaKey])) {
            $inMemoryDone[$schemaKey] = true;
            return;
        }

        $callback();

        $inMemoryDone[$schemaKey] = true;
        $stamps[$schemaKey] = time();
        @file_put_contents($stampFile, json_encode($stamps), LOCK_EX);
    }
}

if (!function_exists('ezymart_cache_get')) {
    /**
     * Read from in-request static memory first, then short-TTL disk cache.
     * Returns null on cache miss.
     */
    function ezymart_cache_get(string $key, int $ttlSeconds = 60)
    {
        if (!isset($GLOBALS['_ezymart_req_cache'])) {
            $GLOBALS['_ezymart_req_cache'] = [];
        }
        if (array_key_exists($key, $GLOBALS['_ezymart_req_cache'])) {
            return $GLOBALS['_ezymart_req_cache'][$key];
        }

        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $file = ezymart_cache_dir() . '/data_' . $safeKey . '.ser';
        if (!is_file($file)) {
            return null;
        }
        $mtime = @filemtime($file);
        if ($mtime === false || ($ttlSeconds > 0 && (time() - $mtime) > $ttlSeconds)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $val = @unserialize($raw);
        if ($val === false && $raw !== serialize(false)) {
            return null;
        }
        $GLOBALS['_ezymart_req_cache'][$key] = $val;
        return $val;
    }
}

if (!function_exists('ezymart_cache_set')) {
    function ezymart_cache_set(string $key, $value): void
    {
        if (!isset($GLOBALS['_ezymart_req_cache'])) {
            $GLOBALS['_ezymart_req_cache'] = [];
        }
        $GLOBALS['_ezymart_req_cache'][$key] = $value;

        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $file = ezymart_cache_dir() . '/data_' . $safeKey . '.ser';
        @file_put_contents($file, serialize($value), LOCK_EX);
    }
}

if (!function_exists('ezymart_cache_delete')) {
    function ezymart_cache_delete(string ...$keys): void
    {
        foreach ($keys as $key) {
            if (isset($GLOBALS['_ezymart_req_cache'])) {
                unset($GLOBALS['_ezymart_req_cache'][$key]);
            }
            $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
            $file = ezymart_cache_dir() . '/data_' . $safeKey . '.ser';
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
