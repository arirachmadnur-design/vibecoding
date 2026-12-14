<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $username, string $role = 'kasir'): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => $username.'@test.local',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_tambah_pengguna_menyimpan_password_bcrypt(): void
    {
        $admin = $this->buatUser('admin_pengguna', 'admin');

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Pengguna Baru',
            'username' => 'pengguna_baru',
            'email' => 'pengguna_baru@test.local',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'kasir',
        ])->assertRedirect(route('pengguna.index'));

        $user = User::where('username', 'pengguna_baru')->firstOrFail();

        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertSame(60, strlen($user->password));
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_ubah_pengguna_tanpa_password_tidak_menimpa_password_lama(): void
    {
        $admin = $this->buatUser('admin_pengguna', 'admin');
        $target = $this->buatUser('target_pengguna');

        $hashLama = $target->password;

        $this->actingAs($admin)->put("/pengguna/{$target->id}", [
            'name' => 'Nama Diubah',
            'username' => $target->username,
            'email' => $target->email,
            'role' => $target->role,
            'is_active' => 1,
        ])->assertRedirect(route('pengguna.index'));

        $target->refresh();

        $this->assertSame($hashLama, $target->password);
        $this->assertTrue(Hash::check('password', $target->password));
    }

    public function test_ubah_pengguna_dengan_password_baru_menghasilkan_bcrypt(): void
    {
        $admin = $this->buatUser('admin_pengguna', 'admin');
        $target = $this->buatUser('target_pengguna');

        $this->actingAs($admin)->put("/pengguna/{$target->id}", [
            'name' => $target->name,
            'username' => $target->username,
            'email' => $target->email,
            'password' => 'barupass123',
            'role' => $target->role,
            'is_active' => 1,
        ])->assertRedirect(route('pengguna.index'));

        $target->refresh();

        $this->assertStringStartsWith('$2y$', $target->password);
        $this->assertTrue(Hash::check('barupass123', $target->password));
        $this->assertFalse(Hash::check('password', $target->password));
    }

    public function test_ganti_password_profil_menghasilkan_bcrypt(): void
    {
        $user = $this->buatUser('profil_user');

        $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'password',
            'password' => 'barupass123',
            'password_confirmation' => 'barupass123',
        ])->assertRedirect(route('profil.index'));

        $user->refresh();

        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertTrue(Hash::check('barupass123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
    }
}
