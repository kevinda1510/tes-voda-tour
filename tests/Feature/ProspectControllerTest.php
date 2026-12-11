<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_the_prospect_database(): void
    {
        $this->get(route('prospects.index'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_can_create_edit_and_delete_prospects(): void
    {
        $role = Role::query()->create([
            'slug' => 'staff',
            'name' => 'Karyawan',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('prospects.create'))
            ->assertOk()
            ->assertSee(route('prospects.index'), false)
            ->assertSee('Pencatat otomatis diisi');

        $this->post(route('prospects.store'), [
            'inquiry_date' => '2026-12-10',
            'lead_source' => 'Utas Thread',
            'name' => 'Prospek Baru',
            'whatsapp' => '081234567890',
            'thread' => 'prospek.thread',
            'instagram' => 'prospek.ig',
            'facebook' => 'prospek.fb',
            'city' => 'Bandung',
            'product_origin' => 'Vodatrip',
            'needs' => 'Dokumentasi gathering kantor',
            'estimated_amount' => '18000000',
            'status' => 'Lead Baru',
            'last_follow_up' => '2026-12-11',
            'notes' => 'Hubungi kembali besok.',
        ])
            ->assertRedirect(route('prospects.index'))
            ->assertSessionHas('success', 'Prospek berhasil ditambahkan.');

        $prospect = Prospect::query()->where('name', 'Prospek Baru')->firstOrFail();
        $this->assertDatabaseHas('prospects', [
            'id' => $prospect->id,
            'recorded_by' => $user->id,
            'estimated_amount' => 18000000,
        ]);

        $this->put(route('prospects.update', $prospect), [
            'inquiry_date' => '2026-12-10',
            'lead_source' => 'Utas Thread',
            'name' => 'Prospek Closing',
            'whatsapp' => '081234567890',
            'thread' => 'prospek.thread',
            'instagram' => 'prospek.ig',
            'facebook' => 'prospek.fb',
            'city' => 'Bandung',
            'product_origin' => 'Vodatrip',
            'needs' => 'Dokumentasi gathering kantor',
            'estimated_amount' => '18000000',
            'status' => 'Closing',
            'last_follow_up' => '2026-12-11',
            'notes' => 'Deal.',
        ])
            ->assertRedirect(route('prospects.index'))
            ->assertSessionHas('success', 'Prospek berhasil diperbarui.');

        $this->assertDatabaseHas('prospects', [
            'id' => $prospect->id,
            'name' => 'Prospek Closing',
            'recorded_by' => $user->id,
            'status' => 'Closing',
        ]);

        $this->delete(route('prospects.destroy', $prospect))
            ->assertRedirect(route('prospects.index'))
            ->assertSessionHas('success', 'Prospek berhasil dihapus.');

        $this->assertSoftDeleted('prospects', ['id' => $prospect->id]);
    }

    public function test_owner_can_view_prospects_but_cannot_create_edit_or_delete_them(): void
    {
        $ownerRole = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Owner',
        ]);
        $owner = User::factory()->create([
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);
        $staffRole = Role::query()->create([
            'slug' => 'staff',
            'name' => 'Karyawan',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->id,
            'is_active' => true,
        ]);
        $prospect = Prospect::query()->create([
            'inquiry_date' => '2026-12-10',
            'recorded_by' => $staff->id,
            'name' => 'Prospek untuk Owner',
            'product_origin' => 'Vodatrip',
            'needs' => 'Dokumentasi event',
            'estimated_amount' => 12000000,
            'status' => 'Follow-up',
        ]);

        $this->actingAs($owner)
            ->get(route('prospects.index'))
            ->assertOk()
            ->assertSee(route('prospects.index'), false)
            ->assertSee('Prospek untuk Owner')
            ->assertSee('Mode lihat saja')
            ->assertDontSee(route('prospects.create'), false)
            ->assertDontSee(route('prospects.edit', $prospect), false)
            ->assertDontSee(route('prospects.destroy', $prospect), false);

        $this->get(route('prospects.create'))->assertForbidden();
        $this->get(route('prospects.edit', $prospect))->assertForbidden();
        $this->post(route('prospects.store'), [])->assertForbidden();
        $this->put(route('prospects.update', $prospect), [])->assertForbidden();
        $this->delete(route('prospects.destroy', $prospect))->assertForbidden();

        $this->assertDatabaseHas('prospects', [
            'id' => $prospect->id,
            'name' => 'Prospek untuk Owner',
        ]);
    }

    public function test_batal_prospects_require_a_reason(): void
    {
        $role = Role::query()->create([
            'slug' => 'staff',
            'name' => 'Karyawan',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('prospects.create'))
            ->post(route('prospects.store'), [
                'inquiry_date' => '2026-12-10',
                'name' => 'Prospek Batal',
                'product_origin' => 'Profesional Indonesia',
                'needs' => 'Fotografer event',
                'estimated_amount' => '5000000',
                'status' => 'Batal',
            ])
            ->assertRedirect(route('prospects.create'))
            ->assertSessionHasErrors('lost_reason');

        $this->assertDatabaseMissing('prospects', ['name' => 'Prospek Batal']);
    }
}
