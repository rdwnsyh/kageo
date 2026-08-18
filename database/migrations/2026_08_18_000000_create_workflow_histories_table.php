<?php

use App\Models\DataKoleksi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perpindahan status workflow tiap data koleksi
 * (draft → kurator → verifikator → registrar → selesai, termasuk pengembalian).
 *
 * Data lama di-backfill dari activity_log agar timeline tetap terisi
 * untuk koleksi yang sudah ada sebelum fitur ini dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_koleksi_id')->constrained('data_koleksis')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['data_koleksi_id', 'created_at']);
        });

        $this->backfillFromActivityLog();
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_histories');
    }

    /**
     * Susun ulang riwayat workflow dari activity_log (spatie) untuk data yang sudah ada.
     */
    private function backfillFromActivityLog(): void
    {
        if (! Schema::hasTable('activity_log')) {
            return;
        }

        $returnStatuses = [
            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
        ];

        DB::table('data_koleksis')
            ->select('id', 'workflow_status', 'created_by', 'updated_by', 'created_at', 'updated_at')
            ->orderBy('id')
            ->chunkById(200, function ($records) use ($returnStatuses) {
                $rows = [];

                foreach ($records as $record) {
                    $activities = DB::table('activity_log')
                        ->where('subject_type', DataKoleksi::class)
                        ->where('subject_id', $record->id)
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->get(['event', 'causer_id', 'properties', 'created_at']);

                    $lastStatus = null;
                    $hasEntry = false;

                    foreach ($activities as $activity) {
                        $props = json_decode($activity->properties ?? '{}', true) ?: [];
                        $new = $props['attributes']['workflow_status'] ?? null;
                        $old = $props['old']['workflow_status'] ?? null;

                        if ($activity->event === 'created') {
                            $new ??= DataKoleksi::WORKFLOW_DRAFT;
                            $old = null;
                        }

                        if ($new === null || $new === $lastStatus || ($hasEntry && $new === $old)) {
                            continue;
                        }

                        $rows[] = [
                            'data_koleksi_id' => $record->id,
                            'from_status'     => $hasEntry ? ($old ?? $lastStatus) : null,
                            'to_status'       => $new,
                            'user_id'         => $activity->causer_id,
                            'catatan'         => in_array($new, $returnStatuses, true)
                                ? ($props['attributes']['catatan_return'] ?? null)
                                : null,
                            'created_at'      => $activity->created_at,
                            'updated_at'      => $activity->created_at,
                        ];

                        $lastStatus = $new;
                        $hasEntry = true;
                    }

                    // Belum ada jejak sama sekali → buat entri awal dari kolom blameable.
                    if (! $hasEntry) {
                        $rows[] = [
                            'data_koleksi_id' => $record->id,
                            'from_status'     => null,
                            'to_status'       => DataKoleksi::WORKFLOW_DRAFT,
                            'user_id'         => $record->created_by,
                            'catatan'         => null,
                            'created_at'      => $record->created_at,
                            'updated_at'      => $record->created_at,
                        ];
                        $lastStatus = DataKoleksi::WORKFLOW_DRAFT;
                    }

                    // Status terakhir di activity_log tidak sama dengan kondisi sekarang
                    // (mis. diubah lewat query/seed) → tutup dengan entri sinkronisasi.
                    $current = $record->workflow_status ?: DataKoleksi::WORKFLOW_DRAFT;
                    if ($current !== $lastStatus) {
                        $rows[] = [
                            'data_koleksi_id' => $record->id,
                            'from_status'     => $lastStatus,
                            'to_status'       => $current,
                            'user_id'         => $record->updated_by,
                            'catatan'         => null,
                            'created_at'      => $record->updated_at ?? $record->created_at,
                            'updated_at'      => $record->updated_at ?? $record->created_at,
                        ];
                    }
                }

                if ($rows !== []) {
                    DB::table('workflow_histories')->insert($rows);
                }
            });
    }
};
