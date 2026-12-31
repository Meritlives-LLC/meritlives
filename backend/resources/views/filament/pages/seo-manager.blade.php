<x-filament-panels::page>
    <x-filament::section heading="Google connection">
        @if(session('google_oauth_status')) <p role="status">{{ session('google_oauth_status') }}</p> @endif
        <p><strong>Google connection status:</strong> {{ $googleConnection ? 'connected' : 'disconnected' }}. Access expires {{ $googleConnection?->expires_at?->toDateTimeString() ?? 'not connected' }}.</p>
        @if($googleConnection)<p>Read-only scopes: {{ implode(', ', $googleConnection->scopes ?? []) }}</p>@endif
        <div class="flex gap-3 mt-3">
            <x-filament::button tag="a" :href="route('google.oauth.redirect')">{{ $googleConnection ? 'Reconnect Google' : 'Connect Google' }}</x-filament::button>
            @unless($googleConnection && in_array(\App\Services\GoogleOAuthTokenService::YOUTUBE_SCOPE, $googleConnection->scopes ?? [], true))
                <x-filament::button tag="a" :href="route('google.oauth.redirect', ['include_youtube' => '1'])">Connect YouTube read-only (optional)</x-filament::button>
            @endunless
            @if($googleConnection)
                <form method="POST" action="{{ route('google.oauth.disconnect') }}">
                    @csrf @method('DELETE')
                <x-filament::button type="submit" color="danger">Disconnect Google</x-filament::button>
                </form>
            @endif
        </div>
        <p>{{ config('seo.live') === true ? (config('seo.key') || (($googleConnection || config('seo.token')) && (config('seo.site') || config('seo.property'))) ? 'Live requests enabled' : 'Disconnected') : 'Demo mode · simulated reports only' }} · {{ config('seo.origin') }}</p>
        <p>Google Search Console property: {{ config('seo.site') ?: 'unset' }} · Google Analytics (GA4) property: {{ config('seo.property') ?: 'unset' }}</p>
        <form wire:submit="refreshReport" class="mt-4 space-y-3">
            <label for="inspection">Page path for URL inspection and performance</label>
            <x-filament::input.wrapper><x-filament::input id="inspection" wire:model="path" /></x-filament::input.wrapper>
            @error('path') <p>{{ $message }}</p> @enderror
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="report-start">Start date</label>
                    <x-filament::input.wrapper><x-filament::input id="report-start" type="date" wire:model="startDate" /></x-filament::input.wrapper>
                    @error('startDate') <p>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="report-end">End date</label>
                    <x-filament::input.wrapper><x-filament::input id="report-end" type="date" wire:model="endDate" /></x-filament::input.wrapper>
                    @error('endDate') <p>{{ $message }}</p> @enderror
                </div>
            </div>
            <x-filament::button type="submit" wire:loading.attr="disabled">Collect report</x-filament::button>
            <span role="status" wire:loading wire:target="refreshReport">Collecting report...</span>
        </form>
    </x-filament::section>
    @if($report)
        <p><strong>Google Search Console:</strong> search totals, top queries, sitemap inventory and index coverage. <strong>Google Analytics (GA4):</strong> active users.</p>
        <x-filament::section :heading="$report['source'].' · '.$report['url']">
            <p>Property totals and queries · {{ implode(' – ', $report['dates']) }}. Inspection and performance reflect the collection request.</p>
            <div class="grid gap-4 md:grid-cols-2 mt-4">
            @foreach($report['metrics'] as $label=>$metric)
                <x-filament::section :heading="$label">
                    <span class="font-semibold text-sm text-gray-900 dark:text-white">{{ $metric['status'] }}</span>
                    @if(str_contains($label, 'Core Web Vitals'))
                        @php($vitalNames = ['largest_contentful_paint' => 'LCP p75', 'interaction_to_next_paint' => 'INP p75', 'cumulative_layout_shift' => 'CLS p75'])
                        <div class="mt-3 grid gap-2 sm:grid-cols-3">
                            @foreach($vitalNames as $vital=>$vitalLabel)
                                @php($p75 = data_get($metric['value'] ?? [], $vital.'.percentiles.p75'))
                                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                                    <span class="text-sm">{{ $vitalLabel }}</span>
                                    <strong class="block text-xl">{{ $p75 !== null ? $p75.($vital === 'cumulative_layout_shift' ? '' : ' ms') : 'Unavailable' }}</strong>
                                </div>
                            @endforeach
                        </div>
                        @if($metric['status'] === 'No field data')
                            <p class="mt-2 text-sm">Chrome UX Report has no field data for this URL and device yet. Lighthouse scores are still available above.</p>
                        @endif
                    @elseif(str_contains($label, 'performance score') && is_numeric($metric['value']))
                        <div class="mt-2"><strong class="text-xl">{{ number_format((float)$metric['value'] * 100, 0) }}/100</strong> Lighthouse score</div>
                    @else
                        @foreach((array)$metric['value'] as $key=>$item)
                            <div class="mt-2 break-words">
                            @if(is_array($item))
                                @foreach($item as $field=>$value)
                                    <span>{{ $field==='keys'?'Query':ucfirst($field) }} <strong>{{ is_array($value)?implode(', ',$value):$value }}</strong></span>
                                @endforeach
                            @else
                                {{ is_string($key)?ucfirst($key):'' }} <strong class="text-xl">{{ $item }}</strong>
                            @endif
                            </div>
                        @endforeach
                    @endif
                </x-filament::section>
            @endforeach
            </div>
            <x-filament::section heading="Search traffic by Google surface" class="mt-5">
                <div class="grid gap-4 xl:grid-cols-3">
                    @foreach(($report['channels'] ?? []) as $channel=>$data)
                        <x-filament::section :heading="$channel">
                            <p class="text-sm">{{ $data['status'] }}</p>
                            @if($data['summary'])
                                <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                                    <div><span class="block text-xs">Clicks</span><strong>{{ number_format($data['summary']['clicks']) }}</strong></div>
                                    <div><span class="block text-xs">Impressions</span><strong>{{ number_format($data['summary']['impressions']) }}</strong></div>
                                    <div><span class="block text-xs">CTR</span><strong>{{ number_format($data['summary']['ctr'] * 100, 2) }}%</strong></div>
                                </div>
                            @elseif($data['status'] === 'No data')
                                <p class="mt-2 text-sm">Google Search Console has no data for this surface and date range.</p>
                            @elseif($data['status'] === 'Unconfigured')
                                <p class="mt-2 text-sm">Connect an authorized Search Console property to view this surface.</p>
                            @else
                                <p class="mt-2 text-sm">This report is unavailable right now. Other surfaces remain available.</p>
                            @endif

                            <h4 class="mt-4 font-semibold">Top-performing articles</h4>
                            @forelse($data['articles'] as $article)
                                <div class="mt-2 border-t pt-2 text-sm">
                                    <a class="underline break-all" href="{{ $article['page'] }}" target="_blank" rel="noopener">{{ $article['page'] }}</a>
                                    <p>{{ number_format($article['clicks']) }} clicks | {{ number_format($article['impressions']) }} impressions | {{ number_format($article['ctr'] * 100, 2) }}% CTR</p>
                                </div>
                            @empty
                                <p class="mt-1 text-sm">No article rows available.</p>
                            @endforelse

                            <h4 class="mt-4 font-semibold">Daily traffic trend</h4>
                            @if(count($data['trend']))
                                @php($maxClicks = max(1, max(array_column($data['trend'], 'clicks'))))
                                <div class="mt-2 max-h-72 space-y-2 overflow-y-auto">
                                    @foreach($data['trend'] as $day)
                                        <div class="text-xs">
                                            <div class="flex justify-between gap-2"><span>{{ $day['date'] }}</span><span>{{ number_format($day['clicks']) }} clicks | {{ number_format($day['impressions']) }} impressions</span></div>
                                            <div class="mt-1 h-1.5 rounded bg-gray-100 dark:bg-gray-700"><div class="h-1.5 rounded bg-primary-600" style="width: {{ max(2, (int) round($day['clicks'] / $maxClicks * 100)) }}%"></div></div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-1 text-sm">Daily traffic trend is unavailable for this selection.</p>
                            @endif
                        </x-filament::section>
                    @endforeach
                </div>
            </x-filament::section>
        </x-filament::section>
    @endif
    <x-filament::section heading="Google Discover readiness | latest 100 published articles">
        <p class="mb-3 text-sm">Image dimensions are verified for local uploaded images. Remote images are marked unverified because the dashboard does not fetch third-party URLs.</p>
        @forelse($discoverReadiness as $article)
            <div class="mb-3 rounded-lg border p-3">
                <a class="font-semibold underline" href="{{ $article['url'] }}" target="_blank" rel="noopener">{{ $article['title'] }}</a>
                <p class="break-all text-sm">Canonical: {{ $article['url'] }} | {{ $article['canonical'] ? 'valid' : 'invalid' }}</p>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <span>Published/indexable: {{ $article['indexable'] ? 'Ready' : 'Needs attention' }}</span>
                    <span>Metadata: {{ $article['metadata_detail'] }}</span>
                    <span>Image: {{ $article['image_status'] }}@if($article['image_width']) ({{ $article['image_width'] }} x {{ $article['image_height'] }})@endif</span>
                </div>
            </div>
        @empty
            <p>No published articles are available for readiness checks.</p>
        @endforelse
    </x-filament::section>
    <x-filament::section heading="Sitemap Management">
        @foreach(['sitemap.xml','news-sitemap.xml','robots.txt'] as $file)
            <a class="underline mr-4" href="{{ rtrim(config('seo.origin'),'/').'/'.$file }}">{{ $file }}</a>
            @if($file!=='robots.txt' && config('seo.live')===true && config('seo.submit_token') && config('seo.site'))
                <x-filament::button wire:click="submitMap('{{ $file }}')" wire:confirm="Submit this sitemap to Google Search Console?">Submit {{ $file }}</x-filament::button>
            @endif
        @endforeach
        <p>Review generated files and use Search Console to submit them or resolve reported errors.</p>
    </x-filament::section>
    <x-filament::section heading="Editorial checks · latest 100 public news articles">
        @forelse($tips as $slug=>$tip)
            <p class="break-words"><strong>{{ $slug }}</strong> {{ $tip }}</p>
        @empty <p>No recommendations for this selection.</p> @endforelse
    </x-filament::section>
    <x-filament::section heading="Recent reports">
        @foreach($history as $entry)
            <p><button class="underline" wire:click="selectReport({{ $entry->id }})">{{ $entry->created_at }} · {{ $entry->payload['source'] }} · {{ $entry->payload['url'] }}</button></p>
        @endforeach
    </x-filament::section>
</x-filament-panels::page>
