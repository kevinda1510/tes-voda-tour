<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CrewCostController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\OperationalExpenseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportCenterController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::get('/', static fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [DashboardController::class, 'globalSearch'])->name('workspace.search');
    Route::post('/notifications/read', [DashboardController::class, 'markNotificationsRead'])->name('notifications.read');

    // Work Management
    Route::get('/tugas-harian', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tugas-harian', [TaskController::class, 'store'])->name('tasks.store')->middleware('role:admin');
    Route::post('/tugas-harian/{task}/accept', [TaskController::class, 'accept'])->name('tasks.accept');
    Route::put('/tugas-harian/{task}', [TaskController::class, 'update'])->name('tasks.update')->middleware('role:admin');
    Route::patch('/tugas-harian/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::delete('/tugas-harian/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy')->middleware('role:admin');

    Route::get('/checklist-harian', [ChecklistController::class, 'index'])->name('checklists.index');
    Route::post('/checklist-harian/toggle', [ChecklistController::class, 'toggle'])->name('checklists.toggle');
    Route::post('/checklist-harian/routines', [ChecklistController::class, 'storeRoutine'])->name('checklists.routines.store')->middleware('role:checklists.manage');
    Route::delete('/checklist-harian/routines/{routine}', [ChecklistController::class, 'destroyRoutine'])->name('checklists.routines.destroy')->middleware('role:checklists.manage');

    Route::get('/laporan-harian', [DailyReportController::class, 'index'])->name('daily-reports.index');
    Route::post('/laporan-harian', [DailyReportController::class, 'store'])->name('daily-reports.store');
    Route::put('/laporan-harian/{dailyReport}', [DailyReportController::class, 'update'])->name('daily-reports.update');
    Route::delete('/laporan-harian/{dailyReport}', [DailyReportController::class, 'destroy'])->name('daily-reports.destroy');
    Route::get('/laporan-harian/export/excel', [DailyReportController::class, 'exportExcel'])->name('daily-reports.export.excel');
    Route::get('/laporan-harian/export/pdf', [DailyReportController::class, 'exportPdf'])->name('daily-reports.export.pdf');

    Route::get('/jadwal-pekerjaan', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/jadwal-pekerjaan', [ScheduleController::class, 'store'])->name('schedules.store')->middleware('role:jobs.manage');
    Route::get('/jadwal-pekerjaan/{job}', [ScheduleController::class, 'show'])->name('schedules.show');

    // Client Management
    Route::middleware('role:admin,manager,clients.manage,leads.manage')->group(function (): void {
        Route::get('/klien', [ClientController::class, 'index'])->name('clients.index');
        Route::post('/klien', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/klien/import/template', [ClientController::class, 'downloadTemplate'])->name('clients.import.template');
        Route::post('/klien/import/preview', [ClientController::class, 'previewImport'])->name('clients.import.preview');
        Route::post('/klien/import/confirm', [ClientController::class, 'confirmImport'])->name('clients.import.confirm');
        Route::get('/klien/export/excel', [ClientController::class, 'exportExcel'])->name('clients.export.excel');
        Route::get('/klien/export/pdf', [ClientController::class, 'exportPdf'])->name('clients.export.pdf');
        Route::get('/klien/{job}', [ClientController::class, 'show'])->name('clients.show');
        Route::put('/klien/{job}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/klien/{job}', [ClientController::class, 'destroy'])->name('clients.destroy')->middleware('role:admin');

        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
        Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
        Route::get('/leads/export/excel', [LeadController::class, 'exportExcel'])->name('leads.export.excel');

        Route::get('/follow-up', [FollowupController::class, 'index'])->name('followups.index');
        Route::post('/follow-up', [FollowupController::class, 'store'])->name('followups.store');
        Route::post('/follow-up/{followup}/result', [FollowupController::class, 'logResult'])->name('followups.result');
    });

    // Finance Management
    Route::middleware('role:finance.view,finance.manage')->group(function (): void {
        Route::get('/keuangan', [FinanceController::class, 'index'])->name('finance.index');
        Route::get('/pelacak-keuntungan', [FinanceController::class, 'profitTracker'])->name('profit.index');
        Route::get('/piutang', [PaymentController::class, 'receivables'])->name('receivables.index');
        Route::get('/piutang/pembayaran/{payment}/proof', [PaymentController::class, 'downloadProof'])->name('payments.proof');
        Route::get('/biaya-kru', [CrewCostController::class, 'index'])->name('crew-costs.index');
        Route::get('/biaya-kru/{jobCrew}/proof', [CrewCostController::class, 'downloadProof'])->name('crew-costs.proof');
        Route::get('/biaya-operasional', [OperationalExpenseController::class, 'index'])->name('operational-expenses.index');
        Route::get('/biaya-operasional/{expense}/proof', [OperationalExpenseController::class, 'downloadProof'])->name('operational-expenses.proof');

        Route::middleware('role:finance.manage')->group(function (): void {
            Route::post('/keuangan/transaksi', [FinanceController::class, 'storeTransaction'])->name('finance.transactions.store');
            Route::post('/piutang/pembayaran', [PaymentController::class, 'store'])->name('payments.store');
            Route::put('/piutang/pembayaran/{payment}', [PaymentController::class, 'update'])->name('payments.update');
            Route::post('/biaya-kru', [CrewCostController::class, 'store'])->name('crew-costs.store');
            Route::post('/biaya-kru/{jobCrew}/pay', [CrewCostController::class, 'pay'])->name('crew-costs.pay');
            Route::delete('/biaya-kru/{jobCrew}', [CrewCostController::class, 'destroy'])->name('crew-costs.destroy');
            Route::post('/biaya-operasional', [OperationalExpenseController::class, 'store'])->name('operational-expenses.store');
            Route::put('/biaya-operasional/{expense}', [OperationalExpenseController::class, 'update'])->name('operational-expenses.update');
            Route::delete('/biaya-operasional/{expense}', [OperationalExpenseController::class, 'destroy'])->name('operational-expenses.destroy');
        });
    });

    // Management
    Route::get('/tim', [TeamController::class, 'index'])->name('team.index')->middleware('role:admin,manager');
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/tim', [TeamController::class, 'store'])->name('team.store');
        Route::put('/tim/{user}', [TeamController::class, 'update'])->name('team.update');
        Route::put('/tim/roles/{role}/permissions', [TeamController::class, 'updatePermissions'])->name('team.permissions');
    });

    Route::middleware('role:admin,manager,exports.all')->group(function (): void {
        Route::get('/pusat-laporan', [ReportCenterController::class, 'index'])->name('reports.index');
        Route::get('/pusat-laporan/{type}/preview', [ReportCenterController::class, 'preview'])->name('reports.preview');
        Route::get('/pusat-laporan/{type}/excel', [ReportCenterController::class, 'exportExcel'])->name('reports.excel');
        Route::get('/pusat-laporan/{type}/pdf', [ReportCenterController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/pusat-laporan/{type}/print', [ReportCenterController::class, 'print'])->name('reports.print');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/pengaturan/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
        Route::put('/pengaturan/security', [SettingsController::class, 'updateSecurity'])->name('settings.security');
        Route::post('/pengaturan/two-factor', [SettingsController::class, 'toggleTwoFactor'])->name('settings.two-factor');
    });
});
