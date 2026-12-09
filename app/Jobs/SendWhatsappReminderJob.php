<?php

namespace App\Jobs;

use App\Models\chemical___move;
use App\Services\WhatsappService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsappReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maksimal retry jika gagal.
     */
    public int $tries = 3;

    /**
     * Jeda retry (detik).
     */
    public int $backoff = 60;

    public function __construct(
        public int $chemicalId
    ) {
    }

    public function handle(WhatsappService $whatsappService): void
    {
        $chemical = chemical___move::find($this->chemicalId);

        if (! $chemical) {
            Log::warning("WA Reminder gagal: Chemical {$this->chemicalId} tidak ditemukan.");
            return;
        }

        // Sudah selesai digunakan
        if ($chemical->status === 'Done') {
            Log::info("WA Reminder dibatalkan: Chemical {$chemical->id} sudah Done.");
            return;
        }

        // Sudah pernah dikirim
        if ($chemical->reminder_sent_at) {
            Log::info("WA Reminder dibatalkan: Chemical {$chemical->id} sudah pernah dikirim.");
            return;
        }

        // Sudah expired
        if ($chemical->expired_at && $chemical->expired_at->isPast()) {
            Log::info("WA Reminder dibatalkan: Chemical {$chemical->id} sudah expired.");
            return;
        }

        $message = sprintf(
            "⚠️ *POTLIFE WARNING*\n\n" .
            "Line : %s\n" .
            "Chemical : %s\n" .
            "Lot Number : %s\n\n" .
            "Potlife akan EXPIRED dalam waktu 20 menit lagi.\n" .
            "Segera habiskan sisa Chemical di teko.",
            $chemical->line,
            $chemical->code_chemical,
            $chemical->lot_number
        );

        $lineText = (string) $chemical->line;
        if (str_contains($lineText, 'LINE')) {
            $eventKey = 'potlife_stockfit';
        } elseif (str_contains($lineText, 'B1')) {
            $eventKey = 'potlife_b1';
        } elseif (str_contains($lineText, 'B2')) {
            $eventKey = 'potlife_b2';
        } else {
            $eventKey = 'potlife_general';
        }

        $sent = $whatsappService->sendEventMessage($eventKey, $message, [
            'chemical_id' => $chemical->id,
            'line' => $chemical->line,
            'code_chemical' => $chemical->code_chemical,
            'lot_number' => $chemical->lot_number,
        ]);

        if (! $sent) {
            throw new \RuntimeException("Gagal mengirim WA Potlife Reminder ({$eventKey}) untuk Chemical ID {$chemical->id}.");
        }

        $chemical->update([
            'reminder_sent_at' => now(),
        ]);

        Log::info("WA Potlife Reminder berhasil dikirim ({$eventKey}). Chemical ID: {$chemical->id}");
    }

    /**
     * Dipanggil jika semua retry gagal.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error(
            "WA Reminder Chemical {$this->chemicalId} gagal setelah {$this->tries} percobaan. Error: {$exception->getMessage()}"
        );
    }
}
