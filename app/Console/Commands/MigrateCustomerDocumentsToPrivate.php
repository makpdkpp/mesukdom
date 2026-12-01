<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\CustomerDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

final class MigrateCustomerDocumentsToPrivate extends Command
{
    protected $signature = 'customers:documents-private {--apply : Copy, verify, and remove legacy public copies}';

    protected $description = 'Move legacy customer documents from public storage to private storage';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $migrated = 0;
        $missing = 0;
        $failed = 0;

        $documents = CustomerDocument::withoutGlobalScope('tenant')
            ->where('file_path', 'not like', 'customer-documents/%')
            ->orderBy('id')
            ->get();

        foreach ($documents as $document) {
            $source = (string) $document->file_path;
            $extension = pathinfo($source, PATHINFO_EXTENSION);
            $target = sprintf(
                'customer-documents/%d/%d/%d%s',
                $document->tenant_id,
                $document->customer_id,
                $document->id,
                $extension !== '' ? '.'.$extension : '',
            );

            if (! $apply) {
                if ($public->exists($source) || $private->exists($target)) {
                    $migrated++;
                    $this->line(sprintf('Would move document #%d to private storage.', $document->id));
                } else {
                    $missing++;
                    $this->warn(sprintf('Document #%d is missing from both disks.', $document->id));
                }

                continue;
            }

            try {
                if ($public->exists($source)) {
                    $contents = $public->get($source);
                    if ($private->put($target, $contents) === false || ! $private->exists($target)) {
                        throw new \RuntimeException('Private copy could not be written.');
                    }

                    if (! hash_equals(hash('sha256', $contents), hash('sha256', $private->get($target)))) {
                        throw new \RuntimeException('Private copy checksum did not match.');
                    }

                    // Delete the public source only after a verified private copy exists.
                    if (! $public->delete($source) || $public->exists($source)) {
                        throw new \RuntimeException('Public source could not be removed.');
                    }
                } elseif (! $private->exists($target)) {
                    $missing++;
                    $this->error(sprintf('Document #%d is missing from both disks; record was not changed.', $document->id));

                    continue;
                }

                $document->forceFill(['file_path' => $target])->save();
                $migrated++;
                $this->line(sprintf('Moved document #%d to private storage.', $document->id));
            } catch (\Throwable $exception) {
                $failed++;
                $this->error(sprintf('Document #%d: %s', $document->id, $exception->getMessage()));
            }
        }

        $this->info(sprintf(
            '%s: %d migrated, %d missing, %d failed.',
            $apply ? 'Completed' : 'Dry run',
            $migrated,
            $missing,
            $failed,
        ));

        return $failed > 0 || $missing > 0 ? self::FAILURE : self::SUCCESS;
    }
}
