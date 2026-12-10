<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NumericMasterValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $tuUser;

    protected function setUp(): void
    {
        parent::setUp();

        $tuRole = Role::create(['name' => 'pegawai_tu']);
        Role::create(['name' => 'guru']);
        Role::create(['name' => 'siswa']);

        $this->tuUser = User::create([
            'role_id' => $tuRole->id,
            'name' => 'Staf TU',
            'email' => 'tu@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);
    }

    public function test_guru_create_and_edit_pages_render_numeric_validation_markup(): void
    {
        $guruUser = User::create([
            'role_id' => Role::where('name', 'guru')->firstOrFail()->id,
            'name' => 'Guru Awal',
            'email' => 'guru.awal@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => '198001012005011001',
            'nama' => 'Guru Awal',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.master.guru.create'))
            ->assertOk()
            ->assertSee('data-numeric-only', false)
            ->assertSee('numeric-warning-nip', false)
            ->assertSee('NIP hanya boleh diisi dengan angka (0-9).');

        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.master.guru.edit', $guru))
            ->assertOk()
            ->assertSee('data-numeric-only', false)
            ->assertSee('numeric-warning-nip', false);
    }

    public function test_guru_store_rejects_non_numeric_nip_and_no_hp(): void
    {
        $response = $this->actingAs($this->tuUser)
            ->post(route('pegawai-tu.master.guru.store'), [
                'email' => 'guru.baru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'nip' => '1980-ABC',
                'nama' => 'Guru Baru',
                'jenis_kelamin' => 'L',
                'no_hp' => '0812-3456',
                'status' => 'aktif',
            ]);

        $response->assertSessionHasErrors(['nip', 'no_hp']);
        $this->assertDatabaseMissing('gurus', ['nama' => 'Guru Baru']);
    }

    public function test_guru_store_and_update_accept_numeric_nip_and_no_hp(): void
    {
        $this->actingAs($this->tuUser)
            ->post(route('pegawai-tu.master.guru.store'), [
                'email' => 'guru.valid@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'nip' => '198501012010011001',
                'nama' => 'Guru Valid',
                'jenis_kelamin' => 'P',
                'no_hp' => '081234567890',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('pegawai-tu.master.guru.index'));

        $guru = Guru::where('nip', '198501012010011001')->firstOrFail();

        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.master.guru.update', $guru), [
                'email' => 'guru.valid@example.com',
                'nip' => '198501012010011002-X',
                'nama' => 'Guru Valid',
                'jenis_kelamin' => 'P',
                'no_hp' => '0812abc',
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors(['nip', 'no_hp']);

        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.master.guru.update', $guru), [
                'email' => 'guru.valid@example.com',
                'nip' => '198501012010011002',
                'nama' => 'Guru Valid Updated',
                'jenis_kelamin' => 'P',
                'no_hp' => '081298765432',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('pegawai-tu.master.guru.index'));

        $this->assertDatabaseHas('gurus', [
            'id' => $guru->id,
            'nip' => '198501012010011002',
            'no_hp' => '081298765432',
        ]);
    }

    public function test_siswa_store_and_update_reject_non_numeric_ids_and_phone(): void
    {
        $this->actingAs($this->tuUser)
            ->post(route('pegawai-tu.master.siswa.store'), [
                'email' => 'siswa.baru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'nis' => '2026-01',
                'nisn' => '009876A',
                'nama' => 'Siswa Baru',
                'jenis_kelamin' => 'L',
                'no_hp_orang_tua' => '0812-999',
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors(['nis', 'nisn', 'no_hp_orang_tua']);

        $siswaUser = User::create([
            'role_id' => Role::where('name', 'siswa')->firstOrFail()->id,
            'name' => 'Siswa Valid',
            'email' => 'siswa.valid@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nis' => '2026001',
            'nisn' => '0098765432',
            'nama' => 'Siswa Valid',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.master.siswa.update', $siswa), [
                'email' => 'siswa.valid@example.com',
                'nis' => '2026001A',
                'nisn' => '0098765432B',
                'nama' => 'Siswa Valid',
                'jenis_kelamin' => 'L',
                'no_hp_orang_tua' => '0812+123',
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors(['nis', 'nisn', 'no_hp_orang_tua']);
    }

    public function test_pegawai_tu_rejects_non_numeric_no_hp_while_allowing_dash_nip(): void
    {
        $this->actingAs($this->tuUser)
            ->post(route('pegawai-tu.master.pegawai-tu.store'), [
                'email' => 'tu.baru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'nip' => '-',
                'nama' => 'TU Baru',
                'jenis_kelamin' => 'L',
                'no_hp' => '0812-abc',
            ])
            ->assertSessionHasErrors(['no_hp'])
            ->assertSessionDoesntHaveErrors(['nip']);
    }
}
