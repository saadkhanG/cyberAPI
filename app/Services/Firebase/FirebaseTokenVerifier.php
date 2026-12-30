<?php

namespace App\Services\Firebase;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use stdClass;
use Throwable;

/**
 * Verifies Firebase Authentication ID tokens.
 *
 * @see https://firebase.google.com/docs/auth/admin/verify-id-tokens
 */
class FirebaseTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private const CACHE_KEY = 'firebase.public_certs';

    private const CLOCK_SKEW_SECONDS = 60;

    /**
     * @throws InvalidFirebaseToken the token is not acceptable
     * @throws RuntimeException the server is misconfigured or Google cannot be reached
     */
    public function verify(string $idToken): stdClass
    {
        $projectId = config('services.firebase.project_id');

        if (blank($projectId)) {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not set.');
        }

        $keys = array_map(fn (string $cert) => new Key($cert, 'RS256'), $this->publicCerts());

        JWT::$leeway = self::CLOCK_SKEW_SECONDS;

        try {
            // Checks the signature, the key id, and the exp / iat / nbf times.
            $claims = JWT::decode($idToken, $keys);
        } catch (Throwable $e) {
            throw new InvalidFirebaseToken($e->getMessage(), previous: $e);
        }

        $valid = isset($claims->exp)
            && ($claims->aud ?? null) === $projectId
            && ($claims->iss ?? null) === "https://securetoken.google.com/{$projectId}"
            && is_string($claims->sub ?? null) && $claims->sub !== '' && strlen($claims->sub) <= 128
            && ($claims->auth_time ?? PHP_INT_MAX) <= time() + self::CLOCK_SKEW_SECONDS;

        if (! $valid) {
            throw new InvalidFirebaseToken('Token claims do not match this Firebase project.');
        }

        return $claims;
    }

    /** @return array<string, string> certificates keyed by key id */
    private function publicCerts(): array
    {
        if ($cached = Cache::get(self::CACHE_KEY)) {
            return $cached;
        }

        $response = Http::timeout(10)->retry(2, 200)->get(self::CERTS_URL)->throw();
        $certs = $response->json();

        if (! is_array($certs) || $certs === []) {
            throw new RuntimeException('Google returned no Firebase certificates.');
        }

        preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $matches);
        Cache::put(self::CACHE_KEY, $certs, (int) ($matches[1] ?? 3600));

        return $certs;
    }
}
