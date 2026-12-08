<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\DailyChecklist;
use App\Models\DailyReport;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\JobStatusHistory;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\Role;
use App\Models\RoutineTask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class VodaTripSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::query()->updateOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Owner',
                'description' => 'Akses penuh ke seluruh modul, keuangan, tim, dan pengaturan.',
                'permissions' => [
                    'tasks.manage' => true,
                    'tasks.update_own' => true,
                    'checklists.manage' => true,
                    'reports.view_all' => true,
                    'jobs.manage' => true,
                    'clients.manage' => true,
                    'leads.manage' => true,
                    'finance.view' => true,
                    'finance.manage' => true,
                    'team.manage' => true,
                    'exports.all' => true,
                    'settings.manage' => true,
                ],
            ]
        );

        $staffRole = Role::query()->updateOrCreate(
            ['slug' => 'staff'],
            [
                'name' => 'Karyawan',
                'description' => 'Fokus pada tugas yang ditugaskan, checklist harian, laporan harian, dan jadwal kru.',
                'permissions' => [
                    'tasks.manage' => false,
                    'tasks.update_own' => true,
                    'checklists.manage' => false,
                    'reports.view_all' => false,
                    'jobs.manage' => false,
                    'clients.manage' => false,
                    'leads.manage' => false,
                    'finance.view' => false,
                    'finance.manage' => false,
                    'team.manage' => false,
                    'exports.all' => false,
                    'settings.manage' => false,
                ],
            ]
        );

        // 2. Users
        $password = Hash::make('password123');

        $fadly = User::query()->updateOrCreate(
            ['email' => 'fadly@vodatrip.id'],
            [
                'role_id' => $staffRole->id,
                'name' => 'Fadly',
                'job_title' => 'Operations & Finance',
                'phone' => '081210001001',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $adinda = User::query()->updateOrCreate(
            ['email' => 'adinda@vodatrip.id'],
            [
                'role_id' => $staffRole->id,
                'name' => 'Adinda',
                'job_title' => 'Marketing & Client Relations',
                'phone' => '081210001002',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $dalfa = User::query()->updateOrCreate(
            ['email' => 'dalfa@vodatrip.id'],
            [
                'role_id' => $staffRole->id,
                'name' => 'Dalfa',
                'job_title' => 'Creative & Production',
                'phone' => '081210001003',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $ono = User::query()->updateOrCreate(
            ['email' => 'ono@vodatrip.co'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Ono',
                'job_title' => 'Owner',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $managerRole = Role::query()->where('slug', 'manager')->first();
        if ($managerRole !== null) {
            User::query()->where('role_id', $managerRole->id)->update(['role_id' => $staffRole->id]);
            $managerRole->delete();
        }

        // 3. Crew Members
        $crewFadly = CrewMember::query()->updateOrCreate(
            ['name' => 'Fadly'],
            ['user_id' => $fadly->id, 'default_position' => 'FG', 'phone' => '081210001001', 'email' => 'fadly@vodatrip.id']
        );
        $crewDalfa = CrewMember::query()->updateOrCreate(
            ['name' => 'Dalfa'],
            ['user_id' => $dalfa->id, 'default_position' => 'VG', 'phone' => '081210001003', 'email' => 'dalfa@vodatrip.id']
        );
        $crewAdinda = CrewMember::query()->updateOrCreate(
            ['name' => 'Adinda'],
            ['user_id' => $adinda->id, 'default_position' => 'FG', 'phone' => '081210001002', 'email' => 'adinda@vodatrip.id']
        );
        $crewRizky = CrewMember::query()->updateOrCreate(
            ['name' => 'Rizky'],
            ['default_position' => 'Pilot Drone', 'phone' => '081210001004', 'email' => 'rizky@vodatrip.id']
        );
        $crewNaufal = CrewMember::query()->updateOrCreate(
            ['name' => 'Naufal'],
            ['default_position' => 'Editor', 'phone' => '081210001005', 'email' => 'naufal@vodatrip.id']
        );
        $crewDimas = CrewMember::query()->updateOrCreate(
            ['name' => 'Dimas'],
            ['default_position' => 'Kru Tambahan', 'phone' => '081210001006', 'email' => 'dimas@vodatrip.id']
        );

        // 4. Company Settings
        $settings = [
            'company_name' => 'Voda Trip',
            'company_website' => 'vodatrip.id',
            'company_email' => 'halo@vodatrip.id',
            'company_industry' => 'Tour, travel, event & dokumentasi',
            'currency' => 'IDR · Rupiah Indonesia',
            'timezone' => 'Asia/Jakarta · WIB',
            'date_format' => 'DD MMM YYYY',
            'language' => 'Bahasa Indonesia',
            'notify_deadlines' => '1',
            'notify_followups' => '1',
            'notify_payments' => '1',
        ];
        foreach ($settings as $key => $val) {
            CompanySetting::setValue($key, $val);
        }

        // 5. Historical Jun-Oct 2026 demonstration jobs (for 6-month chart) + Nov 2026 exact dataset + Dec 2026 scheduled jobs
        $historicalMonths = [
            ['code' => 'VT-2606-001', 'client_code' => 'CL-2606-001', 'client' => 'PT Khatulistiwa', 'type' => 'Dokumentasi Gathering', 'date' => '2026-06-15', 'city' => 'Bandung', 'tx' => 45000000, 'crew' => 19000000, 'opex' => 6200000],
            ['code' => 'VT-2607-001', 'client_code' => 'CL-2607-001', 'client' => 'Bank Mandiri Regional', 'type' => 'Dokumentasi Event', 'date' => '2026-07-18', 'city' => 'Jakarta', 'tx' => 53000000, 'crew' => 22000000, 'opex' => 7500000],
            ['code' => 'VT-2608-001', 'client_code' => 'CL-2608-001', 'client' => 'PT Daya Energi', 'type' => 'Dokumentasi Travel', 'date' => '2026-08-21', 'city' => 'Yogyakarta', 'tx' => 48500000, 'crew' => 20500000, 'opex' => 6800000],
            ['code' => 'VT-2609-001', 'client_code' => 'CL-2609-001', 'client' => 'Telkom Corp Event', 'type' => 'Dokumentasi Seminar', 'date' => '2026-09-19', 'city' => 'Jakarta', 'tx' => 62500000, 'crew' => 26000000, 'opex' => 8500000],
            ['code' => 'VT-2610-002', 'client_code' => 'CL-2610-002', 'client' => 'Astra Outing Club', 'type' => 'Dokumentasi Gathering', 'date' => '2026-10-16', 'city' => 'Bogor', 'tx' => 65000000, 'crew' => 27000000, 'opex' => 8900000],
        ];

        foreach ($historicalMonths as $row) {
            $client = Client::query()->updateOrCreate(
                ['client_code' => $row['client_code']],
                [
                    'name' => $row['client'],
                    'whatsapp' => '08129000'.random_int(1000, 9999),
                    'email' => strtolower(str_replace(' ', '.', $row['client'])).'@example.id',
                    'city' => $row['city'],
                    'lead_source' => 'Relasi Lama',
                    'lead_type' => 'Inbound',
                    'notes' => 'Data historis 2026',
                ]
            );

            $job = Job::query()->updateOrCreate(
                ['job_code' => $row['code']],
                [
                    'client_id' => $client->id,
                    'title' => $row['client'],
                    'job_type' => $row['type'],
                    'job_date' => $row['date'],
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'city' => $row['city'],
                    'location' => 'Venue '.$row['city'],
                    'needs_detail' => 'Foto, video & dokumentasi lengkap',
                    'transaction_amount' => $row['tx'],
                    'status' => 'Selesai',
                    'preparation_status' => 'Semua Siap',
                    'notes' => 'Pekerjaan selesai historis',
                    'created_by' => $fadly->id,
                ]
            );

            if ($job->payments()->count() === 0) {
                Payment::query()->create([
                    'payment_code' => 'PAY-'.$row['code'].'-1',
                    'job_id' => $job->id,
                    'client_id' => $client->id,
                    'payment_date' => $row['date'],
                    'amount' => $row['tx'],
                    'payment_stage' => 'Pelunasan',
                    'method' => 'Transfer Bank',
                    'verification_status' => 'Terverifikasi',
                    'recorded_by' => $fadly->id,
                ]);
            }

            if ($job->crewAssignments()->count() === 0) {
                $jc = JobCrew::query()->create([
                    'job_id' => $job->id,
                    'crew_member_id' => $crewFadly->id,
                    'position' => 'FG',
                    'fee' => $row['crew'],
                    'assigned_date' => $row['date'],
                    'payment_status' => 'Lunas',
                    'paid_at' => $row['date'].' 17:00:00',
                ]);
                CrewPayment::query()->create([
                    'job_crew_id' => $jc->id,
                    'amount' => $row['crew'],
                    'paid_date' => $row['date'],
                    'method' => 'Transfer Bank',
                    'recorded_by' => $fadly->id,
                ]);
            }

            if ($job->operationalExpenses()->count() === 0) {
                OperationalExpense::query()->create([
                    'expense_code' => 'EXP-'.$row['code'],
                    'job_id' => $job->id,
                    'client_id' => $client->id,
                    'expense_date' => $row['date'],
                    'name' => 'Operasional '.$row['client'],
                    'category' => 'Transportasi',
                    'amount' => $row['opex'],
                    'recorded_by' => $fadly->id,
                ]);
            }
        }

        // Cancelled job in Oct 2026 (from Page 132)
        $seroja = Client::query()->updateOrCreate(
            ['client_code' => 'CL-2610-001'],
            [
                'name' => 'PT Seroja Indonesia',
                'whatsapp' => '081311223344',
                'city' => 'Jakarta',
                'lead_source' => 'Instagram',
                'lead_type' => 'Inbound',
                'notes' => 'Arsip Oktober 2026',
            ]
        );
        Job::query()->updateOrCreate(
            ['job_code' => 'VT-2610-001'],
            [
                'client_id' => $seroja->id,
                'title' => 'PT Seroja Indonesia',
                'job_type' => 'Dokumentasi Event',
                'job_date' => '2026-10-28',
                'city' => 'Jakarta',
                'location' => 'Venue Jakarta',
                'needs_detail' => 'Dokumentasi event',
                'transaction_amount' => 4500000,
                'status' => 'Dibatalkan',
                'preparation_status' => 'Belum Disiapkan',
                'cancellation_reason' => 'Penawaran Rp4.500.000 · transaksi tidak terealisasi. Dikecualikan dari omzet, biaya, laba, dan piutang.',
                'created_by' => $fadly->id,
            ]
        );

        // 6. November 2026 Demonstration Dataset (Exact Totals: Omzet 73.470.000, Kru 31.050.000, OpEx 9.635.000, Laba 32.785.000, Piutang 9.000.000)
        $novJobs = [
            [
                'client_code' => 'CL-2611-001',
                'job_code' => 'VT-2611-001',
                'client' => 'PT Nusantara',
                'wa' => '081234567801',
                'type' => 'Dokumentasi Gathering',
                'date' => '2026-11-18',
                'city' => 'Bandung',
                'source' => 'Instagram',
                'status' => 'Selesai',
                'tx' => 18000000,
                'payments' => [
                    ['date' => '2026-11-10', 'stage' => 'DP pertama', 'amount' => 5000000],
                    ['date' => '2026-11-15', 'stage' => 'Pembayaran tahap 2', 'amount' => 7000000],
                    ['date' => '2026-11-20', 'stage' => 'Pembayaran tahap 3', 'amount' => 3000000],
                ],
                'crew' => [
                    ['member' => $crewFadly, 'pos' => 'FG', 'fee' => 2000000, 'status' => 'Lunas'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 2500000, 'status' => 'Lunas'],
                    ['member' => $crewRizky, 'pos' => 'Pilot Drone', 'fee' => 1500000, 'status' => 'Lunas'],
                    ['member' => $crewNaufal, 'pos' => 'Editor', 'fee' => 1500000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-29', 'name' => 'Transportasi kru', 'category' => 'Transportasi', 'amount' => 2500000],
                ],
            ],
            [
                'client_code' => 'CL-2611-002',
                'job_code' => 'VT-2611-002',
                'client' => 'PT Arunika',
                'wa' => '081234567802',
                'type' => 'Dokumentasi Seminar',
                'date' => '2026-11-20',
                'city' => 'Jakarta',
                'source' => 'Referensi Teman',
                'status' => 'Selesai',
                'tx' => 12500000,
                'payments' => [
                    ['date' => '2026-11-12', 'stage' => 'DP pertama', 'amount' => 4500000],
                    ['date' => '2026-11-22', 'stage' => 'Pembayaran tahap 2', 'amount' => 4000000],
                    ['date' => '2026-11-30', 'stage' => 'Pembayaran tahap 3', 'amount' => 2000000],
                ],
                'crew' => [
                    ['member' => $crewAdinda, 'pos' => 'FG', 'fee' => 1500000, 'status' => 'Lunas'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 2000000, 'status' => 'Lunas'],
                    ['member' => $crewRizky, 'pos' => 'SDE', 'fee' => 2000000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-26', 'name' => 'Sewa van produksi', 'category' => 'Sewa Kendaraan', 'amount' => 1500000],
                ],
            ],
            [
                'client_code' => 'CL-2611-003',
                'job_code' => 'VT-2611-003',
                'client' => 'Bumi Lestari',
                'wa' => '081234567803',
                'type' => 'Dokumentasi Travel',
                'date' => '2026-11-21',
                'city' => 'Bogor',
                'source' => 'Website',
                'status' => 'Selesai',
                'tx' => 9600000,
                'payments' => [
                    ['date' => '2026-11-21', 'stage' => 'Pelunasan', 'amount' => 9600000],
                ],
                'crew' => [
                    ['member' => $crewFadly, 'pos' => 'FG', 'fee' => 2000000, 'status' => 'Lunas'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 2000000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-27', 'name' => 'Konsumsi pekerjaan', 'category' => 'Konsumsi', 'amount' => 1200000],
                ],
            ],
            [
                'client_code' => 'CL-2611-004',
                'job_code' => 'VT-2611-004',
                'client' => 'Cakrawala Event',
                'wa' => '081234567804',
                'type' => 'Dokumentasi Event',
                'date' => '2026-11-25',
                'city' => 'Jakarta',
                'source' => 'Instagram',
                'status' => 'Edit Belum Selesai',
                'tx' => 8750000,
                'payments' => [
                    ['date' => '2026-11-25', 'stage' => 'DP pertama', 'amount' => 6250000],
                ],
                'crew' => [
                    ['member' => $crewFadly, 'pos' => 'FG', 'fee' => 1500000, 'status' => 'Belum Dibayar'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 1500000, 'status' => 'Belum Dibayar'],
                    ['member' => $crewDimas, 'pos' => 'Kru Tambahan', 'fee' => 500000, 'status' => 'Belum Dibayar'],
                ],
                'opex' => [
                    ['date' => '2026-11-25', 'name' => 'Rental lensa dan lighting', 'category' => 'Peralatan', 'amount' => 1100000],
                ],
            ],
            [
                'client_code' => 'CL-2611-005',
                'job_code' => 'VT-2611-005',
                'client' => 'Laras Wedding',
                'wa' => '081234567805',
                'type' => 'Wedding',
                'date' => '2026-11-22',
                'city' => 'Bekasi',
                'source' => 'Referensi Teman',
                'status' => 'Selesai',
                'tx' => 7800000,
                'payments' => [
                    ['date' => '2026-11-22', 'stage' => 'Pelunasan', 'amount' => 7800000],
                ],
                'crew' => [
                    ['member' => $crewAdinda, 'pos' => 'FG', 'fee' => 1700000, 'status' => 'Lunas'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 1700000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-28', 'name' => 'Penginapan tim produksi', 'category' => 'Akomodasi', 'amount' => 1000000],
                ],
            ],
            [
                'client_code' => 'CL-2611-006',
                'job_code' => 'VT-2611-006',
                'client' => 'Komunitas Pramuka',
                'wa' => '081234567806',
                'type' => 'Dokumentasi Travel',
                'date' => '2026-11-30',
                'city' => 'Kep. Seribu',
                'source' => 'Website',
                'status' => 'Sedang Dikerjakan',
                'tx' => 6200000,
                'payments' => [
                    ['date' => '2026-11-26', 'stage' => 'DP pertama', 'amount' => 4700000],
                ],
                'crew' => [
                    ['member' => $crewFadly, 'pos' => 'FG', 'fee' => 1250000, 'status' => 'Lunas'],
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 1250000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-28', 'name' => 'Akomodasi & kapal Kep. Seribu', 'category' => 'Akomodasi', 'amount' => 835000],
                ],
            ],
            [
                'client_code' => 'CL-2611-007',
                'job_code' => 'VT-2611-007',
                'client' => 'Sagara Creative',
                'wa' => '081234567807',
                'type' => 'Videografi',
                'date' => '2026-11-26',
                'city' => 'Tangerang',
                'source' => 'Instagram',
                'status' => 'Selesai',
                'tx' => 5400000,
                'payments' => [
                    ['date' => '2026-11-28', 'stage' => 'Pelunasan Sagara Creative', 'amount' => 5400000],
                ],
                'crew' => [
                    ['member' => $crewDalfa, 'pos' => 'VG', 'fee' => 1300000, 'status' => 'Lunas'],
                    ['member' => $crewNaufal, 'pos' => 'Editor', 'fee' => 1000000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-25', 'name' => 'Sewa stabilizer & audio', 'category' => 'Peralatan', 'amount' => 800000],
                ],
            ],
            [
                'client_code' => 'CL-2611-008',
                'job_code' => 'VT-2611-008',
                'client' => 'Kirana Properti',
                'wa' => '081234567808',
                'type' => 'Mapping',
                'date' => '2026-11-29',
                'city' => 'Depok',
                'source' => 'Referensi Teman',
                'status' => 'Edit Belum Selesai',
                'tx' => 5220000,
                'payments' => [
                    ['date' => '2026-11-29', 'stage' => 'Pelunasan', 'amount' => 5220000],
                ],
                'crew' => [
                    ['member' => $crewRizky, 'pos' => 'Pilot Drone', 'fee' => 1350000, 'status' => 'Lunas'],
                    ['member' => $crewFadly, 'pos' => 'FG', 'fee' => 1000000, 'status' => 'Lunas'],
                ],
                'opex' => [
                    ['date' => '2026-11-24', 'name' => 'Internet, parkir, dan administrasi', 'category' => 'Operasional Lainnya', 'amount' => 700000],
                ],
            ],
        ];

        $clientsMap = [];
        foreach ($novJobs as $idx => $item) {
            $client = Client::query()->updateOrCreate(
                ['client_code' => $item['client_code']],
                [
                    'name' => $item['client'],
                    'whatsapp' => $item['wa'],
                    'email' => strtolower(str_replace(' ', '.', $item['client'])).'@client.id',
                    'city' => $item['city'],
                    'address' => 'Venue '.$item['city'],
                    'lead_source' => $item['source'],
                    'lead_type' => 'Inbound',
                    'notes' => 'Data contoh · November 2026',
                ]
            );
            $clientsMap[$item['client']] = $client;

            $job = Job::query()->updateOrCreate(
                ['job_code' => $item['job_code']],
                [
                    'client_id' => $client->id,
                    'title' => $item['client'],
                    'job_type' => $item['type'],
                    'job_date' => $item['date'],
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'city' => $item['city'],
                    'location' => 'Venue '.$item['city'],
                    'needs_detail' => 'Foto, video, drone & dokumentasi digital',
                    'transaction_amount' => $item['tx'],
                    'status' => $item['status'],
                    'preparation_status' => 'Semua Siap',
                    'notes' => 'Data contoh · November 2026',
                    'created_by' => $fadly->id,
                ]
            );

            if ($job->statusHistories()->count() === 0) {
                JobStatusHistory::query()->create([
                    'job_id' => $job->id,
                    'user_id' => $fadly->id,
                    'from_status' => 'Terjadwal',
                    'to_status' => $item['status'],
                    'notes' => 'Status awal dataset November 2026',
                ]);
            }

            if ($job->payments()->count() === 0) {
                foreach ($item['payments'] as $pIdx => $p) {
                    Payment::query()->create([
                        'payment_code' => 'PAY-'.$item['job_code'].'-'.($pIdx + 1),
                        'job_id' => $job->id,
                        'client_id' => $client->id,
                        'payment_date' => $p['date'],
                        'amount' => $p['amount'],
                        'payment_stage' => $p['stage'],
                        'method' => 'Transfer Bank',
                        'verification_status' => 'Terverifikasi',
                        'notes' => $p['stage'],
                        'recorded_by' => $fadly->id,
                    ]);
                }
            }

            if ($job->crewAssignments()->count() === 0) {
                foreach ($item['crew'] as $c) {
                    $jc = JobCrew::query()->create([
                        'job_id' => $job->id,
                        'crew_member_id' => $c['member']->id,
                        'position' => $c['pos'],
                        'fee' => $c['fee'],
                        'assigned_date' => $item['date'],
                        'payment_status' => $c['status'],
                        'paid_at' => $c['status'] === 'Lunas' ? $item['date'].' 18:00:00' : null,
                    ]);

                    if ($c['status'] === 'Lunas') {
                        CrewPayment::query()->create([
                            'job_crew_id' => $jc->id,
                            'amount' => $c['fee'],
                            'paid_date' => $item['date'],
                            'method' => 'Transfer Bank',
                            'notes' => 'Transfer honor kru',
                            'recorded_by' => $fadly->id,
                        ]);
                    }
                }
            }

            if ($job->operationalExpenses()->count() === 0) {
                foreach ($item['opex'] as $oIdx => $o) {
                    OperationalExpense::query()->create([
                        'expense_code' => 'EXP-'.$item['job_code'].'-'.($oIdx + 1),
                        'job_id' => $job->id,
                        'client_id' => $client->id,
                        'expense_date' => $o['date'],
                        'name' => $o['name'],
                        'category' => $o['category'],
                        'amount' => $o['amount'],
                        'notes' => 'Pengeluaran pekerjaan '.$item['client'],
                        'recorded_by' => $fadly->id,
                    ]);
                }
            }
        }

        // 7. December 2026 Calendar Scheduled Jobs (from Page 5 & Pages 116-123)
        $decJobs = [
            ['client_code' => 'CL-2612-001', 'job_code' => 'VT-2612-001', 'client' => 'PT Langit Indonesia', 'title' => 'Gathering PT Langit Indonesia', 'type' => 'Dokumentasi Gathering', 'date' => '2026-12-04', 'start' => '08:00:00', 'end' => '17:00:00', 'city' => 'Bandung', 'status' => 'Terjadwal', 'prep' => 'Semua Siap', 'crew' => [$crewFadly, $crewDalfa], 'tx' => 18000000],
            ['client_code' => 'CL-2612-002', 'job_code' => 'VT-2612-002', 'client' => 'Medika Group', 'title' => 'Dokumentasi seminar Medika', 'type' => 'Dokumentasi Seminar', 'date' => '2026-12-06', 'start' => '09:00:00', 'end' => '15:00:00', 'city' => 'Jakarta', 'status' => 'Terjadwal', 'prep' => 'Sedang Dipersiapkan', 'crew' => [$crewAdinda, $crewFadly], 'tx' => 12000000],
            ['client_code' => 'CL-2612-003', 'job_code' => 'VT-2612-003', 'client' => 'Cakrawala Event', 'title' => 'Editing Cakrawala', 'type' => 'Videografi', 'date' => '2026-12-08', 'start' => '09:00:00', 'end' => '17:00:00', 'city' => 'Jakarta', 'status' => 'Edit Belum Selesai', 'prep' => 'Semua Siap', 'crew' => [$crewDalfa], 'tx' => 0],
            ['client_code' => 'CL-2612-004', 'job_code' => 'VT-2612-004', 'client' => 'Komunitas Ciwidey', 'title' => 'Travel Ciwidey', 'type' => 'Dokumentasi Travel', 'date' => '2026-12-11', 'start' => '06:00:00', 'end' => '18:00:00', 'city' => 'Bandung', 'status' => 'Terjadwal', 'prep' => 'Semua Siap', 'crew' => [$crewFadly, $crewDalfa], 'tx' => 9500000],
            ['client_code' => 'CL-2612-005', 'job_code' => 'VT-2612-005', 'client' => 'Karya Event', 'title' => 'Dokumentasi event', 'type' => 'Dokumentasi Event', 'date' => '2026-12-15', 'start' => '08:00:00', 'end' => '17:00:00', 'city' => 'Jakarta', 'status' => 'Terjadwal', 'prep' => 'Semua Siap', 'crew' => [$crewAdinda, $crewDalfa], 'tx' => 11000000],
            ['client_code' => 'CL-2612-006', 'job_code' => 'VT-2612-006', 'client' => 'Karsa Digital', 'title' => 'Sewa VR · Karsa', 'type' => 'Sewa VR', 'date' => '2026-12-19', 'start' => '09:00:00', 'end' => '17:00:00', 'city' => 'Jakarta', 'status' => 'Terjadwal', 'prep' => 'Belum Disiapkan', 'crew' => [$crewFadly], 'tx' => 7500000],
            ['client_code' => 'CL-2612-007', 'job_code' => 'VT-2612-007', 'client' => 'Nadira Family', 'title' => 'Wedding Nadira', 'type' => 'Wedding', 'date' => '2026-12-24', 'start' => '08:00:00', 'end' => '16:00:00', 'city' => 'Bogor', 'status' => 'Terjadwal', 'prep' => 'Semua Siap', 'crew' => [$crewAdinda, $crewDalfa], 'tx' => 14000000],
            ['client_code' => 'CL-2612-008', 'job_code' => 'VT-2612-008', 'client' => 'PT Rimba Sentosa', 'title' => 'Drone mapping', 'type' => 'Mapping', 'date' => '2026-12-28', 'start' => '08:00:00', 'end' => '14:00:00', 'city' => 'Bogor', 'status' => 'Penawaran', 'prep' => 'Belum Disiapkan', 'crew' => [$crewFadly], 'tx' => 18000000],
        ];

        foreach ($decJobs as $dj) {
            $client = Client::query()->where('name', $dj['client'])->first();
            if (! $client) {
                $client = Client::query()->updateOrCreate(
                    ['client_code' => $dj['client_code']],
                    [
                        'name' => $dj['client'],
                        'whatsapp' => '08138800'.random_int(1000, 9999),
                        'city' => $dj['city'],
                        'lead_source' => 'Instagram',
                        'lead_type' => 'Inbound',
                    ]
                );
            }

            $job = Job::query()->updateOrCreate(
                ['job_code' => $dj['job_code']],
                [
                    'client_id' => $client->id,
                    'title' => $dj['title'],
                    'job_type' => $dj['type'],
                    'job_date' => $dj['date'],
                    'start_time' => $dj['start'],
                    'end_time' => $dj['end'],
                    'city' => $dj['city'],
                    'location' => 'Venue '.$dj['city'],
                    'needs_detail' => 'Dokumentasi & koordinasi tim.',
                    'transaction_amount' => $dj['tx'],
                    'status' => $dj['status'],
                    'preparation_status' => $dj['prep'],
                    'created_by' => $fadly->id,
                ]
            );

            if ($job->crewAssignments()->count() === 0) {
                foreach ($dj['crew'] as $member) {
                    JobCrew::query()->create([
                        'job_id' => $job->id,
                        'crew_member_id' => $member->id,
                        'position' => $member->default_position,
                        'fee' => 0,
                        'assigned_date' => $dj['date'],
                        'payment_status' => 'Belum Dibayar',
                    ]);
                }
            }
        }

        // 8. Daily Tasks (Page 2)
        $tasksData = [
            ['code' => 'TSK-001', 'title' => 'Finalisasi video Cakrawala', 'desc' => 'Revisi color grading dan kirim preview', 'pic' => $dalfa, 'due' => '2026-12-01', 'prio' => 'Tinggi', 'status' => 'Sedang Diproses', 'prog' => 75],
            ['code' => 'TSK-002', 'title' => 'Koordinasi gathering Bandung', 'desc' => 'Konfirmasi rundown dan kebutuhan venue', 'pic' => $fadly, 'due' => '2026-12-04', 'prio' => 'Tinggi', 'status' => 'Sedang Diproses', 'prog' => 80],
            ['code' => 'TSK-003', 'title' => 'Buat artikel wisata Ciwidey', 'desc' => 'Optimasi konten untuk website Voda Trip', 'pic' => $adinda, 'due' => '2026-12-04', 'prio' => 'Sedang', 'status' => 'Sedang Diproses', 'prog' => 50],
            ['code' => 'TSK-004', 'title' => 'Posting poster paket Desember', 'desc' => 'Instagram feed dan story', 'pic' => $adinda, 'due' => '2026-12-03', 'prio' => 'Sedang', 'status' => 'Selesai', 'prog' => 100],
            ['code' => 'TSK-005', 'title' => 'Follow up PT Harmoni Jaya', 'desc' => 'Kirim revisi penawaran gathering', 'pic' => $fadly, 'due' => '2026-12-03', 'prio' => 'Tinggi', 'status' => 'Belum Diproses', 'prog' => 0],
            ['code' => 'TSK-006', 'title' => 'Backup footage Kirana Properti', 'desc' => 'Arsipkan footage drone dan mapping', 'pic' => $dalfa, 'due' => '2026-12-05', 'prio' => 'Sedang', 'status' => 'Belum Diproses', 'prog' => 0],
            ['code' => 'TSK-007', 'title' => 'Rekap pembayaran kru', 'desc' => 'Sesuaikan bukti transfer November', 'pic' => $fadly, 'due' => '2026-12-03', 'prio' => 'Rendah', 'status' => 'Selesai', 'prog' => 100],
            ['code' => 'TSK-008', 'title' => 'Riset paket outing 2027', 'desc' => 'Menunggu referensi harga hotel', 'pic' => $adinda, 'due' => '2026-12-06', 'prio' => 'Rendah', 'status' => 'Belum Diproses', 'prog' => 0],
        ];

        $tasksMap = [];
        foreach ($tasksData as $td) {
            $task = Task::query()->updateOrCreate(
                ['task_code' => $td['code']],
                [
                    'title' => $td['title'],
                    'description' => $td['desc'],
                    'priority' => $td['prio'],
                    'status' => $td['status'],
                    'progress_percent' => $td['prog'],
                    'due_date' => $td['due'],
                    'completed_at' => $td['status'] === 'Selesai' ? '2026-12-02 16:30:00' : null,
                    'accepted_at' => in_array($td['status'], ['Sedang Diproses', 'Selesai'], true) ? '2026-12-01 09:00:00' : null,
                    'created_by' => $fadly->id,
                ]
            );
            $task->assignees()->sync([$td['pic']->id => ['is_primary' => true]]);
            $tasksMap[$td['code']] = $task;
        }

        // 9. Routine Tasks & Daily Checklists (Page 3)
        $routineNames = [
            ['name' => 'Posting Poster', 'due_time' => '09.00 WIB'],
            ['name' => 'Komentar yang Butuh Jasa', 'due_time' => '12.00 WIB'],
            ['name' => 'Buat Artikel', 'due_time' => '16.00 WIB'],
            ['name' => 'Review pesan masuk', 'due_time' => '17.00 WIB'],
        ];

        $checklistDates = [
            '2026-11-30' => [true, true, true, true],
            '2026-12-01' => [true, true, true, true],
            '2026-12-02' => [true, true, false, true],
            '2026-12-03' => [true, true, false, true],
        ];

        foreach ([$adinda, $dalfa] as $member) {
            foreach ($routineNames as $rIdx => $rn) {
                $routine = RoutineTask::query()->updateOrCreate(
                    ['name' => $rn['name'], 'user_id' => $member->id],
                    [
                        'frequency' => 'Harian',
                        'active_days' => 'Senin - Jumat',
                        'due_time' => $rn['due_time'],
                        'is_active' => true,
                    ]
                );

                foreach ($checklistDates as $date => $states) {
                    $done = $states[$rIdx];
                    DailyChecklist::query()->updateOrCreate(
                        [
                            'routine_task_id' => $routine->id,
                            'user_id' => $member->id,
                            'checklist_date' => $date,
                        ],
                        [
                            'is_completed' => $done,
                            'completed_at' => $done ? $date.' 10:00:00' : null,
                        ]
                    );
                }
            }
        }

        // 10. Daily Reports (Page 4)
        $reports = [
            ['user' => $fadly, 'date' => '2026-12-02', 'type' => 'By Request', 'desc' => 'Koordinasi gathering PT Langit Indonesia', 'due' => '2026-12-02', 'notes' => 'Rundown terkonfirmasi', 'task' => $tasksMap['TSK-002']],
            ['user' => $fadly, 'date' => '2026-12-02', 'type' => 'Rutinan', 'desc' => 'Rekap pembayaran kru November', 'due' => '2026-12-02', 'notes' => 'Bukti transfer lengkap', 'task' => $tasksMap['TSK-007']],
            ['user' => $fadly, 'date' => '2026-12-02', 'type' => 'By Request', 'desc' => 'Follow up penawaran PT Harmoni Jaya', 'due' => '2026-12-02', 'notes' => 'Menunggu respons', 'task' => $tasksMap['TSK-005']],
            ['user' => $fadly, 'date' => '2026-12-01', 'type' => 'Rutinan', 'desc' => 'Review progres pekerjaan tim', 'due' => '2026-12-01', 'notes' => '3 tugas ditindaklanjuti', 'task' => null],
            ['user' => $fadly, 'date' => '2026-12-01', 'type' => 'By Request', 'desc' => 'Susun penawaran gathering Bandung', 'due' => '2026-12-01', 'notes' => 'Penawaran terkirim', 'task' => null],
            ['user' => $fadly, 'date' => '2026-12-01', 'type' => 'Rutinan', 'desc' => 'Cek kesiapan peralatan produksi', 'due' => '2026-12-01', 'notes' => 'Seluruh alat siap', 'task' => null],
            ['user' => $adinda, 'date' => '2026-12-02', 'type' => 'Rutinan', 'desc' => 'Posting poster paket Desember', 'due' => '2026-12-02', 'notes' => 'Sudah tayang di IG Feed & Story', 'task' => $tasksMap['TSK-004']],
            ['user' => $dalfa, 'date' => '2026-12-02', 'type' => 'By Request', 'desc' => 'Color grading video Cakrawala Event', 'due' => '2026-12-02', 'notes' => 'Progres 75%', 'task' => $tasksMap['TSK-001']],
        ];
        if (DailyReport::query()->count() === 0) {
            foreach ($reports as $rep) {
                DailyReport::query()->create([
                    'user_id' => $rep['user']->id,
                    'task_id' => $rep['task']?->id,
                    'report_date' => $rep['date'],
                    'task_type' => $rep['type'],
                    'description' => $rep['desc'],
                    'due_date' => $rep['due'],
                    'is_on_time' => true,
                    'notes' => $rep['notes'],
                ]);
            }
        }

        // 11. Leads & Follow-ups (Pages 7 & 8)
        $leadsData = [
            ['code' => 'LD-2612-001', 'name' => 'PT Harmoni Jaya', 'wa' => '081322001001', 'needs' => 'Gathering 80 orang', 'source' => 'Instagram', 'est' => 35000000, 'pic' => $fadly, 'status' => 'Penawaran', 'entered' => '2026-12-01', 'col' => 'Perlu dihubungi', 'time' => '2026-12-03 10:00:00', 'note' => 'Kirim revisi penawaran sesuai budget.'],
            ['code' => 'LD-2612-002', 'name' => 'Sekolah Cendekia', 'wa' => '081322001002', 'needs' => 'Study tour Bandung', 'source' => 'Referensi Teman', 'est' => 28000000, 'pic' => $adinda, 'status' => 'Follow Up', 'entered' => '2026-12-01', 'col' => 'Perlu dihubungi', 'time' => '2026-12-03 14:00:00', 'note' => 'Konfirmasi jumlah peserta dan bus.'],
            ['code' => 'LD-2612-003', 'name' => 'Karsa Digital', 'wa' => '081322001003', 'needs' => 'Sewa VR 3 hari', 'source' => 'Google Maps', 'est' => 7500000, 'pic' => $fadly, 'status' => 'Leads Baru', 'entered' => '2026-12-02', 'col' => 'Menunggu respons', 'time' => '2026-12-03 11:00:00', 'note' => 'Katalog perangkat sudah dikirim.'],
            ['code' => 'LD-2612-004', 'name' => 'Medika Nusantara', 'wa' => '081322001004', 'needs' => 'Dokumentasi seminar', 'source' => 'Website', 'est' => 12000000, 'pic' => $dalfa, 'status' => 'Sudah Dihubungi', 'entered' => '2026-11-30', 'col' => 'Tindak lanjut selesai', 'time' => '2026-12-03 09:00:00', 'note' => 'Kebutuhan dokumentasi terkonfirmasi.'],
            ['code' => 'LD-2612-005', 'name' => 'PT Rimba Sentosa', 'wa' => '081322001005', 'needs' => 'Drone mapping', 'source' => 'Relasi Lama', 'est' => 18000000, 'pic' => $dalfa, 'status' => 'Penawaran', 'entered' => '2026-11-29', 'col' => 'Perlu dihubungi', 'time' => '2026-12-03 16:00:00', 'note' => 'Jadwalkan survei lokasi proyek.'],
            ['code' => 'LD-2612-006', 'name' => 'Komunitas Ruang', 'wa' => '081322001006', 'needs' => 'Private trip', 'source' => 'Threads', 'est' => 24000000, 'pic' => $adinda, 'status' => 'Follow Up', 'entered' => '2026-11-28', 'col' => 'Menunggu respons', 'time' => '2026-12-03 15:00:00', 'note' => 'Menunggu pilihan tanggal trip.'],
            ['code' => 'LD-2612-007', 'name' => 'PT Sinar Abadi', 'wa' => '081322001007', 'needs' => 'Gathering 60 orang', 'source' => 'Instagram', 'est' => 30000000, 'pic' => $fadly, 'status' => 'Deal', 'entered' => '2026-11-20', 'col' => null, 'time' => null, 'note' => 'Deal disetujui'],
            ['code' => 'LD-2612-008', 'name' => 'Awan Travel', 'wa' => '081322001008', 'needs' => 'Dokumentasi open trip', 'source' => 'WhatsApp', 'est' => 9000000, 'pic' => $adinda, 'status' => 'Tidak Jadi', 'entered' => '2026-11-18', 'col' => null, 'time' => null, 'note' => 'Jadwal bentrok dari pihak klien'],
            ['code' => 'LD-2612-009', 'name' => 'Komunitas Jelajah Nusantara', 'wa' => null, 'needs' => 'Paket outing 70 peserta, termasuk hotel dan konsumsi', 'source' => 'Threads', 'est' => 0, 'pic' => $adinda, 'status' => 'Penawaran', 'entered' => '2026-12-04', 'col' => 'Perlu dihubungi', 'time' => '2026-12-08 10:00:00', 'note' => 'Contoh prospek dari pola spreadsheet; identitas dan kontak disamarkan.'],
            ['code' => 'LD-2612-010', 'name' => 'Panitia Wisata Pesisir', 'wa' => null, 'needs' => 'Gathering 75 orang, bus, kapal, konsumsi, dan snack', 'source' => null, 'est' => 0, 'pic' => $fadly, 'status' => 'Follow Up', 'entered' => '2026-12-10', 'col' => 'Perlu dihubungi', 'time' => '2026-12-12 11:00:00', 'note' => 'Contoh prospek dari pola spreadsheet; identitas dan kontak disamarkan.'],
            ['code' => 'LD-2612-011', 'name' => 'Perusahaan Kreatif', 'wa' => null, 'needs' => 'Fotografi kartu identitas karyawan', 'source' => 'Facebook', 'est' => 0, 'pic' => $adinda, 'status' => 'Leads Baru', 'entered' => '2026-12-02', 'col' => 'Menunggu respons', 'time' => '2026-12-05 09:00:00', 'note' => 'Contoh prospek dari pola spreadsheet; identitas dan kontak disamarkan.'],
        ];

        foreach ($leadsData as $ld) {
            $lead = Lead::query()->updateOrCreate(
                ['lead_code' => $ld['code']],
                [
                    'name' => $ld['name'],
                    'whatsapp' => $ld['wa'],
                    'email' => strtolower(str_replace(' ', '.', $ld['name'])).'@prospect.id',
                    'entered_at' => $ld['entered'],
                    'lead_source' => $ld['source'],
                    'lead_type' => 'Inbound',
                    'needs' => $ld['needs'],
                    'estimated_amount' => $ld['est'],
                    'pic_user_id' => $ld['pic']->id,
                    'status' => $ld['status'],
                    'notes' => $ld['note'],
                ]
            );

            if ($ld['col'] && $lead->followups()->count() === 0) {
                LeadFollowup::query()->create([
                    'lead_id' => $lead->id,
                    'user_id' => $ld['pic']->id,
                    'scheduled_at' => $ld['time'],
                    'status' => $ld['status'],
                    'priority' => $ld['status'] === 'Penawaran' ? 'Tinggi' : 'Sedang',
                    'board_column' => $ld['col'],
                    'notes' => $ld['note'],
                    'completed_at' => $ld['col'] === 'Tindak lanjut selesai' ? now() : null,
                ]);
            }
        }

        // 12. Activity Logs & Notifications
        if (ActivityLog::query()->count() === 0) {
            $logs = [
                ['user' => $fadly, 'action' => 'payment_recorded', 'module' => 'Piutang', 'desc' => 'Pembayaran diterima · PT Arunika · Rp2.000.000'],
                ['user' => $dalfa, 'action' => 'task_completed', 'module' => 'Tugas Request', 'desc' => 'Tugas diselesaikan · Dalfa · Revisi video gathering'],
                ['user' => $adinda, 'action' => 'lead_created', 'module' => 'Leads', 'desc' => 'Leads baru ditambahkan · Adinda · PT Harmoni Jaya'],
                ['user' => $fadly, 'action' => 'job_scheduled', 'module' => 'Jadwal', 'desc' => 'Jadwal dikonfirmasi · Fadly · Gathering Bandung'],
            ];
            foreach ($logs as $i => $l) {
                ActivityLog::query()->create([
                    'user_id' => $l['user']->id,
                    'action' => $l['action'],
                    'module' => $l['module'],
                    'description' => $l['desc'],
                    'ip_address' => '127.0.0.1',
                    'created_at' => now()->subMinutes(($i + 1) * 20),
                ]);
            }
        }

        if (AppNotification::query()->count() === 0) {
            AppNotification::query()->create([
                'user_id' => $fadly->id,
                'type' => 'receivable',
                'title' => '4 Piutang Klien Belum Lunas',
                'message' => 'Total sisa tagihan periode November 2026 sebesar Rp9.000.000 perlu ditindaklanjuti.',
                'link' => '/piutang',
            ]);
            AppNotification::query()->create([
                'user_id' => $fadly->id,
                'type' => 'task_overdue',
                'title' => '1 Tugas Melewati Tenggat Waktu',
                'message' => 'Finalisasi video Cakrawala (PIC: Dalfa) melewati deadline 01 Des 2026.',
                'link' => '/tugas-harian',
            ]);
            AppNotification::query()->create([
                'user_id' => $adinda->id,
                'type' => 'followup',
                'title' => 'Follow Up Hari Ini',
                'message' => 'Sekolah Cendekia dijadwalkan pukul 14.00 WIB.',
                'link' => '/follow-up',
            ]);
            AppNotification::query()->create([
                'user_id' => $dalfa->id,
                'type' => 'task_overdue',
                'title' => 'Tugas Mendekati/Melewati Deadline',
                'message' => 'Harap selesaikan Finalisasi video Cakrawala.',
                'link' => '/tugas-harian',
            ]);
        }
    }
}
