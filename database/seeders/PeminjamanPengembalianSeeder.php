<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Pengembalian;
use App\Models\PengembalianItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PeminjamanPengembalianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Truncate tables to ensure a clean run
        $tables = [
            (new PengembalianItem)->getTable(),
            (new Pengembalian)->getTable(),
            (new LoanItem)->getTable(),
            (new Loan)->getTable(),
        ];

        if (DB::getDriverName() === 'pgsql') {
            $quoted = collect($tables)->map(fn ($t) => '"' . $t . '"')->implode(', ');
            DB::statement("TRUNCATE {$quoted} RESTART IDENTITY CASCADE");
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
        }

        $users = User::all();
        if ($users->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada User. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        $collections = DataKoleksi::all();
        if ($collections->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada DataKoleksi. Jalankan DataKoleksiSeeder terlebih dahulu.');
            return;
        }

        $adminUser = $users->first();
        $adminId = $adminUser->id;

        $statuses = ['Baru', 'Diproses', 'Disetujui', 'Ditolak', 'Dikembalikan'];

        $this->command->info('Seeding loans and returns dummy data...');

        for ($i = 1; $i <= 10; $i++) {
            $user = $users->random();
            $status = $statuses[($i - 1) % count($statuses)];

            $loanDate = Carbon::now()->subDays(25 - $i);
            $startDate = (clone $loanDate)->addDays(2);
            $endDate = (clone $startDate)->addDays(14);

            $loan = Loan::create([
                'user_id'    => $user->id,
                'number'     => 'LO-' . str_pad($user->id, 2, '0', STR_PAD_LEFT) . '-' . str_pad($i + 10, 6, '0', STR_PAD_LEFT),
                'deskripsi'  => 'Permohonan peminjaman koleksi dummy ke-' . $i . ' untuk penelitian analisis struktur geologi.',
                'loan_date'  => $loanDate->toDateString(),
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
                'ktp'        => 'ktp/dummy_ktp_' . $i . '.png',
                'surat'      => 'surat/dummy_surat_' . $i . '.pdf',
                'status'     => $status,
                'notes'      => $status === 'Ditolak' ? 'Dokumen permohonan kurang lengkap.' : ($status === 'Disetujui' || $status === 'Dikembalikan' ? 'Permohonan disetujui oleh kurator museum.' : 'Sedang diverifikasi.'),
                'created_by' => $user->id,
                'updated_by' => $adminId,
            ]);

            $numItems = min(rand(1, 3), $collections->count());
            $selectedCollections = $collections->random($numItems);

            $itemStatus = 'Diproses';
            if ($status === 'Disetujui' || $status === 'Dikembalikan') {
                $itemStatus = 'Disetujui';
            } elseif ($status === 'Ditolak') {
                $itemStatus = 'Ditolak';
            }

            $loanItems = [];
            foreach ($selectedCollections as $coll) {
                $loanItems[] = LoanItem::create([
                    'loan_id'      => $loan->id,
                    'koleksi_id'   => $coll->id,
                    'nama_koleksi' => substr($coll->nama_koleksi, 0, 35),
                    'jumlah'       => rand(1, 5),
                    'gambar'       => 'default.jpg',
                    'status'       => $itemStatus,
                ]);
            }

            if ($status === 'Dikembalikan') {
                $returnDate = (clone $startDate)->addDays(rand(5, 12));

                $pengembalian = Pengembalian::create([
                    'number'      => 'RT-' . str_pad($user->id, 2, '0', STR_PAD_LEFT) . '-' . str_pad($i + 10, 6, '0', STR_PAD_LEFT),
                    'loan_id'     => $loan->id,
                    'user_id'     => $user->id,
                    'loan_date'   => $loanDate->toDateString(),
                    'return_date' => $returnDate->toDateString(),
                    'surat'       => 'surat/dummy_pengembalian_' . $i . '.pdf',
                    'notes'       => 'Koleksi dikembalikan dalam kondisi lengkap dan baik.',
                    'created_by'  => $user->id,
                    'updated_by'  => $adminId,
                ]);

                foreach ($loanItems as $item) {
                    PengembalianItem::create([
                        'pengembalian_id' => $pengembalian->id,
                        'loan_item_id'    => $item->id,
                        'koleksi_id'      => $item->koleksi_id,
                        'jumlah'          => $item->jumlah,
                        'kondisi'         => 'Baik',
                    ]);
                }
            }
        }

        $this->command->info('✅ Berhasil membuat data dummy peminjaman dan pengembalian');
    }
}
