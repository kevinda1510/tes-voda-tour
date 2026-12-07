<?php

namespace App\Services;

use App\Jobs\SendTaskCompletedWhatsApp;
use App\Models\CompanySetting;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppNotificationLog;
use Illuminate\Support\Str;

class TaskCompletionNotificationService
{
    public function queueIfEligible(Task $task, User $actor, string $previousStatus): ?string
    {
        if (
            $previousStatus === 'Selesai'
            || $task->status !== 'Selesai'
            || $task->progress_percent !== 100
            || ! $actor->isStaff()
            || ! $task->assignees()
                ->whereKey($actor->id)
                ->wherePivot('is_primary', true)
                ->exists()
        ) {
            return null;
        }

        $recipient = trim((string) CompanySetting::getValue('owner_whatsapp', ''));
        if (preg_match('/^[1-9][0-9]{7,14}$/D', $recipient) !== 1) {
            return 'Nomor WhatsApp Owner belum diatur dengan format internasional yang benar.';
        }

        if (trim((string) config('services.fonnte.token', '')) === '') {
            return 'FONNTE_TOKEN belum dikonfigurasi. Laporan WhatsApp belum dikirim.';
        }

        $completedAt = $task->completed_at?->copy()->timezone(config('app.timezone')) ?? now();
        $message = implode("\n", [
            'Halo Owner,',
            '',
            'Saya ingin melaporkan bahwa tugas saya sudah selesai.',
            '',
            'Informasi Pekerjaan:',
            '',
            '- Nama Karyawan: '.$actor->name,
            '- Nama Tugas: '.$task->title,
            '- Deskripsi Tugas: '.($task->description ?: '-'),
            '- Tanggal: '.$completedAt->format('d-m-Y'),
            '- Jam Selesai: '.$completedAt->format('H:i'),
            '- Status: SELESAI',
            'Mohon diperiksa. Terima kasih.',
        ]);

        $notification = WhatsAppNotificationLog::query()->create([
            'task_id' => $task->id,
            'user_id' => $actor->id,
            'recipient' => $recipient,
            'message' => $message,
            'status' => 'pending',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        SendTaskCompletedWhatsApp::dispatch($notification->id)->afterCommit();

        return null;
    }
}
