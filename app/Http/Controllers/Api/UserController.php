<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Frontend butuh ID prodi instruktur untuk mengisi form edit.
        $users = User::with('prodiYangDiampu:id')->get()->map(fn (User $user) => [
            ...$user->withoutRelations()->toArray(),
            'prodiYangDiampu' => $user->prodiYangDiampu->pluck('id')->all(),
        ]);

        return response()->json($users);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string',
            'role' => ['required', Rule::in(['admin', 'instruktur', 'mahasiswa'])],
            'prodi_id' => 'nullable|exists:prodi,id',
            'nim' => 'nullable|string|max:20|unique:users,nim',
            'nip' => 'nullable|string|max:20|unique:users,nip',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                // instruktur-prodi lives in the instruktur_prodi pivot, not this column
                'prodi_id' => $data['role'] === 'instruktur' ? null : ($data['prodi_id'] ?? null),
                'status' => true,
                'nim' => $data['nim'] ?? null,
                'nip' => $data['nip'] ?? null,
            ]);

            if ($data['role'] === 'instruktur' && !empty($data['prodi_id'])) {
                $user->prodiYangDiampu()->sync([$data['prodi_id']]);
            }

            return $user;
        });

        return response()->json([
            'message' => 'User created successfully',
            'data' => $user
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return response()->json(User::findOrFail($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'password' => 'nullable|string',
            'role' => ['required', Rule::in(['admin', 'instruktur', 'mahasiswa'])],
            'prodi_id' => 'nullable|exists:prodi,id',
            'status' => 'required|boolean',
            'nim' => ['nullable', 'string', 'max:20', Rule::unique('users', 'nim')->ignore($id)],
            'nip' => ['nullable', 'string', 'max:20', Rule::unique('users', 'nip')->ignore($id)],
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'role' => $data['role'],
                'prodi_id' => $data['role'] === 'instruktur' ? null : ($data['prodi_id'] ?? null),
                'status' => $data['status'],
                'nim' => $data['nim'] ?? null,
                'nip' => $data['nip'] ?? null,
                ...(!empty($data['password']) ? ['password' => Hash::make($data['password'])] : []),
            ]);

            if ($data['role'] === 'instruktur' && !empty($data['prodi_id'])) {
                $user->prodiYangDiampu()->sync([$data['prodi_id']]);
            }

            // User yang dinonaktifkan harus langsung keluar dari semua sesi.
            if (!$user->status) {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'User updated successfully',
            'data' => $user->fresh()
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        if (
            $user->asesmenMahasiswa()->exists()
            || $user->asesmenSebagaiInstruktur()->exists()
            || $user->auditLogs()->exists()
        ) {
            return response()->json([
                'message' => 'User cannot be deleted because it still has assessment or audit log data.'
            ], 409);
        }

        try {
            DB::transaction(function () use ($user) {
                $user->prodiYangDiampu()->detach();
                $user->tokens()->delete();
                $user->delete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['message' => 'Failed to delete user.'], 500);
        }

        return response()->json(['message' => 'User deleted successfully']);
    }
}
