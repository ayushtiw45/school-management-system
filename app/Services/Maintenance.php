<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the installation clean:
 *  - clearCaches(): data cache, compiled views/config/routes, PHP opcache, old logs and leftover temporary files
 *  - obsoleteFiles() / removeObsolete(): code files from older versions that the current version no longer has
 *
 * Only code folders are ever cleaned. School data, uploads (storage/), .env, the database and anything
 * outside these folders are never touched.
 */
class Maintenance
{
    /** Code folders that belong to the software; files here that are not in the current release are leftovers. */
    public const CODE_DIRS = ['app/', 'bootstrap/', 'config/', 'database/migrations/', 'database/seeders/', 'database/factories/', 'lang/', 'resources/', 'routes/', 'public/vendor/'];

    /** Never removed even inside code folders. */
    private const KEEP = ['bootstrap/cache/', 'database/database.sqlite', '.gitignore', '.gitkeep'];

    public const LIST_FILE = 'release-files.txt';

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = rtrim($root ?? base_path(), '/\\');
    }

    // ---------------------------------------------------------------- caches & junk

    /** @return array{steps: array<int, string>, freed: int} */
    public function clearCaches(): array
    {
        $steps = [];
        $freed = 0;

        try {
            Artisan::call('cache:clear');
            $steps[] = 'Data cache cleared (settings, counters).';
        } catch (\Throwable $e) {
            $steps[] = 'Data cache: '.$e->getMessage();
        }
        foreach (glob($this->root.'/bootstrap/cache/*.php') ?: [] as $f) {
            $freed += (int) @filesize($f);
            @unlink($f);
        }
        try {
            Artisan::call('view:clear');
        } catch (\Throwable) {
        }
        $steps[] = 'Compiled pages, config and routes cleared.';
        if (function_exists('opcache_reset')) {
            @opcache_reset();
            $steps[] = 'PHP code cache (OPcache) reset.';
        }

        // logs: keep the last 14 days; a log bigger than 5 MB is emptied
        $logs = 0;
        foreach (glob(storage_path('logs/*.log')) ?: [] as $f) {
            if (filemtime($f) < now()->subDays(14)->timestamp) {
                $freed += (int) filesize($f);
                @unlink($f);
                $logs++;
            } elseif (filesize($f) > 5 * 1048576) {
                $freed += (int) filesize($f);
                file_put_contents($f, '');
                $logs++;
            }
        }
        $steps[] = $logs ? "{$logs} old log file(s) cleaned." : 'Logs are small, nothing to clean.';

        // leftovers: import previews older than a day, unfinished update files, temporary copies
        $junk = 0;
        foreach (array_merge(glob(storage_path('app/private/imports/*/*.json')) ?: [], glob(storage_path('app/imports/*/*.json')) ?: []) as $f) {
            if (filemtime($f) < now()->subDay()->timestamp) {
                $freed += (int) filesize($f);
                @unlink($f);
                $junk++;
            }
        }
        foreach ($this->files($this->root, fn ($rel) => str_ends_with($rel, '.tds-new')) as $rel) {
            $freed += (int) @filesize($this->root.'/'.$rel);
            @unlink($this->root.'/'.$rel);
            $junk++;
        }
        $steps[] = $junk ? "{$junk} leftover temporary file(s) removed." : 'No leftover temporary files.';

        // expired login sessions
        try {
            if (config('session.driver') === 'database') {
                $n = DB::table(config('session.table', 'sessions'))->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)->delete();
                $steps[] = "{$n} expired login session(s) removed.";
            }
        } catch (\Throwable) {
        }

        return ['steps' => $steps, 'freed' => $freed];
    }

    // ---------------------------------------------------------------- old code

    /** Files of the current release (written into every package by the build scripts). */
    public function releaseFiles(): ?array
    {
        $path = $this->root.'/'.self::LIST_FILE;
        if (! is_file($path)) {
            return null;
        }

        return array_values(array_filter(array_map('trim', file($path))));
    }

    /**
     * Code files on the server that the given release does not contain.
     *
     * @param  array<int, string>  $release  file paths of the release
     * @return array<int, string>
     */
    public function obsoleteFiles(?array $release = null): array
    {
        $release ??= $this->releaseFiles();
        if (! $release) {
            return [];
        }
        $keep = array_flip($release);
        $dirs = self::CODE_DIRS;
        // libraries are only checked when the release carries them (full package)
        if ($this->hasVendor($release)) {
            $dirs[] = 'vendor/';
        }

        $out = [];
        foreach ($dirs as $d) {
            foreach ($this->files($this->root.'/'.rtrim($d, '/'), fn () => true) as $inner) {
                $rel = $d.$inner;
                if (isset($keep[$rel])) {
                    continue;
                }
                foreach (self::KEEP as $k) {
                    if ($rel === rtrim($k, '/') || str_starts_with($rel, $k) || basename($rel) === $k) {
                        continue 2;
                    }
                }
                $out[] = $rel;
            }
        }
        sort($out);

        return $out;
    }

    /** @return array{files: int, bytes: int} */
    public function removeObsolete(?array $release = null): array
    {
        $files = 0;
        $bytes = 0;
        foreach ($this->obsoleteFiles($release) as $rel) {
            $path = $this->root.'/'.$rel;
            $size = (int) @filesize($path);
            if (@unlink($path)) {
                $files++;
                $bytes += $size;
            }
        }
        $this->removeEmptyDirs();

        return ['files' => $files, 'bytes' => $bytes];
    }

    /** Space used by things the owner may want to know about. */
    public function usage(): array
    {
        $size = fn (string $dir) => is_dir($dir) ? array_sum(array_map(fn ($f) => (int) @filesize($dir.'/'.$f), $this->files($dir, fn () => true))) : 0;

        return [
            'logs' => $size(storage_path('logs')),
            'backups' => $size(storage_path('app/backups')),
            'views' => $size(storage_path('framework/views')),
            'uploads' => $size(storage_path('app/private')) - $size(storage_path('app/private/imports')),
        ];
    }

    private function hasVendor(array $release): bool
    {
        foreach ($release as $f) {
            if (str_starts_with($f, 'vendor/')) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, string> relative paths */
    private function files(string $base, callable $want): array
    {
        $out = [];
        if (! is_dir($base)) {
            return $out;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
            if (str_starts_with($rel, '.git/') || str_starts_with($rel, 'node_modules/') || str_starts_with($rel, 'storage/')) {
                continue;
            }
            if ($want($rel)) {
                $out[] = $rel;
            }
        }
        sort($out);

        return $out;
    }

    private function removeEmptyDirs(): void
    {
        foreach (self::CODE_DIRS as $d) {
            $dir = $this->root.'/'.$d;
            if (! is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                if ($f->isDir() && count(scandir($f->getPathname())) === 2) {
                    @rmdir($f->getPathname());
                }
            }
        }
    }
}
