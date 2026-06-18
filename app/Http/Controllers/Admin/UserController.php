<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            User::query()
                ->when($request->filled('search'), fn($q) =>
                    $q->where('name','like',"%{$request->search}%")
                      ->orWhere('email','like',"%{$request->search}%"))
                ->when($request->filled('role'), fn($q) => $q->where('role', $request->role))
                ->withCount(['orders','products'])
                ->latest()->paginate($request->get('per_page', 20))
        );
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->loadCount(['orders','products']));
    }

    public function ban(User $user): JsonResponse
    {
        if ($user->isAdmin())
            return response()->json(['message' => 'Cannot ban an admin'], 422);

        $user->update(['is_banned' => !$user->is_banned]);
        $action = $user->is_banned ? 'banned' : 'unbanned';

        return response()->json(['message' => "User {$action}", 'user' => $user]);
    }

    // كان PUT → صار POST — نقرأ الـ method من الـ body
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => ['required', Rule::in(['admin','seller','customer'])],
        ]);

        $user->update(['role' => $request->role]);

        return response()->json(['message' => 'Role updated', 'user' => $user]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->isAdmin())
            return response()->json(['message' => 'Cannot delete admin'], 422);

        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }
}
