<?php
namespace App\Filament\Pages;

use App\Models\{CorporateRevision, News};
use App\Services\GoogleReports;
use App\Services\GoogleOAuthTokenService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;

class SeoManager extends Page
{
    protected static string $view = 'filament.pages.seo-manager';
    protected static ?string $title = 'SEO & Analytics';
    protected static ?string $navigationLabel = 'SEO Overview';
    protected static ?string $navigationGroup = 'SEO & Analytics';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    public string $path = '/';
    public string $startDate = '';
    public string $endDate = '';
    #[Locked] public ?int $selected = null;

    public function mount(): void
    {
        $this->startDate = now('America/Los_Angeles')->subDays(30)->toDateString();
        $this->endDate = now('America/Los_Angeles')->subDays(3)->toDateString();
    }

    public static function canAccess(): bool
    {
        return ManageAboutPage::canAccess();
    }

    public function refreshReport(): void
    {
        abort_unless(static::canAccess(),403);
        $this->validate([
            'path'=>['required','string','max:250','regex:~^/(?!.*//)[a-zA-Z0-9/_-]*$~D'],
            'startDate'=>['required','date_format:Y-m-d','before_or_equal:endDate'],
            'endDate'=>['required','date_format:Y-m-d','after_or_equal:startDate','before_or_equal:today'],
        ]);
        $key = 'seo:refresh';
        abort_if(RateLimiter::tooManyAttempts($key, 2),429);
        RateLimiter::hit($key,60);
        $this->selected = CorporateRevision::record('report',app(GoogleReports::class)->collect($this->path, $this->startDate, $this->endDate))->id;
    }

    public function submitMap(string $file): void
    {
        abort_unless(static::canAccess() && config('seo.live') === true && config('seo.submit_token') && config('seo.site'),403);
        abort_unless(in_array($file,['sitemap.xml','news-sitemap.xml'],true),422);
        $url = rtrim(config('seo.origin'),'/').'/'.$file;
        abort_unless(str_starts_with($url,'https://'),422);
        $key = 'seo:submit:'.$file;
        abort_if(RateLimiter::tooManyAttempts($key,1),429);
        RateLimiter::hit($key,3600);
        try {
            $ok = \Illuminate\Support\Facades\Http::withToken(config('seo.submit_token'))
                ->withoutRedirecting()->timeout(10)->send('PUT','https://www.googleapis.com/webmasters/v3/sites/'
                    .rawurlencode(config('seo.site')).'/sitemaps/'.rawurlencode($url))->successful();
        } catch (\Throwable) {
            $ok = false;
        }
        CorporateRevision::record('sitemap',['url'=>$url,'accepted'=>$ok]);
        $notice = \Filament\Notifications\Notification::make();
        if ($ok) $notice->success()->title('Sitemap submitted')->send();
        else $notice->danger()->title('Submission failed. Check property and authorization.')->send();
    }

    public function selectReport(int $id): void
    {
        abort_unless(static::canAccess(),403);
        $this->selected = CorporateRevision::whereEvent('report')->findOrFail($id)->id;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(),403);
        $history = CorporateRevision::whereEvent('report')->latest('id')->limit(30)->get();
        $report = ($this->selected ? $history->find($this->selected) : $history->first())?->payload;
        $tips = [];
        $titles = [];
        foreach (News::publiclyEligible()->latest('published_at')->limit(100)->get() as $story) {
            $title = trim($story->seo_title ?: $story->title);
            $key = mb_strtolower($title);
            $issues = [];
            if (isset($titles[$key])) $issues[]='Differentiate title from '.$titles[$key];
            $titles[$key]=$story->slug;
            if (mb_strlen($title)>70) $issues[]='Shorten search title';
            if (!$story->seo_description && !$story->excerpt) $issues[]='Add a summary';
            if (!$story->image_url && !$story->featured_image) $issues[]='Choose a lead image';
            if ($issues) $tips[$story->slug]=implode(' · ',$issues);
        }
        $googleConnection = app(GoogleOAuthTokenService::class)->connection();
        $discoverReadiness = [];
        foreach (News::publiclyEligible()->latest('published_at')->limit(100)->get() as $story) {
            $canonical = rtrim(config('seo.origin'), '/').'/news/'.$story->slug;
            $canonicalReady = str_starts_with($canonical, 'https://') && (bool) filter_var($canonical, FILTER_VALIDATE_URL);
            $indexable = $story->status === 'published' && $story->published_at && $story->published_at->lte(now())
                && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $story->slug) && $canonicalReady;
            $title = trim((string) ($story->seo_title ?: $story->title));
            $description = trim((string) ($story->seo_description ?: $story->excerpt));
            $metadataReady = $title !== '' && mb_strlen($title) <= 70 && $description !== '' && mb_strlen($description) <= 170;

            $width = null;
            $height = null;
            $image = $story->featured_image ?: $story->image_url;
            $imageStatus = 'Missing image';
            if ($story->featured_image && preg_match('~^[a-zA-Z0-9_./-]+$~D', $story->featured_image)
                && ! str_contains($story->featured_image, '..') && Storage::disk('public')->exists($story->featured_image)) {
                $info = @getimagesize(Storage::disk('public')->path($story->featured_image));
                if (is_array($info)) {
                    $width = (int) $info[0];
                    $height = (int) $info[1];
                    $imageStatus = $width >= 1200 ? 'Ready' : 'Too narrow (1200px minimum)';
                } else {
                    $imageStatus = 'Image dimensions unavailable';
                }
            } elseif ($story->image_url && filter_var($story->image_url, FILTER_VALIDATE_URL)) {
                $imageStatus = 'External image; dimensions not verified';
            }

            $discoverReadiness[] = [
                'title' => $story->title,
                'url' => $canonical,
                'published' => (bool) $indexable,
                'canonical' => $canonicalReady,
                'indexable' => (bool) $indexable,
                'metadata' => $metadataReady,
                'metadata_detail' => $metadataReady ? 'Title and description present' : 'Add a title (70 chars max) and description (170 chars max)',
                'image' => $image,
                'image_status' => $imageStatus,
                'image_width' => $width,
                'image_height' => $height,
            ];
        }
        return compact('history','report','tips','googleConnection','discoverReadiness');
    }
}
