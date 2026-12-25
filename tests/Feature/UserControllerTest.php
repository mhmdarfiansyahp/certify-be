<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }

    public function test_update_without_password_keeps_old_hash(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['password' => Hash::make('original')]);
        $originalHash = $user->password;

        $response = $this->putJson("/api/users/{$user->id}", [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'status' => true,
        ]);

        $response->assertStatus(200);
        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_update_with_password_changes_hash(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['password' => Hash::make('original')]);

        $this->putJson("/api/users/{$user->id}", [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'status' => true,
            'password' => 'newpassword',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('newpassword', $user->fresh()->password));
    }

    public function test_deactivating_user_revokes_tokens(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $user->createToken('api-token');

        $this->putJson("/api/users/{$user->id}", [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'status' => false,
        ])->assertStatus(200);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_new_instruktur_is_linked_to_prodi(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);

        $response = $this->postJson('/api/users', [
            'name' => 'Instruktur Baru',
            'username' => 'instruktur-baru',
            'email' => 'instruktur-baru@mail.com',
            'password' => 'password',
            'role' => 'instruktur',
            'prodi_id' => $prodi->id,
        ]);

        $response->assertStatus(201);
        $user = User::where('email', 'instruktur-baru@mail.com')->firstOrFail();
        $this->assertDatabaseHas('instruktur_prodi', [
            'instruktur_id' => $user->id,
            'prodi_id' => $prodi->id,
        ]);
        $this->assertNull($user->prodi_id);
    }
}
