<?php

namespace Tests\Feature;

use App\Jobs\SendTaskCompletedWhatsApp;
use App\Models\CompanySetting;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppNotificationLog;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskCompletionWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private int $taskSequence = 0;

    public function test_completing_a_task_queues_an_automatic_whatsapp_report(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Sedang Diproses');
        CompanySetting::setValue('owner_whatsapp', '6281234567890');
        config([
            'app.timezone' => 'Asia/Jakarta',
            'services.fonnte.token' => 'test-token',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 7, 13, 15, 0, 'Asia/Jakarta'));
        Queue::fake([SendTaskCompletedWhatsApp::class]);
        Http::preventStrayRequests();

        $response = $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai']);

        $response->assertRedirect()
            ->assertSessionHas('success', 'Status diperbarui. Laporan WhatsApp masuk antrean pengiriman otomatis.');
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'Selesai',
            'progress_percent' => 100,
        ]);
        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'task_id' => $task->id,
            'user_id' => $staff->id,
            'recipient' => '6281234567890',
            'message' => implode("\n", [
                'Halo Owner,',
                '',
                'Saya ingin melaporkan bahwa tugas saya sudah selesai.',
                '',
                'Informasi Pekerjaan:',
                '',
                '- Nama Karyawan: '.$staff->name,
                '- Nama Tugas: '.$task->title,
                '- Deskripsi Tugas: Menyiapkan dokumen',
                '- Tanggal: 07-12-2026',
                '- Jam Selesai: 13:15',
                '- Status: SELESAI',
                'Mohon diperiksa. Terima kasih.',
            ]),
            'status' => 'pending',
        ]);
        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 1);
        Http::assertNothingSent();
    }

    public function test_repeating_completed_status_does_not_queue_another_report(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Sedang Diproses');
        CompanySetting::setValue('owner_whatsapp', '6281234567890');
        config(['services.fonnte.token' => 'test-token']);
        Queue::fake([SendTaskCompletedWhatsApp::class]);

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect();
        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_notification_logs', 1);
        Queue::assertPushed(SendTaskCompletedWhatsApp::class, 1);
    }

    public function test_completion_warns_when_owner_number_is_not_configured(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Sedang Diproses');
        config(['services.fonnte.token' => 'test-token']);
        Queue::fake([SendTaskCompletedWhatsApp::class]);

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect()
            ->assertSessionHas('warning', 'Nomor WhatsApp Owner belum diatur dengan format internasional yang benar.');

        $this->assertDatabaseMissing('whatsapp_notification_logs', ['task_id' => $task->id]);
        Queue::assertNothingPushed();
    }

    public function test_completion_warns_when_fonnte_token_is_not_configured(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Sedang Diproses');
        CompanySetting::setValue('owner_whatsapp', '6281234567890');
        config(['services.fonnte.token' => '']);
        Queue::fake([SendTaskCompletedWhatsApp::class]);

        $this->actingAs($staff)
            ->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect()
            ->assertSessionHas('warning', 'FONNTE_TOKEN belum dikonfigurasi. Laporan WhatsApp belum dikirim.');

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('FONNTE_TOKEN belum dikonfigurasi. Laporan WhatsApp belum dikirim.');
        $this->assertDatabaseMissing('whatsapp_notification_logs', ['task_id' => $task->id]);
        Queue::assertNothingPushed();
    }

    public function test_queued_report_is_sent_through_fonnte_and_marked_sent(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Selesai');
        $notification = $this->createNotification($task, $staff);
        config(['services.fonnte.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success']),
        ]);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $notification->id,
            'status' => 'sent',
            'error_message' => null,
        ]);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-token')
            && $request['target'] === '6281234567890'
            && $request['message'] === 'Laporan otomatis');
    }

    public function test_fonnte_rejection_marks_report_failed_without_exposing_token(): void
    {
        $staff = $this->createStaff();
        $task = $this->createTask($staff, 'Selesai');
        $notification = $this->createNotification($task, $staff);
        config(['services.fonnte.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'detail' => 'Invalid token test-token',
            ], 401),
        ]);

        (new SendTaskCompletedWhatsApp($notification->id))->handle(app(WhatsAppService::class));

        $notification->refresh();
        $this->assertSame('failed', $notification->status);
        $this->assertSame('Fonnte mengembalikan HTTP 401.', $notification->error_message);
        $this->assertStringNotContainsString('test-token', (string) $notification->response);
    }

    public function test_employee_task_page_explains_automatic_reporting_without_manual_button(): void
    {
        $staff = $this->createStaff();
        $this->createTask($staff, 'Sedang Diproses');

        $this->actingAs($staff)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Laporkan ke Owner')
            ->assertSee('laporan pekerjaan akan dikirim otomatis');
    }

    public function test_admin_can_save_owner_number_in_international_digit_format(): void
    {
        $owner = $this->createAdmin();

        $this->actingAs($owner)
            ->put(route('settings.profile'), $this->profilePayload('6281234567890'))
            ->assertRedirect();

        $this->assertDatabaseHas('company_settings', [
            'key' => 'owner_whatsapp',
            'value' => '6281234567890',
        ]);
    }

    public function test_admin_cannot_save_owner_number_with_plus_sign_or_separators(): void
    {
        $owner = $this->createAdmin();

        $this->actingAs($owner)
            ->put(route('settings.profile'), $this->profilePayload('+62 812-3456-7890'))
            ->assertSessionHasErrors('owner_whatsapp');

        $this->assertDatabaseMissing('company_settings', [
            'key' => 'owner_whatsapp',
        ]);
    }

    public function test_employee_only_sees_and_updates_their_primary_assigned_tasks(): void
    {
        $staff = $this->createStaff();
        $otherStaff = $this->createStaff();
        $this->createTask($staff, 'Sedang Diproses', title: 'Tugas pribadi');
        $otherTask = $this->createTask($otherStaff, 'Sedang Diproses', title: 'Tugas rekan');
        $otherTask->assignees()->attach($staff->id, ['is_primary' => false]);

        $this->actingAs($staff)
            ->get(route('tasks.index', ['tab' => 'all']))
            ->assertOk()
            ->assertSee('Tugas pribadi')
            ->assertDontSee('Tugas rekan');

        $this->actingAs($staff)
            ->patch(route('tasks.status', $otherTask), ['status' => 'Selesai'])
            ->assertForbidden();

        $this->actingAs($staff)
            ->getJson(route('workspace.search', ['q' => 'Tugas rekan']))
            ->assertOk()
            ->assertJsonMissing(['title' => 'Tugas rekan']);
    }

    public function test_employee_dashboard_loads_with_primary_task_scope(): void
    {
        $staff = $this->createStaff();
        $this->createTask($staff, 'Sedang Diproses');

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_employee_cannot_attach_another_employees_task_to_a_daily_report(): void
    {
        $staff = $this->createStaff();
        $otherStaff = $this->createStaff();
        $otherTask = $this->createTask($otherStaff, 'Sedang Diproses');

        $this->actingAs($staff)
            ->post(route('daily-reports.store'), [
                'task_id' => $otherTask->id,
                'report_date' => '2026-12-07',
                'task_type' => 'By Request',
                'description' => 'Laporan untuk tugas rekan',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('daily_reports', [
            'user_id' => $staff->id,
            'task_id' => $otherTask->id,
        ]);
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

    private function createTask(User $assignee, string $status, ?string $title = null): Task
    {
        $this->taskSequence++;
        $task = Task::query()->create([
            'task_code' => 'TSK-WA-'.str_pad((string) $this->taskSequence, 3, '0', STR_PAD_LEFT),
            'title' => $title ?? 'Tugas uji '.$this->taskSequence,
            'description' => 'Menyiapkan dokumen',
            'priority' => 'Sedang',
            'status' => $status,
            'progress_percent' => $status === 'Selesai' ? 100 : 25,
            'completed_at' => $status === 'Selesai' ? now() : null,
            'accepted_at' => now(),
            'created_by' => $assignee->id,
        ]);

        $task->assignees()->attach($assignee->id, ['is_primary' => true]);

        return $task;
    }

    private function createNotification(Task $task, User $staff): WhatsAppNotificationLog
    {
        return WhatsAppNotificationLog::query()->create([
            'task_id' => $task->id,
            'user_id' => $staff->id,
            'recipient' => '6281234567890',
            'message' => 'Laporan otomatis',
            'status' => 'pending',
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function profilePayload(string $ownerWhatsapp): array
    {
        return [
            'company_name' => 'Voda Trip',
            'company_website' => '',
            'company_email' => '',
            'company_industry' => 'Tour & Travel',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd M Y',
            'language' => 'id',
            'owner_whatsapp' => $ownerWhatsapp,
        ];
    }
}
