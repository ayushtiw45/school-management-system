<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'backup:run {--files : also zip the school uploads}';

    protected $description = 'Daily safety copy of the database (and of school uploads on Sundays)';

    public function handle(Backup $backup): int
    {
        $r = $backup->run((bool) $this->option('files'));
        $this->info('Database: '.($r['database'] ?? 'skipped').' · Uploads: '.($r['files'] ?? 'not today'));

        return self::SUCCESS;
    }
}
