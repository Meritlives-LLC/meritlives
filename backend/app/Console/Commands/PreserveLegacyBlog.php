<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PreserveLegacyBlog extends Command
{
    protected $signature = 'blog:preserve-legacy {manifest : Reviewed JSON file} {--stage} {--apply}';
    protected $description = 'Verify an editorial allowlist across the one-time legacy approval upgrade';

    private const KEY = 'legacy_blog_transition_v1';

    public function handle(): int
    {
        try {
            $path = $this->argument('manifest');
            if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException('Expected a local reviewed manifest.');
            }
            $entries = json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($entries) || ! array_is_list($entries) || ! $entries
                || ($this->option('stage') && $this->option('apply'))) {
                throw new RuntimeException('Use a nonempty list and at most one write mode.');
            }
            $ids = [];
            foreach ($entries as $entry) {
                $id = $entry['id'] ?? null;
                if (! is_int($id) || $id < 1 || isset($ids[$id])
                    || ! is_string($entry['slug'] ?? null) || trim($entry['slug']) === ''
                    || ($entry['previously_public'] ?? null) !== true
                    || ($entry['editor_approved'] ?? null) !== true) {
                    throw new RuntimeException('Each unique ID needs a slug and both explicit attestations.');
                }
                $ids[$id] = $entry['slug'];
            }
            ksort($ids);
            $this->info(DB::transaction(fn () => $this->transition($ids)));

            return self::SUCCESS;
        } catch (\JsonException|RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function transition(array $ids): string
    {
        $upgraded = Schema::hasColumn('blog_posts', 'is_public_approved');
        $journal = DB::table('settings')->where('key', self::KEY);
        $state = (clone $journal)->lockForUpdate()->value('value');
        if (($this->option('stage') && $upgraded) || ($this->option('apply') && ! $upgraded)) {
            throw new RuntimeException('Stage before the approval migration and apply only after it.');
        }
        if ($state === 'completed') {
            return 'Already completed. No approvals changed.';
        }
        $hash = hash_init('sha256');
        foreach ($ids as $id => $slug) {
            $post = DB::table('blog_posts')->where('id', $id)
                ->whereNotNull('published_at')->where('published_at', '<=', now())
                ->lockForUpdate()->first();
            if (! $post || $post->status !== 'published' || $post->slug !== $slug
                || ($upgraded && (bool) $post->is_public_approved)) {
                throw new RuntimeException("Ineligible or changed blog ID {$id}.");
            }
            unset($post->is_public_approved);
            hash_update($hash, json_encode($post, JSON_THROW_ON_ERROR));
        }
        $digest = hash_final($hash);
        if (($upgraded || $state !== null) && $state !== $digest) {
            throw new RuntimeException('Missing pre-upgrade journal or changed selection/content.');
        }
        if ($this->option('stage') && $state === null) {
            DB::table('settings')->insert(['key' => self::KEY, 'value' => $digest]);
        }
        if ($this->option('apply')) {
            // Only the approval flag changes. No model events or timestamp touches.
            foreach (array_chunk(array_keys($ids), 500) as $batch) {
                $changed = DB::table('blog_posts')->whereIn('id', $batch)
                    ->where('is_public_approved', false)->update(['is_public_approved' => true]);
                if ($changed !== count($batch)) {
                    throw new RuntimeException('Approval count mismatch.');
                }
            }
            $journal->update(['value' => 'completed']);
        }

        $mode = $this->option('apply') ? 'Approved' : ($this->option('stage') ? 'Staged' : 'Dry run');

        return $mode.' '.count($ids).' reviewed articles.';
    }
}
