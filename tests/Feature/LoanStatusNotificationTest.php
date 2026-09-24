<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\User;
use App\Notifications\LoanStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoanStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeLoan(User $borrower, string $status = 'Baru'): Loan
    {
        return Loan::create([
            'user_id' => $borrower->id,
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Lab ITB',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => $status,
        ]);
    }

    public function test_peminjam_dapat_email_saat_pengajuan_dibuat(): void
    {
        Notification::fake();
        $borrower = User::factory()->create();

        $loan = $this->makeLoan($borrower);

        Notification::assertSentTo($borrower, LoanStatusNotification::class,
            fn (LoanStatusNotification $n) => $n->loan->is($loan) && $n->status === 'Baru');
    }

    public function test_peminjam_dapat_email_setiap_status_berubah(): void
    {
        $borrower = User::factory()->create();
        $loan = $this->makeLoan($borrower);
        Notification::fake();

        $loan->update(['status' => 'Diproses']);
        $loan->update(['status' => 'Disetujui']);

        $statuses = Notification::sent($borrower, LoanStatusNotification::class)->pluck('status')->all();
        $this->assertSame(['Diproses', 'Disetujui'], $statuses);
    }

    public function test_tidak_ada_email_kalau_status_tidak_berubah(): void
    {
        $borrower = User::factory()->create();
        $loan = $this->makeLoan($borrower);
        Notification::fake();

        $loan->update(['notes' => 'Catatan baru']);

        Notification::assertNothingSent();
    }

    public function test_isi_email_memuat_nomor_status_dan_catatan(): void
    {
        $borrower = User::factory()->create(['name' => 'Budi']);
        $loan = $this->makeLoan($borrower);
        $loan->update(['notes' => 'Surat <b>tidak</b> lengkap']);

        $mail = (new LoanStatusNotification($loan->fresh()->forceFill(['status' => 'Ditolak'])))->toEsdmMail($borrower);

        $this->assertStringContainsString("Status Peminjaman {$loan->number}: Ditolak", $mail['subject']);
        $this->assertStringContainsString('Budi', $mail['content']);
        $this->assertStringContainsString('Surat &lt;b&gt;tidak&lt;/b&gt; lengkap', $mail['content']);
        $this->assertStringContainsString(route('my-loans.show', $loan->id), $mail['content']);
    }
}
