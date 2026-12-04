<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\SkemaSertifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('admin.profil.show', [
            'title' => 'Profil Administrator',
            'user' => $user,
            'stats' => [
                'aksi' => LogAktivitas::where('user_id', $user->id)->count(),
                'skema' => SkemaSertifikasi::where('status', 'aktif')->count(),
                'hari' => (int) floor($user->created_at->diffInDays(now())),
            ],
            'logs' => LogAktivitas::with('user:id,name')->latest('id')->limit(5)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nik' => ['nullable', 'digits:16'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'unit_kerja' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email resmi wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'nik.digits' => 'NIK harus berupa 16 digit angka.',
            'phone.max' => 'Nomor HP maksimal 20 karakter.',
        ]);

        $emailBerubah = $data['email'] !== $user->email;

        $user->fill($data);

        if ($emailBerubah) {
            $user->email_verified_at = null; // email baru belum terverifikasi
        }

        $user->save();

        return redirect()->route('admin.profil')->with('success', 'Biodata profil berhasil diperbarui.');
    }

    public function sandi(Request $request): RedirectResponse
    {
        $request->validateWithBag('sandi', [
            'sandi_lama' => ['required', 'current_password'],
            'sandi_baru' => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/\d/', 'confirmed', 'different:sandi_lama'],
        ], [
            'sandi_lama.required' => 'Kata sandi saat ini wajib diisi.',
            'sandi_lama.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'sandi_baru.required' => 'Kata sandi baru wajib diisi.',
            'sandi_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'sandi_baru.regex' => 'Kata sandi baru harus berupa kombinasi huruf dan angka.',
            'sandi_baru.confirmed' => 'Pengulangan kata sandi baru tidak cocok.',
            'sandi_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->forceFill([
            'password' => $request->input('sandi_baru'),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('admin.profil')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function foto(Request $request): RedirectResponse
    {
        $request->validateWithBag('foto', [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'foto.required' => 'Pilih berkas foto terlebih dahulu.',
            'foto.image' => 'Berkas harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
            'foto.uploaded' => 'Unggahan gagal. Pastikan ukuran foto tidak melebihi 2MB.',
        ]);

        $user = $request->user();
        $lama = $user->foto_profil;

        $user->update(['foto_profil' => $request->file('foto')->store('foto-profil', 'public')]);

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route('admin.profil')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
            $user->update(['foto_profil' => null]);
        }

        return redirect()->route('admin.profil')->with('success', 'Foto profil dihapus.');
    }
}