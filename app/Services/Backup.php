<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Cache;

/**
 * Daily safety copies, made by the scheduler at night (and by the "Backup now" button):
 *  - the whole database every day, the last 15 days are kept
 *  - school uploads (logos, photos, documents, bills) every Sunday, the last 4 are kept
 * Files are in storage/app/backups and can be downloaded from Owner panel → Health & Backups.
 */
class Backup
{
    public const KEEP_DAYS = 15;

    public const KEEP_FILES = 4;

    public function __construct(private Updater $updater) {}

    /** @return array{database: ?string, files: ?string} */
    public function run(bool $withFiles = false): array
    {
        @set_time_limit(0);
        $db = null;
        if ($name = $this->updater->backupDatabase()) {
            $ext = str_ends_with($name, '.sql.gz') ? '.sql.gz' : '.'.pathinfo($name, PATHINFO_EXTENSION);
            $db = 'daily-db-'.date('Ymd-His').$ext;
            rename(Updater::backupDir().'/'.$name, Updater::backupDir().'/'.$db);
        }
        $files = $withFiles || now()->isSunday() ? $this->uploads() : null;

        $this->prune('daily-db-*', self::KEEP_DAYS);
        $this->prune('daily-files-*', self::KEEP_FILES);
        AuditLog::where('created_at', '<', now()->subYear())->delete();
        Cache::forever('backup:last', now()->toIso8601String());

        return ['database' => $db, 'files' => $files];
    }

    /** Zip of storage/app/private (school uploads), without temporary import files. */
    private function uploads(): ?string
    {
        $base = storage_path('app/private');
        if (! is_dir($base) || ! class_exists(\ZipArchive::class)) {
            return null;
        }
        $name = 'daily-files-'.date('Ymd-His').'.zip';
        $zip = new \ZipArchive;
        $zip->open(Updater::backupDir().'/'.$name, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
            if ($f->isFile() && ! str_starts_with($rel, 'imports/')) {
                $zip->addFile($f->getPathname(), $rel);
            }
        }
        $zip->close();

        return is_file(Updater::backupDir().'/'.$name) ? $name : null;
    }

    private function prune(string $pattern, int $keep): void
    {
        $files = glob(Updater::backupDir().'/'.$pattern) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, $keep) as $old) {
            @unlink($old);
        }
    }

    /** Last daily backup time, or null. */
    public static function last(): ?\Carbon\Carbon
    {
        $files = glob(Updater::backupDir().'/daily-db-*') ?: [];
        $t = $files ? max(array_map('filemtime', $files)) : null;
        $cached = Cache::get('backup:last');

        return $t ? \Carbon\Carbon::createFromTimestamp($t) : ($cached ? \Carbon\Carbon::parse($cached) : null);
    }

    /** @return array<int, array{name: string, size: int, time: int, kind: string}> */
    public static function list(): array
    {
        return collect(glob(Updater::backupDir().'/*') ?: [])
            ->filter(fn ($f) => is_file($f))
            ->map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f), 'kind' => match (true) {
                str_starts_with(basename($f), 'daily-db-') => 'Daily database',
                str_starts_with(basename($f), 'daily-files-') => 'School uploads',
                str_starts_with(basename($f), 'database-') => 'Database (before update)',
                str_starts_with(basename($f), 'code-') => 'Code (before update)',
                default => 'Other',
            }])
            ->sortByDesc('time')->values()->all();
    }
}
