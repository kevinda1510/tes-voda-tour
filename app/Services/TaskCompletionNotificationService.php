<?php

namespace App\Services;

use App\Jobs\SendTaskCompletedWhatsApp;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppNotificationLog;
use Illuminate\Support\Str;

class TaskCompletionNotificationService
{
    public function queueIfEligible(Task $task, User $actor, string $previousStatus): void
    {
        if (
            $previousStatus === 'Selesai'
            || $task->status !== 'Selesai'
            || $task->progress_percent !== 100
            || ! $actor->isStaff()
            || ! $task->assignees()->whereKey($actor->id)->exists()
        ) {
            return;
        }

        $completedAt = $task->completed_at?->copy()->timezone(config('app.timezone')) ?? now();
        $message = implode("\n", [
            'Halo Owner,',
            '',
            'Ada pembaruan penyelesaian tugas!',
            '',
            'Detail Tugas:',
            '',
            '- Kode Tugas: '.$task->task_code,
            '- Nama Tugas: '.$task->title,
            '- Karyawan: '.$actor->name,
            '- Status: Selesai',
            '- Waktu Selesai: '.$completedAt->format('d-m-Y H:i'),
            '',
            'Tugas tersebut telah berhasil diselesaikan oleh karyawan.',
            '',
            'Pesan ini dikirim otomatis oleh sistem manajemen tugas harian.',
        ]);

        $notification = WhatsAppNotificationLog::query()->create([
            'task_id' => $task->id,
            'user_id' => $actor->id,
            'recipient' => config('services.fonnte.owner_whatsapp'),
            'message' => $message,
            'status' => 'pending',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        SendTaskCompletedWhatsApp::dispatch($notification->id)->afterCommit();
    }
}
