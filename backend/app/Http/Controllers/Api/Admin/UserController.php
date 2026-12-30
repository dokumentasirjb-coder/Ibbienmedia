<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->withCount('loans')
            ->latest();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['sometimes', 'string', 'in:admin,member'],
            'is_active' => ['sometimes', 'boolean'],
            'department' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        if ($user->id === $request->user()->id) {
            if (isset($validated['role']) && $validated['role'] !== 'admin') {
                return response()->json([
                    'message' => 'Anda tidak dapat menurunkan role akun Anda sendiri.',
                ], 422);
            }

            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                return response()->json([
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ], 422);
            }
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->loadCount('loans'),
        ]);
    }
}
