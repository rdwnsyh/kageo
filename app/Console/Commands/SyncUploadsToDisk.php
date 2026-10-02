<?php

namespace App\Console\Commands;

use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SyncUploadsToDisk extends Command
{
    protected $signature = 'uploads:sync
        {--from=public : Disk sumber (file lama)}
        {--to= : Disk tujuan (default: disk uploads aktif, UPLOAD_DISK)}
        {--force : Timpa file yang sudah ada di tujuan}
        {--dry-run : Hanya tampilkan file yang akan disalin}';

    protected $description = 'Salin file unggahan lama (mis. storage/app/public) ke disk uploads (mis. S3 ESDM). Path tetap sama, jadi data di DB tidak perlu diubah.';

    public function handle(): int
    {
        $fromName = (string) $this->option('from');
        $toName = (string) ($this->option('to') ?: Uploads::diskName());

        if ($fromName === $toName) {
            $this->error("Disk sumber dan tujuan sama ({$fromName}). Set UPLOAD_DISK=s3 atau pakai --to=s3.");

            return self::FAILURE;
        }

        $from = Storage::disk($fromName);
        $to = Storage::disk($toName);
        $dryRun = (bool) $this->option('dry-run');

        $files = collect($from->allFiles())
            ->reject(fn (string $path) => str_starts_with(basename($path), '.'));

        $this->info("Menyalin {$files->count()} file: {$fromName} -> {$toName}".($dryRun ? ' (dry run)' : ''));

        $copied = $skipped = $failed = 0;

        $this->withProgressBar($files, function (string $path) use ($from, $to, $dryRun, &$copied, &$skipped, &$failed) {
            try {
                if (! $this->option('force') && $to->exists($path)) {
                    $skipped++;

                    return;
                }

                if (! $dryRun) {
                    $stream = $from->readStream($path);

                    if ($stream === null || ! $to->writeStream($path, $stream)) {
                        throw new \RuntimeException('writeStream gagal');
                    }

                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $copied++;
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->error("{$path}: {$e->getMessage()}");
            }
        });

        $this->newLine(2);
        $this->table(['Disalin', 'Dilewati (sudah ada)', 'Gagal'], [[$copied, $skipped, $failed]]);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
