<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * FirebaseService
 *
 * Pushes real-time updates to Firebase Realtime Database via REST API.
 * No PHP SDK required — uses plain HTTP PATCH/PUT.
 */
class FirebaseService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.firebase.database_url', ''), '/');
    }

    /**
     * Push (PATCH) data to a Firebase node.
     * PATCH merges — existing keys not mentioned are preserved.
     */
    public function patch(string $path, array $data): bool
    {
        if (!$this->baseUrl) {
            Log::warning('Firebase: FIREBASE_DATABASE_URL not configured.');
            return false;
        }

        try {
            $url      = "{$this->baseUrl}/{$path}.json";
            $response = Http::patch($url, $data);

            if ($response->failed()) {
                Log::error("Firebase PATCH failed [{$path}]: " . $response->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error("Firebase exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Push (PUT) data — overwrites the entire node.
     */
    public function put(string $path, array $data): bool
    {
        if (!$this->baseUrl) return false;

        try {
            $url      = "{$this->baseUrl}/{$path}.json";
            $response = Http::put($url, $data);
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("Firebase PUT exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Push a request status update to Firebase.
     * Frontend listens on /requests/{id}
     */
    public function pushRequestUpdate(int $requestId, array $data): bool
    {
        return $this->patch("requests/{$requestId}", $data);
    }
}
