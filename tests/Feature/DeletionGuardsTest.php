<?php

namespace Tests\Feature;

use App\Models\Asesmens;
use App\Models\Prodi;
use App\Models\Sertifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeletionGuardsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }

    private function makeSertifikasi(Prodi $prodi): Sertifikasi
    {
        return Sertifikasi::create([
            'prodi_id' => $prodi->id,
            'nama_sertifikasi' => 'Uji Kompetensi',
            'lembaga' => 'LSP',
            'level' => 'Nasional',
            'tanggal_sertifikasi' => now(),
            'scheme_code' => 'SCM-' . uniqid(),
            'status' => true,
        ]);
    }

    public function test_sertifikasi_with_asesmen_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $sertifikasi = $this->makeSertifikasi($prodi);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id]);
        $instruktur = User::factory()->create(['role' => 'instruktur']);
        Asesmens::create([
            'user_id' => $mahasiswa->id,
            'sertifikasi_id' => $sertifikasi->id,
            'instruktur_id' => $instruktur->id,
        ]);

        $response = $this->deleteJson("/api/sertifikasi/{$sertifikasi->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('sertifikasi', ['id' => $sertifikasi->id]);
    }

    public function test_sertifikasi_without_asesmen_can_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $sertifikasi = $this->makeSertifikasi($prodi);

        $response = $this->deleteJson("/api/sertifikasi/{$sertifikasi->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('sertifikasi', ['id' => $sertifikasi->id]);
    }

    public function test_user_with_asesmen_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $sertifikasi = $this->makeSertifikasi($prodi);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id]);
        $instruktur = User::factory()->create(['role' => 'instruktur']);
        Asesmens::create([
            'user_id' => $mahasiswa->id,
            'sertifikasi_id' => $sertifikasi->id,
            'instruktur_id' => $instruktur->id,
        ]);

        $response = $this->deleteJson("/api/users/{$mahasiswa->id}");
        $response->assertStatus(409);

        $response = $this->deleteJson("/api/users/{$instruktur->id}");
        $response->assertStatus(409);
    }

    public function test_user_with_audit_log_cannot_be_deleted(): void
    {
        $admin = $this->actingAsAdmin();
        \App\Models\AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'create',
            'table_name' => 'users',
            'record_id' => 1,
            'created_at' => now(),
        ]);

        $response = $this->deleteJson("/api/users/{$admin->id}");

        $response->assertStatus(409);
    }

    public function test_user_without_relations_is_deleted_and_detached(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $instruktur = User::factory()->create(['role' => 'instruktur']);
        $instruktur->prodiYangDiampu()->sync([$prodi->id]);
        $instruktur->createToken('test');

        $response = $this->deleteJson("/api/users/{$instruktur->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $instruktur->id]);
        $this->assertDatabaseMissing('instruktur_prodi', ['instruktur_id' => $instruktur->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_prodi_used_by_sertifikasi_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $this->makeSertifikasi($prodi);

        $this->deleteJson("/api/prodi/{$prodi->id}")->assertStatus(409);
    }

    public function test_prodi_used_by_mahasiswa_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id]);

        $this->deleteJson("/api/prodi/{$prodi->id}")->assertStatus(409);
    }

    public function test_prodi_used_by_instruktur_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $instruktur = User::factory()->create(['role' => 'instruktur']);
        $instruktur->prodiYangDiampu()->sync([$prodi->id]);

        $this->deleteJson("/api/prodi/{$prodi->id}")->assertStatus(409);
    }

    public function test_unused_prodi_can_be_deleted(): void
    {
        $this->actingAsAdmin();
        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);

        $this->deleteJson("/api/prodi/{$prodi->id}")->assertStatus(200);
    }

    public function test_login_is_throttled_after_5_attempts_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@mail.com', 'password' => 'wrong']);
        }

        $response = $this->postJson('/api/login', ['email' => 'x@mail.com', 'password' => 'wrong']);

        $response->assertStatus(429);
    }
}
