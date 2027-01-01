<?php

namespace App\Http\Controllers;

use App\Services\GoogleOAuthTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class GoogleOAuthController
{
    public function redirect(Request $request): RedirectResponse
    {
        $this->authorizeAdministrator();
        $clientId = config('services.google.client_id');
        $redirectUri = config('services.google.redirect_uri');
        abort_unless(is_string($clientId) && $clientId !== '' && is_string($redirectUri) && $redirectUri !== '', 503, 'Google OAuth is not configured.');

        $state = Str::random(64);
        $verifier = Str::random(96);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $requestedScopes = GoogleOAuthTokenService::REPORTING_SCOPES;
        if ($request->query('include_youtube') === '1') {
            $requestedScopes[] = GoogleOAuthTokenService::YOUTUBE_SCOPE;
        }
        $request->session()->put('google_oauth_pending', [
            'state' => $state,
            'code_verifier' => $verifier,
            'requested_scopes' => $requestedScopes,
            'created_at' => time(),
        ]);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $requestedScopes),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'access_type' => 'offline',
            'prompt' => 'consent',
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request, GoogleOAuthTokenService $tokens): Response
    {
        $this->authorizeAdministrator();
        $pending = $request->session()->pull('google_oauth_pending');
        abort_unless(is_array($pending)
            && is_string($pending['state'] ?? null)
            && is_string($request->query('state'))
            && hash_equals($pending['state'], $request->query('state'))
            && is_int($pending['created_at'] ?? null)
            && $pending['created_at'] >= time() - 600
            && is_string($pending['code_verifier'] ?? null)
            && is_array($pending['requested_scopes'] ?? null), 400, 'Invalid or expired Google OAuth state.');

        if ($request->filled('error')) {
            return redirect('/admin/seo-manager')->with('google_oauth_status', 'Google authorization was not completed.');
        }

        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.redirect_uri');
        $code = $request->query('code');
        abort_unless(is_string($code) && $code !== '' && is_string($clientId) && $clientId !== ''
            && is_string($clientSecret) && $clientSecret !== '' && is_string($redirectUri) && $redirectUri !== '', 400);

        try {
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $redirectUri,
                    'grant_type' => 'authorization_code',
                    'code_verifier' => $pending['code_verifier'],
                ]);
        } catch (\Throwable) {
            return redirect('/admin/seo-manager')->with('google_oauth_status', 'Google token exchange failed.');
        }

        if (! $response->successful() || ! is_array($payload = $response->json())) {
            return redirect('/admin/seo-manager')->with('google_oauth_status', 'Google token exchange failed.');
        }

        try {
            $tokens->storeGrant($payload, (int) $request->user()->getAuthIdentifier(), $pending['requested_scopes']);
        } catch (\RuntimeException) {
            return redirect('/admin/seo-manager')->with('google_oauth_status', 'Google did not grant the required read-only scopes and offline refresh access.');
        }

        $request->session()->regenerate();

        return redirect('/admin/seo-manager')->with('google_oauth_status', 'Google read-only connection saved.');
    }

    public function status(GoogleOAuthTokenService $tokens): Response
    {
        $this->authorizeAdministrator();
        $connection = $tokens->connection();

        return response()->json([
            'connected' => $connection !== null && (bool) ($connection->refresh_token || $connection->access_token),
            'scopes' => $connection?->scopes ?? [],
            'expires_at' => $connection?->expires_at?->toIso8601String(),
            'access_token_current' => $connection?->expires_at?->isAfter(now()->addSeconds(90)) ?? false,
            'refresh_token_available' => (bool) $connection?->refresh_token,
        ])->header('Cache-Control', 'no-store');
    }

    public function disconnect(Request $request, GoogleOAuthTokenService $tokens): Response
    {
        $this->authorizeAdministrator();
        $request->session()->forget('google_oauth_pending');
        $revoked = $tokens->revoke();
        $request->session()->regenerateToken();

        return redirect('/admin/seo-manager')->with(
            'google_oauth_status',
            $revoked ? 'Google connection revoked and removed.' : 'Local Google credentials removed; Google revocation could not be confirmed.',
        );
    }

    private function authorizeAdministrator(): void
    {
        $user = request()->user();
        abort_unless($user?->hasAnyRole(['admin', 'super_admin']) && $user->can('manage_settings'), 403);
    }
}
