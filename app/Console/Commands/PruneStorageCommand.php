<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Storage\StorageCleaner;
use App\Support\Bytes;
use Illuminate\Console\Command;

class PruneStorageCommand extends Command
{
    protected $signature = 'viralio:prune-storage {--dry-run : Report what would be removed without deleting}';

    protected $description = 'Delete orphaned media whose database records no longer exist';

    public function handle(StorageCleaner $cleaner): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $stats = $cleaner->prune($dryRun);

        $verb = $dryRun ? 'Would free' : 'Freed';
        $this->info(sprintf(
            '%s %s across %d directory(ies) and %d file(s).',
            $verb,
            Bytes::human($stats['bytes']),
            $stats['directories'],
            $stats['files'],
        ));

        return self::SUCCESS;
    }
}
