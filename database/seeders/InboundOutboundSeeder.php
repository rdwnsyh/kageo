<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\Inbound;
use App\Models\InboundItem;
use App\Models\Outbound;
use App\Models\OutboundItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InboundOutboundSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $user = $users->first();
        $userId = $user ? $user->id : 1;

        $collections = DataKoleksi::all();
        if ($collections->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada DataKoleksi. Jalankan DataKoleksiSeeder terlebih dahulu.');
            return;
        }

        $asalOptions = ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi', 'Peminjaman'];
        $tujuanOptions = ['dipinjam', 'dipamerkan', 'observasi'];

        // 1. Inbounds & InboundItems
        for ($i = 1; $i <= 5; $i++) {
            $inbound = Inbound::create([
                'user_id'         => $userId,
                'number'          => 'INB-' . date('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'notes'           => 'Penerimaan koleksi baru batch ke-' . $i . ' dari tim ekspedisi geologi.',
                'tanggal_inbound' => Carbon::now()->subDays(30 - ($i * 5))->toDateString(),
                'surat'           => 'surat/inbound_doc_' . $i . '.pdf',
                'asal_koleksi'    => $asalOptions[($i - 1) % count($asalOptions)],
                'created_by'      => $userId,
                'updated_by'      => $userId,
            ]);

            $selectedCollections = $collections->skip(($i - 1) * 2)->take(2);
            foreach ($selectedCollections as $coll) {
                InboundItem::create([
                    'inbound_id'   => $inbound->id,
                    'koleksi_id'   => $coll->id,
                    'nama_koleksi' => substr($coll->nama_koleksi, 0, 35),
                    'jumlah'       => rand(1, 10),
                ]);
            }
        }

        // 2. Outbounds & OutboundItems
        for ($j = 1; $j <= 5; $j++) {
            $outbound = Outbound::create([
                'user_id'          => $userId,
                'number'           => 'OUT-' . date('Ymd') . '-' . str_pad($j, 4, '0', STR_PAD_LEFT),
                'notes'            => 'Pengeluaran koleksi ke-' . $j . ' untuk keperluan pameran/penelitian luar.',
                'tanggal_outbound' => Carbon::now()->subDays(20 - ($j * 3))->toDateString(),
                'surat'            => 'surat/outbound_doc_' . $j . '.pdf',
                'tujuan'           => $tujuanOptions[($j - 1) % count($tujuanOptions)],
                'created_by'       => $userId,
                'updated_by'       => $userId,
            ]);

            $selectedCollections = $collections->skip(($j - 1) * 2)->take(2);
            foreach ($selectedCollections as $coll) {
                OutboundItem::create([
                    'outbound_id'  => $outbound->id,
                    'koleksi_id'   => $coll->id,
                    'nama_koleksi' => substr($coll->nama_koleksi, 0, 35),
                    'jumlah'       => rand(1, 5),
                ]);
            }
        }

        $this->command->info('✅ Berhasil membuat data dummy Inbound dan Outbound beserta item-itemnya');
    }
}
