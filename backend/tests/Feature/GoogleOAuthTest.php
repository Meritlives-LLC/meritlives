<?php

namespace Tests\Feature;

use App\Models\GoogleOAuthConnection;
use App\Models\WatchSource;
use App\Models\User;
use App\Services\GoogleOAuthTokenService;
use App\Services\GoogleReports;
use App\Services\YouTube\YouTubeDataApi;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'services.google.client_id' => 'fixture-client',
            'services.google.client_secret' => 'fixture-secret',
            'services.google.redirect_uri' => 'http://127.0.0.1:8000/auth/google/callback',
            'seo.oauth_connection' => true,
        ]);
    }

    public function test_google_connect_and_status_are_restricted_to_settings_administrators(): void
    {
        Http::preventStrayRequests();
        $this->get('/auth/google')->assertRedirect();

        $editor = User::factory()->create();
        $editor->assignRole('editor');
        $this->actingAs($editor)->get('/auth/google')->assertForbidden();
        $this->getJson('/auth/google/status')->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $response = $this->actingAs($admin)->get('/auth/google')->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode('https://www.googleapis.com/auth/webmasters.readonly'), $response->headers->get('Location'));
        $this->assertStringNotContainsString(rawurlencode(GoogleOAuthTokenService::YOUTUBE_SCOPE), $response->headers->get('Location'));
        $youtubeOptional = $this->get('/auth/google?include_youtube=1')->assertRedirect();
        $this->assertStringContainsString(rawurlencode(GoogleOAuthTokenService::YOUTUBE_SCOPE), $youtubeOptional->headers->get('Location'));
        Http::assertNothingSent();
    }

    public function test_callback_stores_encrypted_tokens_and_status_never_returns_them(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $state = 'fixture-state';
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'access-secret-value',
                'refresh_token' => 'refresh-secret-value',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'scope' => implode(' ', GoogleOAuthTokenService::REPORTING_SCOPES),
            ]),
        ]);

        $response = $this->actingAs($admin)->withSession(['google_oauth_pending' => [
            'state' => $state,
            'code_verifier' => 'verifier-fixture',
            'requested_scopes' => GoogleOAuthTokenService::REPORTING_SCOPES,
            'created_at' => time(),
        ]])->get('/auth/google/callback?code=fixture-code&state='.$state);

        $response->assertRedirect('/admin/seo-manager');
        $connection = GoogleOAuthConnection::query()->firstOrFail();
        $this->assertSame('access-secret-value', $connection->access_token);
        $this->assertSame('refresh-secret-value', $connection->refresh_token);
        $raw = DB::table('google_oauth_connections')->where('id', $connection->id)->value('refresh_token');
        $this->assertNotSame('refresh-secret-value', $raw);
        $this->assertStringNotContainsString('refresh-secret-value', $raw);

        $status = $this->getJson('/auth/google/status')->assertOk()
            ->assertJsonPath('connected', true)->assertJsonPath('refresh_token_available', true);
        $this->assertStringContainsString('no-store', $status->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('secret-value', $status->getContent());
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'authorization_code'
            && $request['code_verifier'] === 'verifier-fixture');
    }

    public function test_callback_rejects_bad_state_and_insufficient_scope(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Http::preventStrayRequests();
        $this->actingAs($admin)->withSession(['google_oauth_pending' => [
            'state' => 'expected', 'code_verifier' => 'v', 'requested_scopes' => GoogleOAuthTokenService::REPORTING_SCOPES, 'created_at' => time(),
        ]])->get('/auth/google/callback?code=x&state=wrong')->assertBadRequest();

        Http::fake(['https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'access', 'refresh_token' => 'refresh', 'token_type' => 'Bearer',
            'expires_in' => 3600, 'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
        ])]);
        $this->withSession(['google_oauth_pending' => [
            'state' => 'expected', 'code_verifier' => 'v', 'requested_scopes' => GoogleOAuthTokenService::REPORTING_SCOPES, 'created_at' => time(),
        ]])->get('/auth/google/callback?code=x&state=expected')->assertRedirect('/admin/seo-manager');
        $this->assertDatabaseCount('google_oauth_connections', 0);
    }

    public function test_expired_access_token_is_refreshed_and_revocation_clears_local_secrets(): void
    {
        $connection = GoogleOAuthConnection::query()->create([
            'provider' => 'google', 'access_token' => 'old-access', 'refresh_token' => 'old-refresh',
            'expires_at' => now()->subMinute(), 'scopes' => GoogleOAuthTokenService::REPORTING_SCOPES,
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::sequence()->push([
                'access_token' => 'new-access', 'refresh_token' => 'rotated-refresh',
                'token_type' => 'Bearer', 'expires_in' => 3600,
            ])->push(['error' => 'invalid_grant'], 401),
            'https://oauth2.googleapis.com/revoke' => Http::sequence()->push([], 200)->push([], 503),
        ]);

        $this->assertSame('new-access', app(GoogleOAuthTokenService::class)->accessToken());
        $this->assertSame('rotated-refresh', $connection->fresh()->refresh_token);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->delete('/auth/google')->assertRedirect('/admin/seo-manager');
        $this->assertDatabaseCount('google_oauth_connections', 0);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke'
            && $request['token'] === 'rotated-refresh');

        GoogleOAuthConnection::query()->create([
            'provider' => 'google', 'access_token' => 'expired-again', 'refresh_token' => 'failed-refresh',
            'expires_at' => now()->subMinute(), 'scopes' => GoogleOAuthTokenService::REPORTING_SCOPES,
        ]);
        $this->assertNull(app(GoogleOAuthTokenService::class)->accessToken());
        $this->assertFalse(app(GoogleOAuthTokenService::class)->revoke());
        $this->assertDatabaseCount('google_oauth_connections', 0);
    }

    public function test_google_reports_adapter_uses_the_refreshed_oauth_access_token(): void
    {
        config(['seo.live' => true, 'seo.site' => 'sc-domain:example.org', 'seo.property' => '123', 'seo.key' => null]);
        GoogleOAuthConnection::query()->create([
            'provider' => 'google', 'access_token' => 'expired-access', 'refresh_token' => 'fixture-refresh',
            'expires_at' => now()->subMinute(), 'scopes' => GoogleOAuthTokenService::REPORTING_SCOPES,
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-report-token', 'token_type' => 'Bearer', 'expires_in' => 3600,
            ]),
            '*' => Http::response(['rows' => [], 'sitemap' => []]),
        ]);

        $report = app(GoogleReports::class)->collect('/');

        $this->assertSame('Live Google (partial)', $report['source']);
        Http::assertSent(fn ($request) => stripos($request->url(), 'searchanalytics/query') !== false
            && $request->hasHeader('Authorization', 'Bearer fresh-report-token'));
        Http::assertSentCount(15); // one refresh, five existing reads, and three queries for each of three search surfaces
    }

    public function test_performance_report_collects_mobile_desktop_and_handles_missing_crux_data(): void
    {
        config(['seo.live' => true, 'seo.site' => null, 'seo.property' => null, 'seo.key' => 'fixture-performance-key']);
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'pagespeedonline')) {
                return Http::response(['lighthouseResult' => ['categories' => ['performance' => ['score' => 0.87]]]]);
            }

            if (str_contains($request->url(), 'chromeuxreport')) {
                return Http::response(['error' => ['message' => 'No record found']], 404);
            }

            return Http::response([], 200);
        });

        $report = app(GoogleReports::class)->collect('/');

        $this->assertSame(0.87, $report['metrics']['Mobile performance score']['value']);
        $this->assertSame(0.87, $report['metrics']['Desktop performance score']['value']);
        $this->assertSame('No field data', $report['metrics']['CrUX mobile Core Web Vitals']['status']);
        $this->assertSame('No field data', $report['metrics']['CrUX desktop Core Web Vitals']['status']);
        Http::assertSentCount(4);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'pagespeedonline')
            && $request->hasHeader('X-Goog-Api-Key', 'fixture-performance-key'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'chromeuxreport')
            && $request->hasHeader('X-Goog-Api-Key', 'fixture-performance-key'));
    }

    public function test_search_surfaces_use_selected_dates_and_keep_unavailable_channels_separate(): void
    {
        config([
            'seo.live' => true,
            'seo.site' => 'sc-domain:example.org',
            'seo.property' => null,
            'seo.key' => null,
            'seo.oauth_connection' => false,
            'seo.token' => 'fixture-search-token',
        ]);
        Http::fake(function ($request) {
            if (! str_contains($request->url(), 'searchAnalytics/query')) {
                return Http::response([], 200);
            }

            $body = $request->data();
            if (($body['type'] ?? null) === 'googleNews') {
                return Http::response(['error' => ['message' => 'Unavailable']], 403);
            }
            if (($body['type'] ?? null) === 'discover' && ($body['dimensions'] ?? []) === ['date']) {
                return Http::response(['rows' => []]);
            }

            $dimension = $body['dimensions'][0] ?? null;
            $key = match ($dimension) { 'page' => 'https://meritlives.com/news/story-one', 'date' => '2026-12-01', default => null };
            $row = ['clicks' => 18, 'impressions' => 250, 'ctr' => .072, 'position' => 3.1];
            if ($key !== null) $row['keys'] = [$key];

            return Http::response(['rows' => [$row]]);
        });

        $report = app(GoogleReports::class)->collect('/', '2026-12-01', '2026-12-20');
        $search = $report['channels']['Google Search'];
        $discover = $report['channels']['Google Discover'];
        $news = $report['channels']['Google News'];

        $this->assertSame(['startDate' => '2026-12-01', 'endDate' => '2026-12-20'], $report['dates']);
        $this->assertSame(18, $search['summary']['clicks']);
        $this->assertSame('https://meritlives.com/news/story-one', $search['articles'][0]['page']);
        $this->assertSame('2026-12-01', $search['trend'][0]['date']);
        $this->assertSame('No data', $discover['details_status']['trend']);
        $this->assertSame('HTTP 403', $news['status']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'searchAnalytics/query')
            && ($request->data()['type'] ?? null) === 'discover'
            && ($request->data()['startDate'] ?? null) === '2026-12-01');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'searchAnalytics/query')
            && ($request->data()['type'] ?? null) === 'googleNews');
    }

    public function test_youtube_adapter_falls_back_to_oauth_without_changing_api_key_priority(): void
    {
        config(['services.youtube.api_key' => null]);
        GoogleOAuthConnection::query()->create([
            'provider' => 'google', 'access_token' => 'youtube-read-token', 'refresh_token' => 'fixture-refresh',
            'expires_at' => now()->addHour(), 'scopes' => GoogleOAuthTokenService::allowedScopes(),
        ]);
        Http::fake([
            '*channels*' => Http::response(['items' => [['contentDetails' => ['relatedPlaylists' => ['uploads' => 'UUfixture']]]]]),
            '*playlistItems*' => Http::response(['items' => [['contentDetails' => ['videoId' => 'abcdefghijk']]]]),
            '*videos*' => Http::response(['items' => [['id' => 'abcdefghijk', 'snippet' => ['title' => 'Fixture video']]]]),
        ]);
        $source = WatchSource::query()->create([
            'name' => 'Fixture channel', 'platform' => 'youtube', 'platform_channel_id' => 'UCfixture',
            'category' => 'technology', 'is_active' => true, 'priority' => 0,
        ]);

        $videos = app(YouTubeDataApi::class)->recentUploads($source, 10);

        $this->assertSame('abcdefghijk', $videos[0]['youtube_video_id']);
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/youtube/v3/channels')
            && $request->hasHeader('Authorization', 'Bearer youtube-read-token')
            && ! str_contains($request->url(), 'key='));
    }
}
