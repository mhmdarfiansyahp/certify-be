<?php

namespace Tests\Feature;

use App\Models\Asesmens;
use App\Models\Prodi;
use App\Models\Sertifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AsesmenBuktiAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;
    private User $instrukturAssigned;
    private User $instrukturOther;

    private function makeAsesmenWithFile(): Asesmens
    {
        Storage::fake('local');

        $prodi = Prodi::create(['nama_prodi' => 'Teknik Informatika']);
        $sertifikasi = Sertifikasi::create([
            'prodi_id' => $prodi->id,
            'nama_sertifikasi' => 'Uji Kompetensi',
            'lembaga' => 'LSP',
            'level' => 'Nasional',
            'tanggal_sertifikasi' => now(),
            'scheme_code' => 'SCM-' . uniqid(),
            'status' => true,
        ]);
        $this->mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'prodi_id' => $prodi->id]);
        $this->instrukturAssigned = User::factory()->create(['role' => 'instruktur']);
        $this->instrukturAssigned->prodiYangDiampu()->sync([$prodi->id]);
        $this->instrukturOther = User::factory()->create(['role' => 'instruktur']);

        $file = UploadedFile::fake()->create('bukti.pdf', 10);
        $path = $file->store('bukti-sertifikasi', 'local');

        return Asesmens::create([
            'user_id' => $this->mahasiswa->id,
            'sertifikasi_id' => $sertifikasi->id,
            'instruktur_id' => $this->instrukturAssigned->id,
            'status_kompetensi' => 'Kompeten',
            'bukti_pendukung' => basename($path),
        ]);
    }

    public function test_owning_mahasiswa_can_download(): void
    {
        $asesmen = $this->makeAsesmenWithFile();
        Sanctum::actingAs($this->mahasiswa, ['*']);

        $this->getJson("/api/asesmen/{$asesmen->id}/bukti")->assertStatus(200);
    }

    public function test_other_mahasiswa_cannot_download(): void
    {
        $asesmen = $this->makeAsesmenWithFile();
        $other = User::factory()->create(['role' => 'mahasiswa']);
        Sanctum::actingAs($other, ['*']);

        $this->getJson("/api/asesmen/{$asesmen->id}/bukti")->assertStatus(403);
    }

    public function test_assigned_instruktur_can_download(): void
    {
        $asesmen = $this->makeAsesmenWithFile();
        Sanctum::actingAs($this->instrukturAssigned, ['*']);

        $this->getJson("/api/asesmen/{$asesmen->id}/bukti")->assertStatus(200);
    }

    public function test_unassigned_instruktur_cannot_download(): void
    {
        $asesmen = $this->makeAsesmenWithFile();
        Sanctum::actingAs($this->instrukturOther, ['*']);

        $this->getJson("/api/asesmen/{$asesmen->id}/bukti")->assertStatus(403);
    }

    public function test_admin_can_download(): void
    {
        $asesmen = $this->makeAsesmenWithFile();
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['*']);

        $this->getJson("/api/asesmen/{$asesmen->id}/bukti")->assertStatus(200);
    }
}
