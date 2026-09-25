<?php

namespace App\Notifications;

use App\Models\Loan;
use App\Models\LoanItem;
use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Email ke peminjam setiap kali peminjaman diajukan atau status-nya berubah.
 * Di-queue (dan baru dikirim setelah transaksi commit) supaya item peminjaman
 * sudah tersimpan dan kegagalan API mail tidak menggagalkan perubahan status.
 */
class LoanStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** Status saat event terjadi; model di-reload dari DB saat job jalan dan bisa sudah berubah lagi. */
    public string $status;

    public function __construct(public Loan $loan)
    {
        $this->status = (string) $loan->status;
        $this->afterCommit();
    }

    public function via(mixed $notifiable): array
    {
        $esdmUrl = config('services.esdm_mail.base_url', '');
        $esdmUser = config('services.esdm_mail.username', '');

        if ($esdmUrl !== '' && $esdmUser !== '') {
            return [EsdmMailChannel::class];
        }

        return ['mail'];
    }

    protected function subject(): string
    {
        return match ($this->status) {
            'Baru' => "Pengajuan Peminjaman {$this->loan->number} Diterima",
            default => "Status Peminjaman {$this->loan->number}: {$this->status}",
        };
    }

    protected function message(): string
    {
        return match ($this->status) {
            'Baru' => 'Pengajuan peminjaman koleksi Anda telah kami terima dan akan segera ditinjau oleh petugas.',
            'Diproses' => 'Pengajuan peminjaman Anda sedang diproses oleh petugas.',
            'Disetujui' => 'Pengajuan peminjaman Anda telah disetujui. Silakan perhatikan daftar koleksi yang disetujui di bawah ini.',
            'Ditolak' => 'Mohon maaf, pengajuan peminjaman Anda tidak dapat kami setujui.',
            'Dikembalikan' => 'Koleksi yang Anda pinjam telah kami terima kembali. Terima kasih.',
            default => "Status peminjaman Anda sekarang: {$this->status}.",
        };
    }

    /**
     * Status item yang ditampilkan di email. Status item di DB tidak ikut
     * berubah saat status peminjaman diubah (sering tetap "Diproses"),
     * jadi disesuaikan dengan status peminjaman yang sedang diinformasikan.
     */
    protected function itemStatus(LoanItem $item): string
    {
        if ($item->status === 'Ditolak' || $this->status === 'Ditolak') {
            return 'Ditolak';
        }

        return match ($this->status) {
            'Disetujui' => 'Disetujui',
            'Dikembalikan' => 'Dikembalikan',
            default => (string) $item->status,
        };
    }

    /**
     * Email Dikembalikan hanya memuat koleksi yang benar-benar dipinjam;
     * item yang ditolak tidak pernah dipinjamkan (lihat LoanItem::scopeReturnable()).
     * Email Disetujui tetap menampilkan item yang ditolak dengan status Ditolak.
     */
    protected function items(): Collection
    {
        $items = $this->loan->loadMissing('items')->items;

        return $this->status === 'Dikembalikan'
            ? $items->reject(fn (LoanItem $item) => $item->status === 'Ditolak')->values()
            : $items;
    }

    /**
     * Email Dikembalikan memakai catatan dari form pengembalian; catatan
     * peminjaman (loans.notes) milik tahap pengajuan dan tidak relevan lagi.
     */
    protected function notes(): ?string
    {
        $notes = $this->status === 'Dikembalikan'
            ? $this->loan->pengembalian()->first()?->notes
            : $this->loan->notes;

        return filled($notes) ? (string) $notes : null;
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject().' - '.config('app.name'))
            ->greeting('Halo '.($notifiable->name ?: 'Pengguna').',')
            ->line($this->message())
            ->line("Nomor Peminjaman: {$this->loan->number}")
            ->line("Status: {$this->status}");

        foreach ($this->items() as $item) {
            $mail->line("- {$item->nama_koleksi} ({$item->jumlah}) — {$this->itemStatus($item)}");
        }

        if ($notes = $this->notes()) {
            $mail->line("Catatan: {$notes}");
        }

        return $mail->action('Lihat Detail Peminjaman', route('my-loans.show', $this->loan->uuid));
    }

    public function toEsdmMail(mixed $notifiable): array
    {
        $loan = $this->loan->loadMissing('items');

        $appName = e(config('app.name', 'KaGeo'));
        $nama = e($notifiable->name ?: 'Pengguna');
        $pesan = e($this->message());
        $number = e($loan->number);
        $status = e($this->status);
        $statusColor = match ($this->status) {
            'Disetujui' => '#16a34a',
            'Ditolak' => '#dc2626',
            'Diproses' => '#d97706',
            'Baru' => '#2563eb',
            default => '#475569',
        };
        $mulai = e($loan->start_date ? Carbon::parse($loan->start_date)->format('d-m-Y') : '-');
        $selesai = e($loan->end_date ? Carbon::parse($loan->end_date)->format('d-m-Y') : '-');
        $lokasi = e($loan->lokasi_peminjaman ?: '-');
        // URL absolut: lihat catatan subpath /kageo di route().
        $url = e(route('my-loans.show', $loan->uuid));

        $rows = '';
        foreach ($this->items() as $item) {
            $itemStatus = $this->itemStatus($item);
            $itemColor = match ($itemStatus) {
                'Disetujui' => '#16a34a',
                'Ditolak' => '#dc2626',
                'Dikembalikan' => '#475569',
                default => '#d97706',
            };
            $rows .= '<tr>'
                .'<td style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px;">'.e($item->nama_koleksi).'</td>'
                .'<td style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; text-align: center;">'.e($item->jumlah).'</td>'
                .'<td style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; text-align: right; color: '.$itemColor.'; font-weight: 600;">'.e($itemStatus).'</td>'
                .'</tr>';
        }

        $itemsTable = $rows === '' ? '' : <<<HTML
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 24px;">
            <thead>
                <tr>
                    <th style="text-align: left; font-size: 12px; color: #64748b; padding-bottom: 6px; border-bottom: 2px solid #e2e8f0;">Koleksi</th>
                    <th style="text-align: center; font-size: 12px; color: #64748b; padding-bottom: 6px; border-bottom: 2px solid #e2e8f0;">Jumlah</th>
                    <th style="text-align: right; font-size: 12px; color: #64748b; padding-bottom: 6px; border-bottom: 2px solid #e2e8f0;">Status</th>
                </tr>
            </thead>
            <tbody>{$rows}</tbody>
        </table>
HTML;

        $notes = $this->notes();
        $catatan = $notes !== null
            ? '<div style="background-color: #f8fafc; border-left: 4px solid #94a3b8; padding: 12px 16px; margin-bottom: 24px; border-radius: 0 6px 6px 0;"><p style="margin: 0; font-size: 13px; color: #334155;"><strong>Catatan petugas:</strong> '.e($notes).'</p></div>'
            : '';

        $content = <<<HTML
<div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="background-color: #1e293b; padding: 24px 32px; border-bottom: 4px solid #fed100; text-align: left;">
        <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 600; letter-spacing: 0.5px;">{$appName}</h1>
    </div>

    <div style="padding: 32px; color: #334155; line-height: 1.6;">
        <h2 style="color: #0f172a; margin-top: 0; font-size: 18px; font-weight: 600;">Informasi Peminjaman Koleksi</h2>
        <p style="margin-bottom: 16px; font-size: 15px;">Halo <strong>{$nama}</strong>,</p>
        <p style="margin-bottom: 24px; font-size: 15px;">{$pesan}</p>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 14px;">
            <tr><td style="padding: 4px 0; color: #64748b; width: 40%;">Nomor Peminjaman</td><td style="padding: 4px 0; font-weight: 600;">{$number}</td></tr>
            <tr><td style="padding: 4px 0; color: #64748b;">Status</td><td style="padding: 4px 0;"><span style="display: inline-block; background-color: {$statusColor}; color: #ffffff; border-radius: 4px; padding: 2px 10px; font-size: 13px; font-weight: 600;">{$status}</span></td></tr>
            <tr><td style="padding: 4px 0; color: #64748b;">Tanggal Mulai</td><td style="padding: 4px 0;">{$mulai}</td></tr>
            <tr><td style="padding: 4px 0; color: #64748b;">Tanggal Selesai</td><td style="padding: 4px 0;">{$selesai}</td></tr>
            <tr><td style="padding: 4px 0; color: #64748b;">Lokasi Peminjaman</td><td style="padding: 4px 0;">{$lokasi}</td></tr>
        </table>

        {$itemsTable}
        {$catatan}

        <div style="text-align: center; margin: 32px 0 8px;">
            <a href="{$url}" style="display: inline-block; background-color: #1e293b; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: 600; font-size: 14px;">Lihat Detail Peminjaman</a>
        </div>
    </div>

    <div style="background-color: #f1f5f9; padding: 16px 32px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
        <p style="margin: 0;">Email ini dikirim secara otomatis oleh Sistem {$appName}, mohon tidak membalas email ini.</p>
    </div>
</div>
HTML;

        return [
            'subject' => $this->subject().' - '.$appName,
            'content' => $content,
        ];
    }
}
