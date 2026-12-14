<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(array $override = []): User
    {
        return User::create(array_merge([
            'name' => 'User Auth',
            'username' => 'userauth',
            'email' => 'userauth@test.local',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ], $override));
    }

    public function test_admin_dapat_login_dan_diarahkan_ke_dashboard(): void
    {
        $admin = $this->buatUser();

        $this->post('/login', [
            'identifier' => $admin->username,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);
        $this->get('/')->assertOk();
    }

    public function test_kasir_dapat_login_dan_diarahkan_ke_dashboard(): void
    {
        $kasir = $this->buatUser([
            'username' => 'kasirauth',
            'email' => 'kasirauth@test.local',
            'role' => 'kasir',
        ]);

        $this->post('/login', [
            'identifier' => $kasir->username,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($kasir);
        $this->get('/')->assertOk();
    }

    public function test_login_dengan_email_juga_berhasil(): void
    {
        $kasir = $this->buatUser([
            'username' => 'kasirauth',
            'email' => 'kasirauth@test.local',
            'role' => 'kasir',
        ]);

        $this->post('/login', [
            'identifier' => $kasir->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($kasir);
    }

    public function test_password_salah_gagal_tanpa_error_500(): void
    {
        $user = $this->buatUser();

        $this->from('/login')->post('/login', [
            'identifier' => $user->username,
            'password' => 'salah',
        ])->assertStatus(302)
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Username atau password salah.',
            ]);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak_dengan_pesan_jelas(): void
    {
        $user = $this->buatUser(['is_active' => false]);

        $this->from('/login')->post('/login', [
            'identifier' => $user->username,
            'password' => 'password',
        ])->assertStatus(302)
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Akun Anda dinonaktifkan. Hubungi admin koperasi.',
            ]);

        $this->assertGuest();
    }

    public function test_hash_password_tidak_valid_tidak_menyebabkan_error_500(): void
    {
        Log::spy();

        // Simulasi data lama yang dimasukkan tanpa cast 'hashed' (bukan bcrypt).
        DB::table('users')->insert([
            'name' => 'User Legacy',
            'username' => 'legacy',
            'email' => 'legacy@test.local',
            'password' => '/cKJpLdRlnuH.DFwbxYQS6upae0X9CmS8NM/KR2nPO',
            'role' => 'admin',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from('/login')->post('/login', [
            'identifier' => 'legacy',
            'password' => 'password',
        ])->assertStatus(302)
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Username atau password salah.',
            ]);

        $this->assertGuest();
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_logout_mengakhiri_session(): void
    {
        $user = $this->buatUser();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_seeder_menghasilkan_password_bcrypt_yang_valid(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'kasir', 'kasir2'] as $username) {
            $user = User::where('username', $username)->firstOrFail();

            $this->assertStringStartsWith('$2y$', $user->password);
            $this->assertSame(60, strlen($user->password));
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }
}
