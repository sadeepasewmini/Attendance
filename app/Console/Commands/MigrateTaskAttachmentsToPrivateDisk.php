<?php

namespace App\Console\Commands;

use App\Models\TaskAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateTaskAttachmentsToPrivateDisk extends Command
{
    protected $signature = 'task:migrate-attachments-private {--reverse : Move files back from private local disk to public disk}';

    protected $description = 'Safely and reversibly migrate task attachments between the public disk and private local disk';

    public function handle(): int
    {
        $reverse = (bool) $this->option('reverse');
        $sourceDisk = $reverse ? 'local' : 'public';
        $targetDisk = $reverse ? 'public' : 'local';

        $migrated = 0;
        $skipped = 0;

        TaskAttachment::query()->chunkById(100, function ($attachments) use ($sourceDisk, $targetDisk, &$migrated, &$skipped) {
            foreach ($attachments as $attachment) {
                $path = $attachment->file_path;
                if (! $path || ! Storage::disk($sourceDisk)->exists($path)) {
                    $skipped++;

                    continue;
                }

                if (! Storage::disk($targetDisk)->exists($path)) {
                    $stream = Storage::disk($sourceDisk)->readStream($path);
                    if ($stream === false || $stream === null) {
                        $skipped++;

                        continue;
                    }
                    Storage::disk($targetDisk)->writeStream($path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                if (Storage::disk($targetDisk)->exists($path)) {
                    Storage::disk($sourceDisk)->delete($path);
                    $migrated++;
                }
            }
        });

        $this->info("Migrated {$migrated} attachment(s) from '{$sourceDisk}' to '{$targetDisk}' (skipped {$skipped}).");

        return self::SUCCESS;
    }
}
