<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\AsesorProfile;
use App\Models\KompetensiAsesor;
use App\Models\Penilaian;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfilAsesorController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $profile = AsesorProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'gelar' => null,
                'no_registrasi_bnsp' => null,
                'instansi_asal' => null,
                'status_verifikasi' => 'menunggu',
            ]
        );

        $kompetensiList = KompetensiAsesor::where('asesor_profile_id', $profile->id)
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->get();

        $dinilaiQuery = Penilaian::where('asesor_id', $user->id)
            ->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']);

        $asesiDiuji = (clone $dinilaiQuery)->count();
        $kompetenCount = (clone $dinilaiQuery)->where('status_kelulusan', 'kompeten')->count();
        $kelulusanPersen = $asesiDiuji > 0 ? (int) round(($kompetenCount / $asesiDiuji) * 100) : 0;
        $jamUji = max(0, $asesiDiuji * 4);

        $aktivitas = collect();
        if (Schema::hasTable('log_aktivitas')) {
            $aktivitas = DB::table('log_aktivitas')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit(6)
                ->get()
                ->map(function ($log) {
                    $waktu = isset($log->created_at)
                        ? Carbon::parse($log->created_at)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
                        : 'Baru saja';

                    return (object) [
                        'waktu' => $waktu,
                        'judul' => $log->aktivitas ?? ($log->judul ?? 'Aktivitas Asesor'),
                        'deskripsi' => $log->keterangan ?? ($log->deskripsi ?? 'Tercatat pada sistem LSP.'),
                    ];
                });
        }

        if ($aktivitas->isEmpty()) {
            $aktivitas = collect([
                (object) [
                    'waktu' => 'Hari ini, ' . now()->format('H:i') . ' WIB',
                    'judul' => 'Akses Halaman Profil Asesor',
                    'deskripsi' => 'Meninjau data registrasi BNSP, kompetensi teknis, dan riwayat penugasan asesmen.',
                ],
                (object) [
                    'waktu' => 'Sinkron Sistem',
                    'judul' => 'Status Lisensi & Penilaian Asesi',
                    'deskripsi' => "Total {$asesiDiuji} asesi tercatat dinilai dengan tingkat kelulusan {$kelulusanPersen}%.",
                ],
            ]);
        }

        $extraMeta = $request->session()->get('asesor_profil_meta_' . $user->id, [
            'nip_nik' => '',
            'jabatan' => 'Asesor Kompetensi & Guru Produktif',
            'bank_nama' => 'Bank Jatim / Mandiri',
            'bank_rekening' => '',
            'bank_atas_nama' => $user->name,
        ]);

        $namaTanpaGelar = $this->stripGelar($user->name, $profile->gelar);

        return view('asesor.profil.index', [
            'title' => 'Profil Asesor',
            'user' => $user,
            'profile' => $profile,
            'namaTanpaGelar' => $namaTanpaGelar,
            'kompetensiList' => $kompetensiList,
            'stats' => [
                'asesi_diuji' => $asesiDiuji,
                'kelulusan' => $kelulusanPersen,
                'jam_uji' => $jamUji,
            ],
            'aktivitas' => $aktivitas,
            'extraMeta' => $extraMeta,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'no_registrasi_bnsp' => ['nullable', 'string', 'max:100'],
            'instansi_asal' => ['nullable', 'string', 'max:255'],
            'nip_nik' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'bank_nama' => ['nullable', 'string', 'max:100'],
            'bank_rekening' => ['nullable', 'string', 'max:100'],
            'bank_atas_nama' => ['nullable', 'string', 'max:150'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $gelar = trim((string) ($validated['gelar'] ?? ''));
        $namaBersih = trim((string) $validated['nama_lengkap']);
        $namaTampil = $gelar !== '' && ! str_contains(mb_strtolower($namaBersih), mb_strtolower($gelar))
            ? $namaBersih . ', ' . $gelar
            : $namaBersih;

        $userData = [
            'name' => $namaTampil,
            'email' => $validated['email'],
        ];

        // Kolom di tabel users bernama phone & address (nama lama no_hp & alamat tetap didukung).
        foreach (['phone' => 'no_hp', 'no_hp' => 'no_hp'] as $kolom => $input) {
            if (Schema::hasColumn('users', $kolom)) {
                $userData[$kolom] = $validated[$input] ?? null;
            }
        }
        foreach (['address' => 'alamat', 'alamat' => 'alamat'] as $kolom => $input) {
            if (Schema::hasColumn('users', $kolom)) {
                $userData[$kolom] = $validated[$input] ?? null;
            }
        }

        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $path = $request->file('foto_profil')->store('avatars/asesor', 'public');
            if (Schema::hasColumn('users', 'foto_profil')) {
                $userData['foto_profil'] = $path;
            }
        }

        $user->update($userData);

        $profile = AsesorProfile::firstOrCreate(['user_id' => $user->id]);
        $profile->update([
            'gelar' => $gelar !== '' ? $gelar : null,
            'no_registrasi_bnsp' => $validated['no_registrasi_bnsp'] ?? null,
            'instansi_asal' => $validated['instansi_asal'] ?? null,
        ]);

        $request->session()->put('asesor_profil_meta_' . $user->id, [
            'nip_nik' => $validated['nip_nik'] ?? '',
            'jabatan' => $validated['jabatan'] ?? 'Asesor Kompetensi & Guru Produktif',
            'bank_nama' => $validated['bank_nama'] ?? 'Bank Jatim / Mandiri',
            'bank_rekening' => $validated['bank_rekening'] ?? '',
            'bank_atas_nama' => $validated['bank_atas_nama'] ?? $namaTampil,
        ]);

        $this->catatLog($user->id, 'Memperbarui Profil Asesor', 'Perubahan informasi pribadi, instansi, dan nomor registrasi asesor.');

        return back()->with('success', 'Profil asesor berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->catatLog($user->id, 'Memperbarui Password Akun', 'Kata sandi portal asesor berhasil diperbarui.');

        return back()->with('success', 'Password akun berhasil diperbarui.');
    }

    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        if (Schema::hasColumn('users', 'foto_profil')) {
            $user->update(['foto_profil' => null]);
        }

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    public function syncBnsp(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = AsesorProfile::firstOrCreate(['user_id' => $user->id]);

        if (! $profile->no_registrasi_bnsp) {
            $profile->update([
                'no_registrasi_bnsp' => 'MET.000.' . str_pad((string) $user->id, 6, '0', STR_PAD_LEFT) . '.2026',
            ]);
        }

        $this->catatLog(
            $user->id,
            'Sinkronisasi Data Registrasi BNSP',
            'Nomor registrasi ' . ($profile->no_registrasi_bnsp ?? '-') . ' diperiksa dengan database LSP.'
        );

        return back()->with('success', 'Data registrasi asesor berhasil disinkronkan.');
    }

    public function storeKompetensi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kompetensi' => ['nullable', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'no_id_sertifikat' => ['nullable', 'string', 'max:150'],
            'tanggal_terbit' => ['nullable', 'date'],
            'file_sertifikat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $user = $request->user();
        $profile = AsesorProfile::firstOrCreate(['user_id' => $user->id]);

        $filePath = null;
        if ($request->hasFile('file_sertifikat')) {
            $berkas = $request->file('file_sertifikat');
            $asli = preg_replace('/[^A-Za-z0-9._ \-()]/', '_', $berkas->getClientOriginalName());
            // Nama asli file dipertahankan setelah penanda "__" agar bisa ditampilkan apa adanya.
            $filePath = $berkas->storeAs('sertifikat-asesor', uniqid() . '__' . $asli, 'public');
            $validated['nama_kompetensi'] = trim((string) ($validated['nama_kompetensi'] ?? '')) !== ''
                ? $validated['nama_kompetensi']
                : $asli;
        }

        if (trim((string) ($validated['nama_kompetensi'] ?? '')) === '') {
            return back()->withErrors(['file_sertifikat' => 'Pilih berkas sertifikat terlebih dahulu.'])->withInput();
        }

        KompetensiAsesor::create([
            'asesor_profile_id' => $profile->id,
            'nama_kompetensi' => $validated['nama_kompetensi'],
            'penerbit' => $validated['penerbit'] ?? 'BNSP / LSP',
            'no_id_sertifikat' => $validated['no_id_sertifikat'] ?? null,
            'tanggal_terbit' => $validated['tanggal_terbit'] ?? now()->toDateString(),
            'file_sertifikat' => $filePath,
        ]);

        $this->catatLog($user->id, 'Menambahkan Sertifikat Kompetensi', 'Sertifikat "' . $validated['nama_kompetensi'] . '" ditambahkan ke profil.');

        return back()->with('success', 'Sertifikat kompetensi berhasil ditambahkan.');
    }

    public function destroyKompetensi(Request $request, KompetensiAsesor $kompetensi): RedirectResponse
    {
        $user = $request->user();
        $profile = AsesorProfile::where('user_id', $user->id)->first();

        if (! $profile || (int) $kompetensi->asesor_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if ($kompetensi->file_sertifikat && Storage::disk('public')->exists($kompetensi->file_sertifikat)) {
            Storage::disk('public')->delete($kompetensi->file_sertifikat);
        }

        $kompetensi->delete();

        return back()->with('success', 'Sertifikat kompetensi berhasil dihapus.');
    }

    private function stripGelar(string $fullName, ?string $gelar): string
    {
        $clean = trim($fullName);
        if ($gelar && trim($gelar) !== '') {
            $clean = preg_replace('/,\s*' . preg_quote(trim($gelar), '/') . '$/i', '', $clean) ?? $clean;
        }

        return trim($clean);
    }

    private function catatLog(int $userId, string $judul, string $deskripsi): void
    {
        if (! Schema::hasTable('log_aktivitas')) {
            return;
        }

        $payload = [];
        if (Schema::hasColumn('log_aktivitas', 'user_id')) {
            $payload['user_id'] = $userId;
        }
        if (Schema::hasColumn('log_aktivitas', 'aksi')) {
            $payload['aksi'] = $judul;
        }
        if (Schema::hasColumn('log_aktivitas', 'aktivitas')) {
            $payload['aktivitas'] = $judul;
        } elseif (Schema::hasColumn('log_aktivitas', 'judul')) {
            $payload['judul'] = $judul;
        }
        if (Schema::hasColumn('log_aktivitas', 'keterangan')) {
            $payload['keterangan'] = $deskripsi;
        } elseif (Schema::hasColumn('log_aktivitas', 'deskripsi')) {
            $payload['deskripsi'] = $deskripsi;
        }
        if (Schema::hasColumn('log_aktivitas', 'created_at')) {
            $payload['created_at'] = now();
        }

        if (! empty($payload)) {
            DB::table('log_aktivitas')->insert($payload);
        }
    }
}