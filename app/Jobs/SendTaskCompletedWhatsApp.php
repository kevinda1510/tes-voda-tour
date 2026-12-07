<?php

namespace App\Jobs;

use App\Models\WhatsAppNotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTaskCompletedWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 20;

    public function __construct(public readonly int $notificationLogId) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $notification = WhatsAppNotificationLog::query()->find($this->notificationLogId);
        if (! $notification || $notification->status !== 'pending') {
            return;
        }

        $claimed = WhatsAppNotificationLog::query()
            ->whereKey($this->notificationLogId)
            ->where('status', 'pending')
            ->update([
                'status' => 'sending',
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            return;
        }

        $result = $whatsAppService->send(
            (string) $notification->recipient,
            $notification->message
        );

        $notification->forceFill([
            'status' => $result['successful'] ? 'sent' : 'failed',
            'response' => $result['response'],
            'error_message' => $result['error'],
            'sent_at' => $result['successful'] ? now() : null,
        ])->save();

        if (! $result['successful']) {
            Log::warning('Fonnte task completion notification failed.', [
                'notification_log_id' => $notification->id,
                'error' => $result['error'],
            ]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        WhatsAppNotificationLog::query()
            ->whereKey($this->notificationLogId)
            ->whereIn('status', ['pending', 'sending'])
            ->update([
                'status' => 'failed',
                'error_message' => 'Antrian notifikasi WhatsApp gagal diproses.',
                'updated_at' => now(),
            ]);

        Log::error('Fonnte task completion queue job failed.', [
            'notification_log_id' => $this->notificationLogId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
