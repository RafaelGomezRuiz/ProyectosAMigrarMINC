<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SgrhApiService
{
    protected $base;
    protected $email;
    protected $password;
    protected $cacheKey;

    public function __construct()
    {
        $this->base = config('services.sgrh.base_url');
        $this->email = config('services.sgrh.email');
        $this->password = config('services.sgrh.password');
        $this->cacheKey = config('services.sgrh.cache_key', 'sgrh_token');
    }

    protected function getCachedToken()
    {
        return Cache::get($this->cacheKey);
    }

    protected function storeToken($token, $expiresAt = null)
    {
        if ($expiresAt && $expiresAt instanceof \DateTime) {
            $ttl = $expiresAt->getTimestamp() - time() - 30; // buffer
            $ttl = max(30, $ttl);
            Cache::put($this->cacheKey, $token, $ttl);
        } else {
            // fallback: store for 50 minutes
            Cache::put($this->cacheKey, $token, 60 * 50);
        }
    }

    protected function login()
    {
        $url = rtrim($this->base, '/') . '/admin/login';
        $resp = Http::post($url, [
            'email' => $this->email,
            'password' => $this->password,
        ]);

        if (!$resp->ok()) {
            Log::error('SGRH login failed', ['status' => $resp->status(), 'body' => $resp->body()]);
            throw new \Exception('SGRH login failed: ' . $resp->status());
        }

        $data = $resp->json();
        if (empty($data['token'])) {
            throw new \Exception('SGRH login did not return token');
        }

        // Try to extract expiry from token (JWT) if possible
        $expiry = null;
        try {
            $parts = explode('.', $data['token']);
            if (isset($parts[1])) {
                $b64 = str_replace(['-', '_'], ['+', '/'], $parts[1]);
                $b64 = $b64 . str_repeat('=', (4 - strlen($b64) % 4) % 4);
                $payload = json_decode(base64_decode($b64), true);
                if (isset($payload['exp'])) {
                    $expiry = (new \DateTime())->setTimestamp((int)$payload['exp']);
                }
            }
        } catch (\Throwable $e) {
            // ignore parsing errors
        }

        $this->storeToken($data['token'], $expiry);
        return $data['token'];
    }

    protected function getToken()
    {
        $token = $this->getCachedToken();
        if ($token) return $token;
        return $this->login();
    }

    protected function requestWithToken(callable $call)
    {
        $token = $this->getToken();
        $resp = $call($token);

        if ($resp->status() === 401) {
            // try refresh once
            Cache::forget($this->cacheKey);
            $token = $this->login();
            $resp = $call($token);
        }

        return $resp;
    }

    public function get($path, array $query = [])
    {
        $url = rtrim($this->base, '/') . $path;
        return $this->requestWithToken(function ($token) use ($url, $query) {
            return Http::withToken($token)->get($url, $query);
        });
    }

    public function post($path, array $data = [])
    {
        $url = rtrim($this->base, '/') . $path;
        return $this->requestWithToken(function ($token) use ($url, $data) {
            return Http::withToken($token)->post($url, $data);
        });
    }

    public function put($path, array $data = [])
    {
        $url = rtrim($this->base, '/') . $path;
        return $this->requestWithToken(function ($token) use ($url, $data) {
            return Http::withToken($token)->put($url, $data);
        });
    }

    public function delete($path)
    {
        $url = rtrim($this->base, '/') . $path;
        return $this->requestWithToken(function ($token) use ($url) {
            return Http::withToken($token)->delete($url);
        });
    }
}
