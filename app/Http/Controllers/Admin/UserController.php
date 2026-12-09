<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// Admin mengelola akun: menambah admin baru, mereset kata sandi yang lupa, mengubah peran
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%' . $request->q . '%')
                  ->orWhere('email', 'like', '%' . $request->q . '%');
            }))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    // Tambah admin baru (admin menentukan kata sandi awal, lalu diberikan ke orangnya)
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'min:6'],
        ], [
            'email.unique'  => 'Email sudah terdaftar.',
            'password.min'  => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create($data + ['role' => 'admin']);

        return back()->with('success', "Admin {$data['name']} berhasil ditambahkan. Berikan kata sandi awalnya kepada yang bersangkutan.");
    }

    // Reset kata sandi akun yang lupa (admin menetapkan kata sandi sementara)
    public function resetPassword(Request $request, User $user)
    {
        $request->validate(['password' => ['required', 'min:6']], [
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user->forceFill(['password' => $request->password])
            ->setRememberToken(Str::random(60));
        $user->save();

        return back()->with('success', "Kata sandi {$user->email} berhasil direset. Sampaikan kata sandi sementara itu kepadanya dan minta segera menggantinya di menu Profil.");
    }

    // Jadikan admin / kembalikan jadi pelanggan (tidak boleh mengubah peran diri sendiri)
    public function toggleRole(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa mengubah peran akun Anda sendiri.');
        }

        $user->update(['role' => $user->isAdmin() ? 'user' : 'admin']);

        return back()->with('success', "{$user->name} sekarang berperan sebagai " . ($user->isAdmin() ? 'admin' : 'pelanggan') . '.');
    }
}
