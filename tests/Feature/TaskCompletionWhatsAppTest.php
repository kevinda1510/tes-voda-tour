<?php

namespace Tests\Feature;

use App\Jobs\SendTaskCompletedWhatsApp;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppNotificationLog;
use App\Services\TaskCompletionNotificationService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TaskCompletionWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private int $taskSequence = 0;

    public function test_task_index_prompts_for_confirmation_before_completion(): void
    {
        $staff = $this->createStaff();
        $this->createTask($staff, 'Sedang Diproses');

        $this->actingAs($staff)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Apakah Anda yakin tugas ini telah selesai?')
            ->assertSee('Ya, tugas telah selesai');
    }

    public function test_completion_notification_uses_jakarta_local_time(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config(['services.fonnte.owner_whatsapp' => '6281234567890']);
        $this->travelTo(Carbon::create(2026, 12, 7, 13, 15, 0, 'Asia/Jakarta'));

        $notification = $this->queueCompletion($staff);

        $this->assertStringContainsString('- Waktu Selesai: 07-12-2026 13:15', $notification->message);
    }

    public function test_assigned_staff_completion_dispatches_for_both_open_statuses(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config([
            'services.fonnte.token' => 'test-token',
            'services.fonnte.owner_whatsapp' => '6281234567890',
        ]);

        foreach (['Belum Diproses', 'Sedang Diproses'] as $status) {
            $task = $this->createTask($staff, $status);

            $this->actingAs($staff)
                ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
                ->assertRedirect();

            $this->assertDatabaseHas('whatsapp_notification_logs', [
                'task_id' => $task->id,
                'user_id' => $staff->id,
                'recipient' => '6281234567890',
                'status' => 'pending',
            ]);
            $this->assertDatabaseHas('tasks', [
                'id' => $task->id,
                'status' => 'Selesai',
                'progress_percent' => 100,
            ]);
        }

        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 2);
    }

    public function test_task_completion_below_100_percent_does_not_queue_a_notification(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Selesai');
        $task->update(['progress_percent' => 99]);
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();

        app(TaskCompletionNotificationService::class)
            ->queueIfEligible($task, $staff, 'Sedang Diproses');

        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
        Queue::assertNothingPushed();
    }

    public function test_staff_must_accept_an_assigned_task_before_completion_notification_is_queued(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Belum Diproses', accepted: false);
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config(['services.fonnte.owner_whatsapp' => '6281234567890']);

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertForbidden();

        $this->assertDatabaseCount('whatsapp_notification_logs', 0);

        $this->actingAs($staff)
            ->post(route('tasks.accept', $task))
            ->assertRedirect();

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_notification_logs', 1);
        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 1);
    }

    public function test_owner_task_creation_and_edit_do_not_dispatch_completion_notification(): void
    {
        $owner = $this->createAdmin();
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->post(route('tasks.store'), [
                'title' => 'Tugas selesai saat dibuat',
                'pic_id' => $staff->id,
                'due_date' => null,
                'status' => 'Selesai',
            ])
            ->assertRedirect();

        $createdTask = Task::query()->where('title', 'Tugas selesai saat dibuat')->firstOrFail();
        $this->assertSame('Belum Diproses', $createdTask->status);

        $completedTask = $this->createTask($staff, 'Selesai');

        $this->actingAs($owner)
            ->put(route('tasks.update', $completedTask), [
                'title' => 'Tugas selesai diperbarui',
                'description' => null,
                'pic_id' => $staff->id,
                'priority' => 'Sedang',
                'due_date' => null,
                'notes' => 'Catatan Owner',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
        Queue::assertNothingPushed();
    }

    public function test_repeated_completion_request_dispatches_only_one_notification(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Belum Diproses');
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config(['services.fonnte.owner_whatsapp' => '6281234567890']);

        $this->actingAs($staff)->patch(route('tasks.status', $task), ['status' => 'Selesai'])->assertRedirect();
        $this->actingAs($staff)->patch(route('tasks.status', $task), ['status' => 'Selesai'])->assertRedirect();

        $this->assertDatabaseCount('whatsapp_notification_logs', 1);
        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 1);
    }

    public function test_recompletion_after_reopening_creates_a_new_notification_for_the_new_transition(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Belum Diproses');
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config(['services.fonnte.owner_whatsapp' => '6281234567890']);

        $this->actingAs($staff)->patch(route('tasks.status', $task), ['status' => 'Selesai'])->assertRedirect();
        $this->actingAs($staff)->patch(route('tasks.status', $task), ['status' => 'Sedang Diproses'])->assertRedirect();
        $this->actingAs($staff)->patch(route('tasks.status', $task), ['status' => 'Selesai'])->assertRedirect();

        $this->assertDatabaseCount('whatsapp_notification_logs', 2);
        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 2);
    }

    public function test_unassigned_staff_cannot_complete_a_task_or_dispatch_notification(): void
    {
        $assignedStaff = $this->createStaff();
        $otherStaff = $this->createStaff();
        $task = $this->createTask($assignedStaff, 'Sedang Diproses');
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();

        $this->actingAs($otherStaff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertForbidden();

        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
        Queue::assertNothingPushed();
    }

    public function test_successful_fonnte_response_marks_log_sent_and_duplicate_job_does_not_resend(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'detail' => 'success! message in queue',
            ]),
        ]);
        config([
            'services.fonnte.token' => 'test-token',
            'services.fonnte.owner_whatsapp' => '6281234567890',
        ]);
        $notification = $this->queueCompletion($staff);

        $job = new SendTaskCompletedWhatsApp($notification->id);
        $job->handle(app(WhatsAppService::class));
        $job->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'sent',
        ]);
        $this->assertNotNull($notification->fresh()->sent_at);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-token')
            && $request['target'] === '6281234567890'
            && $request['message'] === $notification->message);
        Http::assertSentCount(1);
    }

    public function test_fonnte_rejection_marks_log_failed_and_redacts_token(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'detail' => 'invalid token test-token',
            ], 401),
        ]);
        config([
            'services.fonnte.token' => 'test-token',
            'services.fonnte.owner_whatsapp' => '6281234567890',
        ]);
        $notification = $this->queueCompletion($staff);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'failed',
            'error_message' => 'Fonnte mengembalikan HTTP 401.',
        ]);
        $this->assertStringNotContainsString('test-token', (string) $notification->fresh()->response);
        Http::assertSentCount(1);
    }

    public function test_fonnte_timeout_marks_log_failed_without_exposing_credentials(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::failedConnection(),
        ]);
        config([
            'services.fonnte.token' => 'test-token',
            'services.fonnte.owner_whatsapp' => '6281234567890',
        ]);
        $notification = $this->queueCompletion($staff);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'failed',
            'error_message' => 'Koneksi ke layanan WhatsApp gagal atau timeout.',
        ]);
        $this->assertStringNotContainsString('test-token', (string) $notification->fresh()->response);
    }

    public function test_missing_fonnte_token_marks_log_failed_without_making_a_request(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        config([
            'services.fonnte.token' => '',
            'services.fonnte.owner_whatsapp' => '6281234567890',
        ]);
        $notification = $this->queueCompletion($staff);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'failed',
            'error_message' => 'FONNTE_TOKEN belum dikonfigurasi.',
        ]);
        Http::assertNothingSent();
    }

    public function test_invalid_owner_whatsapp_number_marks_log_failed_without_making_a_request(): void
    {
        $staff = $this->createStaff();
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();
        Http::fake();
        config([
            'services.fonnte.token' => 'test-token',
            'services.fonnte.owner_whatsapp' => '081234567890',
        ]);
        $notification = $this->queueCompletion($staff);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'failed',
            'error_message' => 'Nomor WhatsApp Owner harus memakai format internasional 62.',
        ]);
        Http::assertNothingSent();
    }

    private function createStaff(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'staff'],
            ['name' => 'Karyawan']
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createAdmin(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Owner']
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createTask(User $assignee, string $status, bool $accepted = true): Task
    {
        $this->taskSequence++;
        $task = Task::query()->create([
            'task_code' => 'TSK-WA-'.str_pad((string) $this->taskSequence, 3, '0', STR_PAD_LEFT),
            'title' => 'Tugas uji '.$this->taskSequence,
            'priority' => 'Sedang',
            'status' => $status,
            'progress_percent' => $status === 'Selesai' ? 100 : 25,
            'completed_at' => $status === 'Selesai' ? now() : null,
            'accepted_at' => $accepted ? now() : null,
            'created_by' => $assignee->id,
        ]);

        $task->assignees()->attach($assignee->id, ['is_primary' => true]);

        return $task;
    }

    private function queueCompletion(User $staff): WhatsAppNotificationLog
    {
        $task = $this->createTask($staff, 'Sedang Diproses');

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect();

        return WhatsAppNotificationLog::query()
            ->where('task_id', $task->id)
            ->firstOrFail();
    }
}
