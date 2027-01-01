<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleReports
{
    public function collect(string $path, ?string $startDate = null, ?string $endDate = null): array
    {
        abort_unless(preg_match('~^/[a-zA-Z0-9/_-]*$~D', $path) && !str_contains($path,'//'),422);
        $url = rtrim(config('seo.origin'),'/').$path;
        $site = config('seo.site');
        $base = 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode((string)$site);
        $property = config('seo.property');
        $dates = ['startDate'=>$startDate ?: now('America/Los_Angeles')->subDays(30)->toDateString(),
            'endDate'=>$endDate ?: now('America/Los_Angeles')->subDays(3)->toDateString()];
        $live = config('seo.live') === true;
        $oauthToken = $live && config('seo.oauth_connection')
            ? app(GoogleOAuthTokenService::class)->accessToken()
            : null;
        $reportToken = $oauthToken ?: config('seo.token');
        $report = ['source'=>$live?'Google':'DEMO · simulated', 'url'=>$url, 'dates'=>$dates,
            'site'=>$site, 'property'=>$property];
        $search = $base.'/searchAnalytics/query';
        $tasks = [
            'Search totals'=>[$search,$dates,'rows.0',['impressions'=>100,'clicks'=>5,'position'=>9]],
            'Top queries'=>[$search,$dates+['dimensions'=>['query'],'rowLimit'=>10],'rows', [['keys'=>['sample query'],'clicks'=>2,'impressions'=>40,'position'=>8]]],
            'Sitemaps'=>[$base.'/sitemaps',null,'sitemap',[]],
            'Index coverage'=>['https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',
                ['inspectionUrl'=>$url,'siteUrl'=>$site],'inspectionResult.indexStatusResult.coverageState','Sample coverage'],
            'GA4 active users'=>["https://analyticsdata.googleapis.com/v1beta/properties/$property:runReport",
                ['dateRanges'=>[$dates],'metrics'=>[['name'=>'activeUsers']]],'rows.0.metricValues.0.value',20],
            'Mobile performance score'=>['https://www.googleapis.com/pagespeedonline/v5/runPagespeed',
                ['url'=>$url,'strategy'=>'mobile'],'lighthouseResult.categories.performance.score',0.8],
            'Desktop performance score'=>['https://www.googleapis.com/pagespeedonline/v5/runPagespeed',
                ['url'=>$url,'strategy'=>'desktop'],'lighthouseResult.categories.performance.score',0.9],
            'CrUX mobile Core Web Vitals'=>['https://chromeuxreport.googleapis.com/v1/records:queryRecord',
                ['url'=>$url,'formFactor'=>'PHONE','metrics'=>['largest_contentful_paint','interaction_to_next_paint','cumulative_layout_shift']],
                'record.metrics',['largest_contentful_paint'=>['percentiles'=>['p75'=>2100]],'interaction_to_next_paint'=>['percentiles'=>['p75'=>180]],'cumulative_layout_shift'=>['percentiles'=>['p75'=>0.08]]]],
            'CrUX desktop Core Web Vitals'=>['https://chromeuxreport.googleapis.com/v1/records:queryRecord',
                ['url'=>$url,'formFactor'=>'DESKTOP','metrics'=>['largest_contentful_paint','interaction_to_next_paint','cumulative_layout_shift']],
                'record.metrics',['largest_contentful_paint'=>['percentiles'=>['p75'=>1900]],'interaction_to_next_paint'=>['percentiles'=>['p75'=>150]],'cumulative_layout_shift'=>['percentiles'=>['p75'=>0.06]]]],
        ];
        foreach ($tasks as $name=>[$endpoint,$body,$field,$sample]) {
            $result = ['status'=>'Simulated','value'=>$sample];
            if ($live) {
                $performance = str_contains($endpoint,'pagespeed') || str_contains($endpoint,'chromeuxreport');
                $configured = $performance ? config('seo.key') : ($reportToken &&
                    (str_contains($endpoint,'analyticsdata') ? ctype_digit((string)$property) : $site));
                $result = ['status'=>'Unconfigured','value'=>null];
                if ($configured) {
                    try {
                        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)
                            ->timeout($performance || str_contains($endpoint, 'urlInspection') ? 20 : 6);
                        if ($performance) $client->withHeaders(['X-Goog-Api-Key'=>config('seo.key')]);
                        else $client->withToken($reportToken);
                        $response = !$body || str_contains($endpoint,'pagespeed')
                            ? $client->get($endpoint,$body ?? []) : $client->post($endpoint,$body);
                        $value = $response->successful() ? $response->json($field) : null;
                        if ($name==='Sitemaps' && is_array($value)) {
                            $value = collect($value)->take(20)->map(fn($row)=>array_intersect_key($row,array_flip(['path','errors','warnings','lastDownloaded'])))->values()->all();
                        }
                        $status = $response->successful()
                            ? ($value === null ? 'No field data' : 'OK')
                            : (($response->status() === 404 && str_contains($endpoint, 'chromeuxreport'))
                                ? 'No field data' : 'HTTP '.$response->status());
                        $result = ['status'=>$status,'value'=>$value];
                    } catch (\Throwable) {
                        $result['status']='Request failed';
                    }
                }
            }
            $report['metrics'][$name]=$result;
        }
        $report['channels'] = [];
        foreach ([
            'Google Search' => 'web',
            'Google Discover' => 'discover',
            'Google News' => 'googleNews',
        ] as $channel => $searchType) {
            $report['channels'][$channel] = $this->searchChannel(
                $base.'/searchAnalytics/query', $searchType, $dates, $reportToken, $live, $site
            );
        }
        if ($live) {
            $statuses = array_column($report['metrics'], 'status');
            $report['source'] = match (true) {
                !array_diff($statuses, ['Unconfigured']) => 'Disconnected',
                !array_intersect($statuses, ['OK','No data','No field data']) => 'Google unavailable',
                (bool) array_diff($statuses, ['OK','No data','No field data']) => 'Live Google (partial)',
                default => 'Live Google',
            };
        }
        return $report;
    }

    private function searchChannel(string $endpoint, string $searchType, array $dates, ?string $token, bool $live, ?string $site): array
    {
        if (! $live) {
            $seed = match ($searchType) { 'web' => [1240, 42600], 'discover' => [284, 8100], default => [96, 2300] };
            return [
                'status' => 'Simulated',
                'summary' => ['clicks' => $seed[0], 'impressions' => $seed[1], 'ctr' => $seed[0] / $seed[1]],
                'articles' => [['page' => rtrim(config('seo.origin'), '/').'/news/sample-story', 'clicks' => (int) round($seed[0] * .42), 'impressions' => (int) round($seed[1] * .18), 'ctr' => .12]],
                'trend' => [
                    ['date' => $dates['startDate'], 'clicks' => (int) round($seed[0] * .45), 'impressions' => (int) round($seed[1] * .48)],
                    ['date' => $dates['endDate'], 'clicks' => (int) round($seed[0] * .55), 'impressions' => (int) round($seed[1] * .52)],
                ],
            ];
        }

        if (! $token || ! $site) {
            return ['status' => 'Unconfigured', 'summary' => null, 'articles' => [], 'trend' => []];
        }

        $query = function (array $dimensions = [], int $rowLimit = 1000) use ($endpoint, $searchType, $dates, $token): array {
            try {
                $response = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(3)->timeout(8)
                    ->post($endpoint, $dates + ['type' => $searchType, 'dataState' => 'final'] + ($dimensions ? ['dimensions' => $dimensions] : []) + ['rowLimit' => $dimensions ? $rowLimit : 1]);
                if (! $response->successful()) {
                    return ['status' => 'HTTP '.$response->status(), 'rows' => []];
                }
                $rows = $response->json('rows');
                return ['status' => is_array($rows) && $rows ? 'OK' : 'No data', 'rows' => is_array($rows) ? $rows : []];
            } catch (\Throwable) {
                return ['status' => 'Request failed', 'rows' => []];
            }
        };

        $totals = $query();
        $pages = $query(['page'], 25000);
        $daily = $query(['date']);
        $summaryRow = $totals['rows'][0] ?? null;
        $articleRows = array_values(array_filter($pages['rows'], static function (array $row): bool {
            $pagePath = parse_url((string) ($row['keys'][0] ?? ''), PHP_URL_PATH);
            return is_string($pagePath) && preg_match('~^/(?:news|blog)/[^/]+/?$~', $pagePath) === 1;
        }));
        $articles = array_map(static fn (array $row): array => [
            'page' => $row['keys'][0] ?? '',
            'clicks' => (int) ($row['clicks'] ?? 0),
            'impressions' => (int) ($row['impressions'] ?? 0),
            'ctr' => (float) ($row['ctr'] ?? 0),
        ], array_slice($articleRows, 0, 10));
        $trend = array_map(static fn (array $row): array => [
            'date' => $row['keys'][0] ?? '',
            'clicks' => (int) ($row['clicks'] ?? 0),
            'impressions' => (int) ($row['impressions'] ?? 0),
        ], $daily['rows']);
        $statuses = [$totals['status'], $pages['status'], $daily['status']];

        return [
            'status' => in_array('OK', $statuses, true) ? (count(array_unique($statuses)) > 1 ? 'Live (partial)' : 'Live') : (count(array_unique($statuses)) === 1 ? $statuses[0] : 'Live (partial)'),
            'summary' => $summaryRow ? [
                'clicks' => (int) ($summaryRow['clicks'] ?? 0),
                'impressions' => (int) ($summaryRow['impressions'] ?? 0),
                'ctr' => (float) ($summaryRow['ctr'] ?? 0),
            ] : null,
            'articles' => $articles,
            'trend' => $trend,
            'details_status' => ['totals' => $totals['status'], 'articles' => $pages['status'], 'trend' => $daily['status']],
        ];
    }
}
