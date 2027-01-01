<?php

namespace App\Services;

use App\Models\GoogleOAuthConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleOAuthTokenService
{
    public const REPORTING_SCOPES = [
        'https://www.googleapis.com/auth/webmasters.readonly',
        'https://www.googleapis.com/auth/analytics.readonly',
    ];
    public const YOUTUBE_SCOPE = 'https://www.googleapis.com/auth/youtube.readonly';

    public static function allowedScopes(): array
    {
        return [...self::REPORTING_SCOPES, self::YOUTUBE_SCOPE];
    }

    public function connection(): ?GoogleOAuthConnection
    {
        return GoogleOAuthConnection::query()->where('provider', 'google')->first();
    }

    /** Return a current access token, refreshing it server-side when needed. */
    public function accessToken(?string $requiredScope = null): ?string
    {
        if (! config('seo.oauth_connection')) {
            return null;
        }
        $connection = $this->connection();
        if (! $connection) {
            return null;
        }
        if ($requiredScope !== null && ! in_array($requiredScope, $connection->scopes ?? [], true)) {
            return null;
        }
        if (is_string($connection->access_token) && $connection->access_token !== ''
            && $connection->expires_at?->isAfter(now()->addSeconds(90))) {
            return $connection->access_token;
        }
        if (! is_string($connection->refresh_token) || $connection->refresh_token === '') {
            return null;
        }

        try {
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'refresh_token' => $connection->refresh_token,
                    'grant_type' => 'refresh_token',
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Google OAuth token refresh failed.', ['exception' => $exception::class]);

            return null;
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload)
            || ! is_string($payload['access_token'] ?? null)
            || ($payload['token_type'] ?? null) !== 'Bearer'
            || ! is_numeric($payload['expires_in'] ?? null)) {
            Log::warning('Google OAuth token refresh returned an invalid response.', ['status' => $response->status()]);

            return null;
        }

        $connection->access_token = $payload['access_token'];
        $connection->expires_at = now()->addSeconds((int) $payload['expires_in']);
        if (is_string($payload['refresh_token'] ?? null) && $payload['refresh_token'] !== '') {
            $connection->refresh_token = $payload['refresh_token'];
        }
        $connection->save();

        return $connection->access_token;
    }

    /** Persist a validated authorization-code response, preserving an existing refresh token if Google omits it. */
    public function storeGrant(array $payload, int $connectedBy, array $requestedScopes = self::REPORTING_SCOPES): GoogleOAuthConnection
    {
        $scopes = preg_split('/\s+/', trim((string) ($payload['scope'] ?? ''))) ?: [];
        foreach (self::REPORTING_SCOPES as $scope) {
            if (! in_array($scope, $scopes, true)) {
                throw new RuntimeException('Google did not grant every required read-only scope.');
            }
        }
        if (array_diff($requestedScopes, self::allowedScopes()) || array_diff($scopes, self::allowedScopes())) {
            throw new RuntimeException('Google returned an unrequested or unsupported scope.');
        }
        if (! is_string($payload['access_token'] ?? null) || $payload['access_token'] === ''
            || ($payload['token_type'] ?? null) !== 'Bearer' || ! is_numeric($payload['expires_in'] ?? null)) {
            throw new RuntimeException('Google returned an invalid access token response.');
        }

        $connection = GoogleOAuthConnection::query()->firstOrNew(['provider' => 'google']);
        $newRefreshToken = $payload['refresh_token'] ?? null;
        if ((! is_string($newRefreshToken) || $newRefreshToken === '')
            && (! is_string($connection->refresh_token) || $connection->refresh_token === '')) {
            throw new RuntimeException('Google did not return the refresh token required for a durable connection.');
        }
        $connection->access_token = $payload['access_token'];
        $connection->expires_at = now()->addSeconds((int) $payload['expires_in']);
        $connection->scopes = array_values(array_intersect(self::allowedScopes(), $scopes));
        $connection->connected_by = $connectedBy;
        if (is_string($newRefreshToken) && $newRefreshToken !== '') {
            $connection->refresh_token = $newRefreshToken;
        }
        $connection->save();

        return $connection;
    }

    /** Revoke Google's grant if possible, and always erase the local credentials. */
    public function revoke(): bool
    {
        $connection = $this->connection();
        if (! $connection) {
            return true;
        }

        $token = $connection->refresh_token ?: $connection->access_token;
        $revoked = false;
        if (is_string($token) && $token !== '') {
            try {
                $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(10)
                    ->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
                $revoked = $response->successful();
            } catch (\Throwable $exception) {
                Log::warning('Google OAuth grant revocation request failed.', ['exception' => $exception::class]);
            }
        }

        $connection->delete();

        return $revoked;
    }
}
