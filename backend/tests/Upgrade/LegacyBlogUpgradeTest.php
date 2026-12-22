<?php

namespace Tests\Upgrade;

use App\Models\BlogPost;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyBlogUpgradeTest extends TestCase
{
    public function test_reviewed_public_articles_survive_the_legacy_upgrade(): void
    {
        Http::preventStrayRequests();
        $password = getenv('DISPOSABLE_MARIA_PASSWORD');
        $this->assertTrue(app()->environment('testing') && is_string($password) && $password !== '');
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['database.default' => 'upgrade', 'database.connections' => ['upgrade' => [
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3398,
            'database' => 'meritlives_legacy_test', 'username' => 'legacy_test',
            'password' => $password, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true,
        ]]]);
        $this->assertStringContainsString('MariaDB', DB::selectOne('SELECT VERSION() AS v')->v);
        $this->assertSame([], Schema::getTables(), 'Only an empty disposable schema is allowed.');

        $paths = array_values(array_filter(glob(database_path('migrations/*.php')),
            fn ($path) => basename($path) < '2026_10_27'));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $paths, '--realpath' => true]));
        $this->assertFalse(Schema::hasColumn('blog_posts', 'is_public_approved'));
        $category = DB::table('categories')->insertGetId([
            'name' => 'Legacy', 'slug' => 'legacy', 'type' => 'blog', 'status' => 'active',
        ]);
        $past = '2025-01-02 10:30:00';
        $rows = [
            'public-a' => ['published', $past], 'public-b' => ['published', $past],
            'withheld' => ['published', $past], 'private' => ['private', $past],
            'draft' => ['draft', $past], 'pending' => ['pending', $past],
            'scheduled' => ['published', now()->addDay()], 'undated' => ['published', null],
        ];
        foreach ($rows as $slug => [$status, $date]) {
            $ids[$slug] = DB::table('blog_posts')->insertGetId([
                'slug' => $slug, 'title' => $slug, 'category_id' => $category,
                'status' => $status, 'published_at' => $date, 'updated_at' => $past,
                'content' => '<p>Fixture</p>', 'featured_image' => "blogs/$slug.jpg",
                'seo_title' => "SEO $slug", 'seo_description' => 'Legacy description',
                'canonical_url' => "https://example.test/blog/$slug",
            ]);
        }
        $before = DB::table('blog_posts')->orderBy('id')->get();
        // main's status-only query is broader than the independently approved inventory.
        $this->assertSame(5, $before->where('status', 'published')->count());
        $public = ['public-a', 'public-b'];
        $entry = fn ($slug) => ['id' => $ids[$slug], 'slug' => $slug,
            'previously_public' => true, 'editor_approved' => true];
        $approved = array_map($entry, $public);
        $file = tempnam(sys_get_temp_dir(), 'legacy-blog-');
        $run = function (array $entries, ?string $mode = null) use ($file): int {
            file_put_contents($file, json_encode($entries, JSON_THROW_ON_ERROR));

            return Artisan::call('blog:preserve-legacy', ['manifest' => $file] + ($mode ? [$mode => true] : []));
        };

        try {
            foreach (['draft', 'private', 'pending', 'scheduled', 'undated'] as $slug) {
                $this->assertSame(1, $run([$entry($slug)], '--stage'), $slug);
            }
            foreach (['editor_approved', 'previously_public'] as $flag) {
                $this->assertSame(1, $run([[$flag => false] + $entry('withheld')], '--stage'));
            }
            $this->assertSame(1, $run([$approved[0], $approved[0]], '--stage'));
            $this->assertSame(0, $run($approved));
            $this->assertSame(0, $run($approved, '--stage'));
            $this->assertSame(0, $run($approved, '--stage'));
            $this->assertSame(0, Artisan::call('migrate'));
            $this->assertSame('inactive', DB::table('categories')->where('id', $category)->value('status'));
            $this->assertSame(1, $run($approved, '--stage'));
            $this->assertSame(1, $run([$entry('withheld')], '--apply'));
            DB::table('blog_posts')->where('slug', 'public-b')->update(['title' => 'Changed']);
            $this->assertSame(1, $run($approved, '--apply'));
            DB::table('blog_posts')->where('slug', 'public-b')->update(['title' => 'public-b']);
            $this->assertSame(0, $run($approved));
            $this->assertSame(0, BlogPost::publiclyEligible()->count());
            $this->assertSame(0, $run($approved, '--apply'), Artisan::output());
            $this->assertSame(0, $run($approved, '--apply'));
            $this->assertSame($public, BlogPost::publiclyEligible()->orderBy('slug')->pluck('slug')->all());
            foreach ($before as $post) {
                $after = DB::table('blog_posts')->find($post->id);
                $this->assertSame(in_array($post->slug, $public, true), (bool) $after->is_public_approved);
                unset($after->is_public_approved);
                $this->assertSame((array) $post, (array) $after);
                $this->getJson('/api/v1/blog/'.$post->slug)
                    ->assertStatus(in_array($post->slug, $public, true) ? 200 : 404);
            }
            $this->getJson('/api/v1/blog')->assertOk()->assertJsonCount(2, 'data');
            $this->getJson('/api/v1/blog?category=legacy')->assertOk()->assertJsonCount(0, 'data');
            DB::table('blog_posts')->where('slug', 'public-a')->update(['is_public_approved' => false]);
            $this->assertSame(0, $run($approved, '--apply'));
            $this->getJson('/api/v1/blog/public-a')->assertNotFound();
        } finally {
            unlink($file);
        }
    }
}
