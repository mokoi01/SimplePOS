<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    // 1. Halaman daftar user & endpoint AJAX Yajra DataTables
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::withCount('transactions')->select('users.*');

            if (!$request->has('order')) {
                $users->latest();
            }

            return DataTables::of($users)
                ->addIndexColumn()
                ->editColumn('role', function ($row) {
                    return match ($row->role) {
                        User::ROLE_ADMIN => '<span class="badge bg-dark">Super Admin</span>',
                        User::ROLE_MANAGER => '<span class="badge bg-primary">Manager</span>',
                        default => '<span class="badge bg-info text-dark">Kasir</span>',
                    };
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('users.edit', $row->id);
                    $buttons = '<a href="' . $editUrl . '" class="btn btn-sm btn-warning">Edit</a>';

                    // Sembunyikan tombol hapus untuk akun yang sedang login
                    if ((int) $row->id !== (int) Auth::id()) {
                        $deleteUrl = route('users.destroy', $row->id);
                        $csrf = csrf_field();
                        $method = method_field('DELETE');

                        $buttons .= '
                            <form action="' . $deleteUrl . '" method="POST" class="d-inline" onsubmit="return confirm(\'Yakin ingin menghapus user ini?\')">
                                ' . $csrf . '
                                ' . $method . '
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        ';
                    }

                    return $buttons;
                })
                // Jika nanti karakter khusus di username tampil ter-escape dua kali di frontend, tambahkan 'username' di sini
                ->rawColumns(['role', 'action'])
                ->make(true);
        }

        return view('users.index');
    }

    // 2. Form tambah user
    public function create()
    {
        return view('users.create');
    }

    // 3. Simpan user baru
    public function store(Request $request)
    {
        $request->merge([
            'username' => trim((string) $request->username),
            'email' => strtolower(trim((string) $request->email)),
        ]);

        $validated = $request->validate([
            'username' => 'required|string|max:100|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:admin,manager,cashier',
        ], $this->validationMessages());

        User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return redirect()->route('users.index')
            ->with('success', 'User berhasil ditambahkan!');
    }

    // 4. Form edit user
    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    // 5. Update data user (password opsional saat edit)
    public function update(Request $request, User $user)
    {
        $request->merge([
            'username' => trim((string) $request->username),
            'email' => strtolower(trim((string) $request->email)),
        ]);

        $validated = $request->validate([
            'username' => 'required|string|max:100|unique:users,username,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'role' => 'required|in:admin,manager,cashier',
        ], $this->validationMessages());

        // Cegah admin menurunkan role akun sendiri agar tidak terkunci dari halaman user
        if ((int) $user->id === (int) Auth::id() && $validated['role'] !== User::ROLE_ADMIN) {
            return back()
                ->withInput()
                ->withErrors(['role' => 'Anda tidak bisa menurunkan role akun Super Admin sendiri.']);
        }

        $data = [
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')
            ->with('success', 'User berhasil diperbarui!');
    }

    // 6. Hapus user
    public function destroy(User $user)
    {
        if ((int) $user->id === (int) Auth::id()) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak bisa menghapus akun yang sedang digunakan.');
        }

        if ($user->transactions()->exists()) {
            return redirect()->route('users.index')
                ->with('error', 'User tidak bisa dihapus karena sudah memiliki riwayat transaksi.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User berhasil dihapus!');
    }

    private function validationMessages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role harus admin, manager, atau cashier.',
        ];
    }
}