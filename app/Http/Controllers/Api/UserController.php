<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = User::withCount('managedMarkets')
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))->orderBy('name');
        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function show(User $user)
    {
        return response()->json(['data' => $user->load('managedMarkets:id,user_id,name')]);
    }

    public function store(UserRequest $request)
    {
        $user = User::create($request->validated());
        return response()->json(['message' => 'Pengguna dibuat.', 'data' => $user], 201);
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);
        return response()->json(['message' => 'Pengguna diperbarui.', 'data' => $user]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Anda tidak dapat menghapus akun sendiri.'], 409);
        }
        $user->delete();
        return response()->noContent();
    }
}
