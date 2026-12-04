<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AsesorProfile;
use App\Models\KompetensiAsesor;
use App\Models\SkemaSertifikasi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiPendaftaranController extends Controller
{
    private const STATUS = ['menunggu', 'perlu_revisi', 'disetujui', 'ditolak'];

    public function index(Request $request): View
    {
        $status = $request->query('status', 'menunggu');
        if ($status !== 'semua' && ! in_array($status, self::STATUS, true)) {
            $status = 'menunggu';
        }

        $urut = in_array($request->query('urut'), ['terbaru', 'terlama', 'nama'], true) ? $request->query('urut') : 'terbaru';
        $search = trim((string) $request->query('q', ''));
        $bidang = $request->query('bidang');
        $instansi = $request->query('instansi');

        $profiles = AsesorProfile::query()
            ->with(['user', 'kompetensi'])
            ->when($status !== 'semua', fn ($q) => $q->where('status_verifikasi', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->whereHas('user', fn ($u) => $u->where(fn ($x) => $x->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                        ->orWhere('instansi_asal', 'like', "%{$search}%")
                        ->orWhere('no_registrasi_bnsp', 'like', "%{$search}%")
                        ->orWhereHas('kompetensi', fn ($k) => $k->where('nama_kompetensi', 'like', "%{$search}%"));
                });
            })
            ->when($bidang, fn ($q) => $q->whereHas('kompetensi', fn ($k) => $k->where('nama_kompetensi', $bidang)))
            ->when($instansi, fn ($q) => $q->where('instansi_asal', $instansi))
            ->when($urut === 'terlama', fn ($q) => $q->orderBy('id'))
            ->when($urut === 'nama', fn ($q) => $q->orderBy(User::select('name')->whereColumn('users.id', 'asesor_profiles.user_id')->limit(1)))
            ->when($urut === 'terbaru', fn ($q) => $q->orderByDesc('id'))
            ->paginate(5)
            ->withQueryString();

        $counts = AsesorProfile::query()
            ->select('status_verifikasi', DB::raw('count(*) as total'))
            ->groupBy('status_verifikasi')
            ->pluck('total', 'status_verifikasi');

        $jumlah = [
            'semua' => (int) $counts->sum(),
            'menunggu' => (int) $counts->get('menunggu', 0),
            'perlu_revisi' => (int) $counts->get('perlu_revisi', 0),
            'disetujui' => (int) $counts->get('disetujui', 0),
            'ditolak' => (int) $counts->get('ditolak', 0),
        ];

        $stats = [
            'hari_ini' => AsesorProfile::where('status_verifikasi', 'menunggu')->whereDate('created_at', today())->count(),
            'bulan_ini' => AsesorProfile::where('status_verifikasi', 'disetujui')
                ->whereYear('diverifikasi_pada', now()->year)
                ->whereMonth('diverifikasi_pada', now()->month)
                ->count(),
        ];

        return view('admin.verifikasi.index', [
            'title' => 'Verifikasi Pendaftaran',
            'profiles' => $profiles,
            'jumlah' => $jumlah,
            'stats' => $stats,
            'status' => $status,
            'filters' => compact('urut', 'search', 'bidang', 'instansi'),
            'bidangList' => KompetensiAsesor::whereNotNull('nama_kompetensi')->distinct()->orderBy('nama_kompetensi')->pluck('nama_kompetensi'),
            'instansiList' => AsesorProfile::whereNotNull('instansi_asal')->distinct()->orderBy('instansi_asal')->pluck('instansi_asal'),
        ]);
    }

    public function show(AsesorProfile $asesorProfile): View
    {
        $asesorProfile->load(['user', 'kompetensi', 'pemverifikasi:id,name']);
        $user = $asesorProfile->user;
        $disk = Storage::disk('public');

        $berkas = $asesorProfile->kompetensi
            ->filter(fn ($k) => filled($k->file_sertifikat))
            ->map(function ($k) use ($disk) {
                $path = $k->file_sertifikat;
                $ada = $disk->exists($path);
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                return [
                    'judul' => 'Sertifikat Asesor'.($k->nama_kompetensi ? ' — '.$k->nama_kompetensi : ''),
                    'nama' => basename($path),
                    'ext' => $ext,
                    'image' => in_array($ext, ['jpg', 'jpeg', 'png'], true),
                    'url' => asset('storage/'.$path),
                    'ukuran' => $ada ? $this->ukuran($disk->size($path)) : null,
                    'ada' => $ada,
                ];
            })
            ->values();

        $skema = SkemaSertifikasi::whereHas('asesor', fn ($q) => $q->where('users.id', $user->id))
            ->orderBy('nama_skema')
            ->get(['id', 'kode_skema', 'nama_skema']);

        $digits = preg_replace('/\D+/', '', (string) $user->phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return view('admin.verifikasi.show', [
            'title' => 'Verifikasi Akun Asesor',
            'profile' => $asesorProfile,
            'berkas' => $berkas,
            'skema' => $skema,
            'wa' => $digits !== '' ? 'https://wa.me/'.$digits : null,
        ]);
    }

    public function approve(Request $request, AsesorProfile $asesorProfile): RedirectResponse
    {
        $request->validate([
            'checklist' => ['required', 'array', 'size:3'],
            'checklist.*' => ['in:registrasi,lisensi,sertifikat', 'distinct'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'checklist.required' => 'Centang ketiga checklist verifikasi sebelum menyetujui akun.',
            'checklist.size' => 'Centang ketiga checklist verifikasi sebelum menyetujui akun.',
        ]);

        $this->putuskan($asesorProfile, 'disetujui', $request->input('catatan'));

        return redirect()->route('admin.verifikasi.index')
            ->with('success', "Akun asesor {$asesorProfile->user->name} disetujui dan sudah dapat digunakan.");
    }

    public function reject(Request $request, AsesorProfile $asesorProfile): RedirectResponse
    {
        $request->validate(
            ['catatan' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatan.required' => 'Catatan wajib diisi untuk penolakan.', 'catatan.min' => 'Catatan penolakan minimal 5 karakter.']
        );

        $this->putuskan($asesorProfile, 'ditolak', $request->input('catatan'));

        return redirect()->route('admin.verifikasi.index')
            ->with('success', "Pendaftaran {$asesorProfile->user->name} ditolak.");
    }

    public function revisi(Request $request, AsesorProfile $asesorProfile): RedirectResponse
    {
        $request->validate(
            ['catatan' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatan.required' => 'Catatan wajib diisi agar calon asesor tahu apa yang harus diperbaiki.', 'catatan.min' => 'Catatan revisi minimal 5 karakter.']
        );

        $this->putuskan($asesorProfile, 'perlu_revisi', $request->input('catatan'));

        return redirect()->route('admin.verifikasi.index')
            ->with('success', "Pendaftaran {$asesorProfile->user->name} ditandai perlu revisi.");
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:setujui,tolak'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:asesor_profiles,id'],
        ], [
            'aksi.required' => 'Pilih tindakan massal terlebih dahulu.',
            'aksi.in' => 'Tindakan massal tidak valid.',
            'ids.required' => 'Pilih minimal satu calon asesor.',
        ]);

        $status = $data['aksi'] === 'setujui' ? 'disetujui' : 'ditolak';
        $catatan = $status === 'ditolak' ? 'Ditolak melalui aksi massal.' : null;

        $profiles = AsesorProfile::whereIn('id', $data['ids'])
            ->whereIn('status_verifikasi', ['menunggu', 'perlu_revisi'])
            ->get();

        foreach ($profiles as $profile) {
            $this->putuskan($profile, $status, $catatan);
        }

        return back()->with('success', $profiles->count().' pendaftaran berhasil '.($status === 'disetujui' ? 'disetujui' : 'ditolak').'.');
    }

    private function putuskan(AsesorProfile $profile, string $status, ?string $catatan): void
    {
        DB::transaction(function () use ($profile, $status, $catatan) {
            $profile->update([
                'status_verifikasi' => $status,
                'catatan_verifikasi' => $catatan,
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
            ]);

            // Hanya asesor yang disetujui yang boleh bertugas di skema
            if ($status !== 'disetujui') {
                DB::table('skema_asesor')->where('asesor_id', $profile->user_id)->delete();
            }
        });
    }

    private function ukuran(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}