<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return view('users.index', [
            'users' => User::query()
                ->when($request->input('visibility', 'active') !== 'all', fn ($query) => $query->where('is_active', $request->input('visibility', 'active') !== 'inactive'))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search');
                    $query->where(fn ($subQuery) => $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
                })
                ->when($request->filled('role'), fn ($query) => $query->where('role', $request->input('role')))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                ->orderBy('is_active', 'desc')
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'roles' => $this->roles(),
        ]);
    }

    public function create()
    {
        return view('users.create', ['roles' => $this->roles()]);
    }

    public function store(Request $request)
    {
        $user = User::create($this->validatedData($request));

        AuditLog::record('user.create', 'User ditambahkan: '.$user->email, $user);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => $this->roles(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validatedData($request, $user);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        AuditLog::record('user.update', 'User diperbarui: '.$user->email, $user);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menghapus akun sendiri.']);
        }

        AuditLog::record('user.deactivate', 'User dinonaktifkan: '.$user->email, $user);

        $user->update(['is_active' => false]);

        return redirect()->route('users.index')->with('success', 'User berhasil dinonaktifkan.');
    }

    public function trash()
    {
        return view('users.trash', [
            'users' => User::onlyTrashed()->latest('deleted_at')->paginate(10),
        ]);
    }

    public function restore(int $user)
    {
        $trashedUser = User::onlyTrashed()->findOrFail($user);
        $trashedUser->restore();

        AuditLog::record('user.restore', 'User direstore: '.$trashedUser->email, $trashedUser);

        return redirect()->route('users.trash')->with('success', 'User berhasil direstore.');
    }

    public function forceDelete(int $user)
    {
        $trashedUser = User::onlyTrashed()->findOrFail($user);
        AuditLog::record('user.force_delete', 'User dihapus permanen: '.$trashedUser->email, $trashedUser);
        $trashedUser->forceDelete();

        return redirect()->route('users.trash')->with('success', 'User berhasil dihapus permanen.');
    }

    public function approve(User $user)
    {
        $user->update(['status' => 'approved']);

        AuditLog::record('user.approve', 'User disetujui: '.$user->email, $user);

        return back()->with('success', 'User berhasil disetujui.');
    }

    public function reject(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menolak akun sendiri.']);
        }

        $user->update(['status' => 'rejected']);

        AuditLog::record('user.reject', 'User ditolak: '.$user->email, $user);

        return back()->with('success', 'User berhasil ditolak.');
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        $userId = $user?->id ?? 'NULL';
        $passwordRules = $user ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'];

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$userId],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'is_active' => ['required', 'boolean'],
            'password' => $passwordRules,
        ]);
    }

    private function roles(): array
    {
        return [
            'admin' => 'Admin',
            'pengelola' => 'Pengelola',
            'pengguna' => 'Pengguna',
            'verifikator' => 'Verifikator',
        ];
    }
}
