<?php
namespace Tests\Feature;

use App\Filament\Pages\{Corporate,SeoManager};
use App\Models\{CorporateRevision,News,User};
use App\Services\GoogleReports;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CorporateSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_reports_are_private(): void
    {
        Http::preventStrayRequests();
        config(['seo.live'=>false]);
        $this->assertFalse(Corporate::canAccess());
        $this->assertFalse(SeoManager::canAccess());
        $this->seed(RolesAndPermissionsSeeder::class);
        $user=User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);
        $page=Livewire::test(Corporate::class)->set('data.headline','Private copy')->call('save')->assertHasNoErrors();
        $this->getJson('/api/v1/corporate')->assertOk()->assertDontSee('Private copy');
        $page->call('save',true);
        $this->assertDatabaseMissing('corporate_revisions',['event'=>'published']);
        $page->call('review')->call('save',true)->assertHasNoErrors();
        Livewire::test(SeoManager::class)->call('refreshReport')->assertSee('simulated')->assertSee('sample query');
        $this->getJson('/api/v1/corporate')->assertJsonPath('data.headline','Private copy')->assertDontSee('sample query');
        Http::assertNothingSent();
    }

    public function test_discover_readiness_checks_published_article_metadata_canonical_and_image_dimensions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        config(['seo.live' => false, 'seo.origin' => 'https://meritlives.test']);
        News::query()->create([
            'title' => 'Discover readiness fixture', 'slug' => 'discover-readiness-fixture',
            'excerpt' => 'A clear description for search and news readers.',
            'seo_title' => 'Discover readiness fixture', 'seo_description' => 'A clear description for search and news readers.',
            'source_name' => 'Fixture', 'source_url' => 'https://publisher.test/discover-readiness-fixture',
            'image_url' => 'https://images.example.test/fixture.jpg', 'status' => 'published', 'published_at' => now(),
        ]);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        Livewire::test(SeoManager::class)
            ->assertSee('Google Discover readiness')
            ->assertSee('Discover readiness fixture')
            ->assertSee('https://meritlives.test/news/discover-readiness-fixture')
            ->assertSee('Published/indexable: Ready')
            ->assertSee('External image; dimensions not verified');
    }

    public function test_seo_dashboard_date_filters_render_channel_trends_and_report_history(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'seo.live' => true, 'seo.site' => 'sc-domain:example.org', 'seo.property' => null,
            'seo.key' => null, 'seo.oauth_connection' => false, 'seo.token' => 'fixture-search-token',
        ]);
        Http::fake([
            '*searchAnalytics/query' => Http::response(['rows' => [[
                'keys' => ['2026-12-10'], 'clicks' => 5, 'impressions' => 20, 'ctr' => .25,
            ]]]),
            '*' => Http::response([], 200),
        ]);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        Livewire::test(SeoManager::class)
            ->set('startDate', '2026-12-01')->set('endDate', '2026-12-20')
            ->call('refreshReport')->assertHasNoErrors()
            ->assertSee('Google Search')->assertSee('Google Discover')->assertSee('Google News')
            ->assertSee('Daily traffic trend')->assertSee('Recent reports')
            ->assertSeeHtml('type="date"')->assertSeeHtml('md:grid-cols-2')->assertSeeHtml('xl:grid-cols-3');

        $entry = CorporateRevision::whereEvent('report')->firstOrFail();
        $this->assertSame('2026-12-01', $entry->payload['dates']['startDate']);
        $this->assertSame('2026-12-20', $entry->payload['dates']['endDate']);
        $this->assertArrayHasKey('trend', $entry->payload['channels']['Google Discover']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'searchAnalytics/query')
            && ($request->data()['type'] ?? null) === 'discover'
            && ($request->data()['startDate'] ?? null) === '2026-12-01'
            && ($request->data()['endDate'] ?? null) === '2026-12-20');
    }

    public function test_seo_dashboard_can_select_an_older_saved_report(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $makeReport = static fn (string $marker): array => [
            'source' => 'Live Google',
            'url' => 'https://meritlives.test/'.$marker,
            'dates' => ['startDate' => '2026-12-01', 'endDate' => '2026-12-20'],
            'metrics' => ['History marker' => ['status' => 'OK', 'value' => $marker]],
            'channels' => [],
        ];
        $older = CorporateRevision::query()->create([
            'event' => 'report', 'actor' => $admin->id, 'payload' => $makeReport('older-report-selected'), 'created_at' => now()->subDay(),
        ]);
        CorporateRevision::query()->create([
            'event' => 'report', 'actor' => $admin->id, 'payload' => $makeReport('newer-report-selected'), 'created_at' => now(),
        ]);

        Livewire::test(SeoManager::class)
            ->assertSee('newer-report-selected')
            ->call('selectReport', $older->id)
            ->assertSet('selected', $older->id)
            ->assertSee('older-report-selected');
    }

    public function test_restricted_access_and_rollback(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);
        $page = Livewire::test(Corporate::class)
            ->set('data.brand','Fixture company')->set('data.footer','Fixture footer')
            ->set('data.google','token_google')->set('data.bing','token_bing')
            ->set('data.seo_title','First revision')->call('review')->call('save',true)->assertHasNoErrors();
        $first = \App\Models\CorporateRevision::firstOrFail();
        $this->assertEquals($user->id, $first->actor);
        $page->set('data.seo_title','Second revision')->call('review')->call('save',true);
        $this->getJson('/api/v1/corporate')->assertJsonPath('data.seo_title','Second revision');
        $page->call('loadRevision',$first->id)->call('review')->call('save',true)->assertHasNoErrors();
        $this->getJson('/api/v1/corporate')->assertJsonPath('data.seo_title','First revision')
            ->assertJsonPath('data.google','token_google')->assertJsonPath('data.bing','token_bing')
            ->assertJsonPath('data.footer','Fixture footer')->assertJsonPath('data.brand','Fixture company');
        $this->assertDatabaseCount('corporate_revisions',3);
        $editor=User::factory()->create();
        $editor->assignRole('editor');
        $this->actingAs($editor);
        foreach (['corporate','seo-manager','about-page'] as $route) {
            $this->get('/admin/'.$route)->assertForbidden();
        }
    }

    public function test_disconnected_and_spreadsheet_guard(): void
    {
        Http::preventStrayRequests();
        config(['seo.live'=>true,'seo.site'=>null,'seo.token'=>null,'seo.key'=>null]);
        $this->assertSame('Disconnected',app(GoogleReports::class)->collect('/')['source']);
        Http::assertNothingSent();
        $this->assertTrue(class_exists(\OpenSpout\Writer\XLSX\Writer::class));
        foreach (['CSV','ODS','XLSX'] as $format) {
            try {
                class_exists("OpenSpout\\Reader\\{$format}\\Reader");
                $this->fail('Reader must be blocked');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('imports are disabled',$e->getMessage());
            }
        }
    }

    public function test_xlsx_export_contains_the_expected_worksheet(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ml-export-');
        $this->assertNotFalse($file);
        try {
            $writer = new \OpenSpout\Writer\XLSX\Writer();
            $writer->openToFile($file);
            try {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Synthetic report', 42]));
            } finally {
                $writer->close();
            }
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($file));
            try {
                $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
                $this->assertIsString($sheet);
                $this->assertStringContainsString('Synthetic report', $sheet);
                $this->assertStringContainsString('>42<', $sheet);
            } finally {
                $zip->close();
            }
        } finally {
            unlink($file);
        }
    }

    public function test_live_failure_does_not_show_simulated_values(): void
    {
        config(['seo.live'=>true,'seo.site'=>'sc-domain:example.org','seo.token'=>'fixture','seo.property'=>null,'seo.key'=>null]);
        Http::fake(['*'=>Http::response([],401)]);
        $report = app(GoogleReports::class)->collect('/');
        $this->assertSame('Google unavailable', $report['source']);
        $this->assertSame('HTTP 401', $report['metrics']['Search totals']['status']);
        foreach ($report['metrics'] as $metric) {
            $this->assertNull($metric['value']);
        }
    }

    public function test_reports_keep_errors_separate_from_results(): void
    {
        config(['seo.live'=>true,'seo.site'=>'sc-domain:example.org','seo.token'=>'secret','seo.property'=>'123','seo.key'=>'fake']);
        Http::fake(['*searchAnalytics*'=>Http::response(['rows'=>[['clicks'=>0]]]),'*'=>Http::response([],429)]);
        $report=app(GoogleReports::class)->collect('/news/test');
        $this->assertSame(0,$report['metrics']['Search totals']['value']['clicks']);
        $this->assertSame('HTTP 429',$report['metrics']['Index coverage']['status']);
        $this->assertStringNotContainsString('secret',json_encode($report));
        $this->assertSame('Live Google (partial)', $report['source']);
        Http::assertSentCount(18);
    }
}
