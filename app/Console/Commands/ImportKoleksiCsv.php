<?php

namespace App\Console\Commands;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportKoleksiCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'koleksi:import-csv {file : The path to the CSV file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import collection data from a CSV file in a safe, chunked, and optimized way';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');

        if (! file_exists($filePath)) {
            $this->error("File not found at: {$filePath}");

            return Command::FAILURE;
        }

        $this->info("Starting import from file: {$filePath}");

        // 1. Disable Spatie Activity Log globally for this execution to boost performance
        config(['activitylog.enabled' => false]);
        $this->warn('Spatie Activity Log has been temporarily disabled for this import.');

        // 2. Load all reference data in memory to avoid query bottlenecks
        $this->info('Loading reference tables into memory...');
        $kelompokMap = KelompokKoleksi::pluck('kategori_bmn', 'id')->toArray();
        $jenisIds = JenisKoleksi::pluck('id')->toArray();
        $subJenisIds = SubJenisKoleksi::pluck('id')->toArray();
        $storageIds = Storage::pluck('id')->toArray();
        $lantaiIds = Lantai::pluck('id')->toArray();

        // Count total rows in CSV for the progress bar
        $this->info('Calculating total rows in CSV...');
        $lineCount = 0;
        $handle = fopen($filePath, 'r');
        if ($handle !== false) {
            while (! feof($handle)) {
                if (fgets($handle) !== false) {
                    $lineCount++;
                }
            }
            fclose($handle);
        }
        $totalRows = $lineCount - 1; // subtract header
        $this->info("Total rows to import: {$totalRows}");

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $this->error('Failed to open the file.');

            return Command::FAILURE;
        }

        // Read headers
        $headers = fgetcsv($handle, 0, ';');
        if (! $headers) {
            $this->error('Failed to parse headers.');
            fclose($handle);

            return Command::FAILURE;
        }

        // Clean headers (remove BOM or white spaces if any)
        $headers = array_map(function ($header) {
            return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header));
        }, $headers);

        $bar = $this->output->createProgressBar($totalRows);
        $bar->start();

        $successCount = 0;
        $failedCount = 0;
        $rowNumber = 1; // Row 1 is header

        // Clean numeric columns list
        $numericFields = ['nup_bmn', 'no_lajur', 'no_lemari', 'no_laci', 'no_slot', 'latitude', 'longitude', 'elevasi'];

        // Field wajib, sama seperti aturan di form manual (DataKoleksiResource) & DataKoleksiImporter.
        // Baris yang kosong pada salah satu field ini akan di-skip (bukan menghentikan seluruh import).
        $requiredFields = [
            'nama_koleksi', 'kelompok_koleksi_id', 'jenis_koleksi_id', 'sub_jenis_koleksi_id',
            'satuan', 'kondisi', 'ruang_penyimpanan', 'ditemukan', 'status_koleksi',
        ];

        while (($rowValues = fgetcsv($handle, 0, ';')) !== false) {
            $rowNumber++;

            // Handle empty rows
            if (empty($rowValues) || (count($rowValues) == 1 && empty($rowValues[0]))) {
                $bar->advance();

                continue;
            }

            // Align row elements with headers count
            if (count($headers) !== count($rowValues)) {
                $rowValues = array_pad(array_slice($rowValues, 0, count($headers)), count($headers), null);
            }

            $row = array_combine($headers, $rowValues);

            try {
                // Determine no_registrasi
                $noRegistrasi = isset($row['no_registrasi']) ? trim($row['no_registrasi']) : '';

                // Load or create record
                $record = null;
                if (! empty($noRegistrasi)) {
                    $record = DataKoleksi::where('no_registrasi', $noRegistrasi)->first();
                }

                if (! $record) {
                    $record = new DataKoleksi;
                }

                // Process attributes
                $attributes = [];

                foreach ($row as $key => $value) {
                    if ($key === '' || $key === 'Non Laci') {
                        continue;
                    }

                    // Map lembar_peta -> lembar_peta_geologi
                    if ($key === 'lembar_peta') {
                        $attributes['lembar_peta_geologi'] = ! empty($value) ? trim($value) : null;

                        continue;
                    }

                    // Ignore peta since column doesn't exist in DB
                    if ($key === 'peta') {
                        continue;
                    }

                    // Convert empty strings to null
                    if ($value === '') {
                        $attributes[$key] = null;

                        continue;
                    }

                    $attributes[$key] = trim($value);
                }

                // Convert Indonesian commas to dots for numeric fields (decimals like coordinates)
                foreach ($numericFields as $field) {
                    if (isset($attributes[$field])) {
                        $cleanVal = str_replace(',', '.', $attributes[$field]);
                        $attributes[$field] = is_numeric($cleanVal) ? $cleanVal : null;
                    }
                }

                // Validate and map relationship IDs
                if (! empty($attributes['kelompok_koleksi_id'])) {
                    $kkId = (int) $attributes['kelompok_koleksi_id'];
                    if (isset($kelompokMap[$kkId])) {
                        $attributes['kelompok_koleksi_id'] = $kkId;
                        $attributes['kategori_bmn'] = $kelompokMap[$kkId];
                    } else {
                        $attributes['kelompok_koleksi_id'] = null;
                    }
                }

                if (! empty($attributes['jenis_koleksi_id'])) {
                    $jkId = (int) $attributes['jenis_koleksi_id'];
                    $attributes['jenis_koleksi_id'] = in_array($jkId, $jenisIds) ? $jkId : null;
                }

                if (! empty($attributes['sub_jenis_koleksi_id'])) {
                    $sjkId = (int) $attributes['sub_jenis_koleksi_id'];
                    $attributes['sub_jenis_koleksi_id'] = in_array($sjkId, $subJenisIds) ? $sjkId : null;
                }

                if (! empty($attributes['storage_id'])) {
                    $stId = (int) $attributes['storage_id'];
                    $attributes['storage_id'] = in_array($stId, $storageIds) ? $stId : null;
                }

                if (! empty($attributes['lantai_id'])) {
                    $ltId = (int) $attributes['lantai_id'];
                    $attributes['lantai_id'] = in_array($ltId, $lantaiIds) ? $ltId : null;
                }

                // Fill record attributes
                $record->fill($attributes);

                // Data baru hasil import selalu masuk sebagai draft, mengikuti alur workflow
                // yang sama seperti input manual (lanjut ke Kurator/dst lewat aksi workflow
                // di halaman, bukan lewat import massal).
                if (! $record->exists) {
                    $record->workflow_status = DataKoleksi::WORKFLOW_DRAFT;
                }

                // Validasi field wajib: skip baris ini (jangan hentikan seluruh import) jika ada yang kosong.
                $missingFields = [];
                foreach ($requiredFields as $field) {
                    if ($record->{$field} === null || $record->{$field} === '') {
                        $missingFields[] = $field;
                    }
                }
                if (! empty($missingFields)) {
                    throw new \Exception('Field wajib kosong: '.implode(', ', $missingFields));
                }

                $record->save();

                $successCount++;
            } catch (\Exception $e) {
                $failedCount++;
                Log::error("Import error at Row {$rowNumber} (No Registrasi: ".($row['no_registrasi'] ?? 'N/A').'): '.$e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        fclose($handle);

        $this->newLine(2);
        $this->info('Import completed!');
        $this->info("Successful rows: {$successCount}");
        if ($failedCount > 0) {
            $this->error("Failed rows: {$failedCount} (check storage/logs/laravel.log for detail errors)");
        }

        return Command::SUCCESS;
    }
}
