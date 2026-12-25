<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asesmens;
use App\Models\Sertifikasi;
use App\Services\AsesmenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AsesmenController extends Controller
{
    protected AsesmenService $service;

    public function __construct(AsesmenService $service)
    {
        $this->service = $service;
    }

    public function listMahasiswa(
        Request $request,
        Sertifikasi $sertifikasi
    ) {
        $result = $this->service->getMahasiswa(
            $request,
            $sertifikasi
        );

        return response()->json(
            $result['status']
                ? $result['data']
                : ['message' => $result['message']],
            $result['code'] ?? 200
        );
    }

    public function bulkInput(Request $request)
    {
        $validated = $request->validate([
            'sertifikasi_id' => 'required|exists:sertifikasi,id',
            'tanggal_asesmen' => 'required|date',

            'asesmens' => 'required|array',

            'asesmens.*.user_id' =>
            'required|exists:users,id',

            'asesmens.*.status_kompetensi' =>
            'required|in:Kompeten,Tidak Kompeten,Tidak Hadir',

            'asesmens.*.catatan' =>
            'nullable|string',

            'asesmens.*.bukti_pendukung' =>
            'nullable|file|mimes:pdf,png,jpg,jpeg|max:5120',
        ]);

        $result = $this->service->bulkInput(
            $request,
            $validated
        );

        return response()->json([
            'message' => $result['message']
        ], $result['code']);
    }

    public function downloadBukti(Request $request, Asesmens $asesmen)
    {
        $user = $request->user();
        $isOwner = $user->role === 'mahasiswa' && (int) $asesmen->user_id === (int) $user->id;
        $isAdmin = $user->role === 'admin';
        $isAssignedInstruktur = $user->role === 'instruktur' && DB::table('instruktur_prodi')
            ->where('instruktur_id', $user->id)
            ->where('prodi_id', $asesmen->sertifikasi->prodi_id)
            ->exists();

        if (!$isOwner && !$isAdmin && !$isAssignedInstruktur) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$asesmen->bukti_pendukung || !Storage::disk('local')->exists('bukti-sertifikasi/' . $asesmen->bukti_pendukung)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk('local')->response('bukti-sertifikasi/' . $asesmen->bukti_pendukung);
    }
}
