<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Pengembalian;
use App\Models\PengembalianItem;
use App\Models\User;
use App\Models\DataKoleksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PeminjamanPengembalianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Truncate tables to ensure a clean run (portable MySQL <-> PostgreSQL)
        $tables = [
            (new PengembalianItem)->getTable(),
            (new Pengembalian)->getTable(),
            (new LoanItem)->getTable(),
            (new Loan)->getTable(),
        ];

        if (DB::getDriverName() === 'pgsql') {
            // Satu statement TRUNCATE ... CASCADE menangani foreign key sekaligus.
            $quoted = collect($tables)->map(fn ($t) => '"' . $t . '"')->implode(', ');
            DB::statement("TRUNCATE {$quoted} RESTART IDENTITY CASCADE");
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
        }

        $users = User::whereIn('id', [7, 10, 2])->get();
        if ($users->isEmpty()) {
            $users = User::limit(3)->get();
        }

        $collections = DataKoleksi::limit(15)->get();
        if ($collections->isEmpty()) {
            echo "No collections found. Run import/seeder first.\n";
            return;
        }

        $statuses = ['Baru', 'Diproses', 'Disetujui', 'Ditolak', 'Dikembalikan'];

        echo "Seeding loans and returns dummy data...\n";

        for ($i = 1; $i <= 10; $i++) {
            $user = $users->random();
            $status = $statuses[($i - 1) % count($statuses)]; // Even distribution of statuses
            
            $loanDate = Carbon::now()->subDays(20 - $i);
            $startDate = (clone $loanDate)->addDays(2);
            $endDate = (clone $startDate)->addDays(14);

            $loan = Loan::create([
                'user_id' => $user->id,
                'number' => 'LO-' . $user->id . '-' . str_pad($i + 10, 6, '0', STR_PAD_LEFT),
                'deskripsi' => 'Permohonan peminjaman koleksi dummy ke-' . $i . ' untuk keperluan penelitian geologi.',
                'loan_date' => $loanDate->toDateString(),
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'ktp' => 'ktp/dummy_ktp_' . $i . '.png',
                'surat' => 'surat/dummy_surat_' . $i . '.pdf',
                'status' => $status,
                'notes' => $status === 'Ditolak' ? 'Dokumen persyaratan kurang lengkap.' : ($status === 'Disetujui' || $status === 'Dikembalikan' ? 'Peminjaman disetujui petugas.' : null),
            ]);

            // Add 1 to 3 items
            $numItems = rand(1, 3);
            $selectedCollections = $collections->random($numItems);

            // Determine item status based on loan status
            $itemStatus = 'Diproses';
            if ($status === 'Disetujui' || $status === 'Dikembalikan') {
                $itemStatus = 'Disetujui';
            } elseif ($status === 'Ditolak') {
                $itemStatus = 'Ditolak';
            }

            $loanItems = [];
            foreach ($selectedCollections as $coll) {
                $loanItems[] = LoanItem::create([
                    'loan_id' => $loan->id,
                    'koleksi_id' => $coll->id,
                    'nama_koleksi' => $coll->nama_koleksi,
                    'jumlah' => rand(1, 5),
                    'gambar' => 'default.jpg',
                    'status' => $itemStatus,
                ]);
            }

            // If status is Dikembalikan, create the Return (Pengembalian) records
            if ($status === 'Dikembalikan') {
                $returnDate = (clone $startDate)->addDays(rand(5, 12));
                
                $pengembalian = Pengembalian::create([
                    'number' => 'RT-' . $user->id . '-' . str_pad($i + 10, 6, '0', STR_PAD_LEFT),
                    'loan_id' => $loan->id,
                    'user_id' => $user->id,
                    'loan_date' => $loanDate->toDateString(),
                    'return_date' => $returnDate->toDateString(),
                    'surat' => 'surat/dummy_pengembalian_' . $i . '.pdf',
                    'notes' => 'Koleksi dikembalikan dalam kondisi lengkap dan baik.',
                ]);

                foreach ($loanItems as $item) {
                    PengembalianItem::create([
                        'pengembalian_id' => $pengembalian->id,
                        'loan_item_id' => $item->id,
                        'koleksi_id' => $item->koleksi_id,
                        'jumlah' => $item->jumlah,
                        'kondisi' => 'Baik',
                    ]);
                }
            }
        }

        echo "Dummy data seeding completed successfully!\n";
    }
}
