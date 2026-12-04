<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function edit(): View
    {
        $nilai = [
            'nama_lsp' => Pengaturan::ambil('nama_lsp', config('lsp.nama')),
            'nomor_lisensi' => Pengaturan::ambil('nomor_lisensi', config('lsp.nomor_lisensi')),
            'alamat' => Pengaturan::ambil('alamat'),
            'email_kontak' => Pengaturan::ambil('email_kontak'),
            'telepon' => Pengaturan::ambil('telepon'),
            'website' => Pengaturan::ambil('website'),
            'ketua' => Pengaturan::ambil('ketua'),
            'logo' => Pengaturan::ambil('logo'),
        ];

        $mulai = microtime(true);
        DB::select('select 1');
        $latency = round((microtime(true) - $mulai) * 1000, 1);

        return view('admin.pengaturan.edit', [
            'title' => 'Pengaturan Sistem',
            'nilai' => $nilai,
            'sistem' => [
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'latency' => $latency,
                'storage' => $this->formatUkuran($this->ukuranStorage()),
                'timeout' => (int) config('session.lifetime'),
            ],
            'terakhir' => Pengaturan::terakhirDisimpan(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_lsp' => ['required', 'string', 'max:255'],
            'nomor_lisensi' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'email_kontak' => ['required', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'ketua' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'nama_lsp.required' => 'Nama LSP wajib diisi.',
            'nomor_lisensi.required' => 'Nomor lisensi BNSP wajib diisi.',
            'alamat.required' => 'Alamat kantor LSP wajib diisi.',
            'email_kontak.required' => 'Email kontak resmi wajib diisi.',
            'email_kontak.email' => 'Format email kontak tidak valid.',
            'website.url' => 'Website harus diawali http:// atau https://.',
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
            'logo.uploaded' => 'Unggahan gagal. Pastikan ukuran logo tidak melebihi 2MB.',
        ]);

        $simpan = collect($data)->except('logo')->all();
        $logoLama = null;

        if ($request->hasFile('logo')) {
            $logoLama = Pengaturan::ambil('logo');
            $simpan['logo'] = $request->file('logo')->store('logo', 'public');
        } elseif ($request->boolean('hapus_logo')) {
            $logoLama = Pengaturan::ambil('logo');
            $simpan['logo'] = null;
        }

        $simpan['terakhir_disimpan'] = now()->toDateTimeString();
        Pengaturan::simpan($simpan);

        if ($logoLama) {
            Storage::disk('public')->delete($logoLama);
        }

        return redirect()->route('admin.pengaturan')->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    private function ukuranStorage(): int
    {
        $path = storage_path('app/public');

        if (! is_dir($path)) {
            return 0;
        }

        $total = 0;

        try {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $total += $file->getSize();
                }
            }
        } catch (\Throwable) {
            return $total;
        }

        return $total;
    }

    private function formatUkuran(int $bytes): string
    {
        return match (true) {
            $bytes >= 1073741824 => number_format($bytes / 1073741824, 2, ',', '.').' GB',
            $bytes >= 1048576 => number_format($bytes / 1048576, 1, ',', '.').' MB',
            default => max(0, (int) round($bytes / 1024)).' KB',
        };
    }
}