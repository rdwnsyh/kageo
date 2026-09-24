<?php

namespace App\Console\Commands;

use App\Services\WilayahApiService;
use Illuminate\Console\Command;

class SyncWilayah extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wilayah:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perbarui master provinsi & kota/kabupaten di tabel wilayahs dari API Wilayah ESDM';

    /**
     * Execute the console command.
     */
    public function handle(WilayahApiService $wilayahService): int
    {
        $this->info('Mengambil data wilayah dari API...');

        try {
            $result = $wilayahService->syncFromApi();
        } catch (\RuntimeException $e) {
            // Tabel tidak diubah; form tetap memakai data terakhir.
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Selesai: {$result['provinsi']} provinsi, {$result['kota']} kota/kabupaten.");

        return self::SUCCESS;
    }
}
