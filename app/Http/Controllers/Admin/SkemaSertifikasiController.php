<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkemaRequest;
use App\Models\SkemaSertifikasi;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\Pendaftaran;
use App\Services\JadwalAsesmenService;

class SkemaSertifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = $request->query('kategori');
        $status = $request->query('status');
        $jenis = $request->query('jenis');

        $skema = SkemaSertifikasi::query()
            ->withCount(['unitKompetensi', 'asesor'])
            ->with('asesor:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('nama_skema', 'like', "%{$search}%")
                        ->orWhere('kode_skema', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($jenis, ['klaster', 'okupasi', 'kkni'], true), fn ($q) => $q->where('jenis_skema', $jenis))
            ->latest('id')
            ->paginate(6)
            ->withQueryString();

        $total = SkemaSertifikasi::count();
        $aktif = SkemaSertifikasi::where('status', 'aktif')->count();

        $stats = [
            'total' => $total,
            'aktif' => $aktif,
            'nonaktif' => $total - $aktif,
            'kategori' => SkemaSertifikasi::whereNotNull('kategori')->distinct()->count('kategori'),
            'rata_unit' => $total > 0 ? (int) round(UnitKompetensi::count() / $total) : 0,
            'kkni' => SkemaSertifikasi::where('jenis_skema', 'kkni')->count(),
            'klaster' => SkemaSertifikasi::where('jenis_skema', 'klaster')->count(),
            'okupasi' => SkemaSertifikasi::where('jenis_skema', 'okupasi')->count(),
        ];

        return view('admin.skema.index', [
            'title' => 'Kelola Skema',
            'skema' => $skema,
            'stats' => $stats,
            'kategoriList' => SkemaSertifikasi::whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'filters' => compact('search', 'kategori', 'status', 'jenis'),
        ]);
    }

    public function create(): View
    {
        return view('admin.skema.form', [
            'title' => 'Tambah Skema Baru',
            'mode' => 'create',
            'skema' => new SkemaSertifikasi,
            'kategoriList' => SkemaSertifikasi::KATEGORI,
            'asesorList' => $this->asesorTersedia(),
        ]);
    }

    public function store(SkemaRequest $request, JadwalAsesmenService $jadwal): RedirectResponse
    {
        $skema = DB::transaction(function () use ($request, $jadwal) {
            $data = $this->skemaData($request);
            $data['dibuat_oleh'] = $request->user()->id;

            if ($request->hasFile('silabus')) {
                $data['file_silabus'] = $request->file('silabus')->store('silabus-skema', 'public');
            }

            $skema = SkemaSertifikasi::create($data);
            $this->syncUnits($skema, $request->input('units', []));
            $skema->asesor()->sync($request->input('asesor_ids', []));
            $jadwal->sinkronDariSkema($skema, null, $request->user()->id);

        return $skema;
        });

        return redirect()
            ->route('admin.skema.index')
            ->with('success', "Skema \"{$skema->nama_skema}\" berhasil ditambahkan.");
    }

       public function show(SkemaSertifikasi $skema): View
    {
        $skema->load([
            'unitKompetensi' => fn ($q) => $q->orderBy('urutan'),
            'asesor' => fn ($q) => $q->orderBy('name'),
            'asesor.asesorProfile.kompetensi',
            'pengubah:id,name',
        ]);

        // Daftar asesi yang mendaftar di skema ini (yang ditolak/dibatalkan tidak dihitung).
        $peserta = Pendaftaran::with(['asesi:id,name', 'asesi.asesiProfile'])
            ->where('skema_id', $skema->id)
            ->whereNotIn('status', ['ditolak', 'dibatalkan'])
            ->orderBy('id')
            ->get();

        return view('admin.skema.show', [
            'title' => 'Detail Skema',
            'skema' => $skema,
            'peserta' => $peserta,
            'terdaftar' => $peserta->count(),
        ]);
    }

    public function edit(SkemaSertifikasi $skema): View
    {
        $skema->load(['unitKompetensi' => fn ($q) => $q->orderBy('urutan'), 'asesor:id']);

        return view('admin.skema.form', [
            'title' => 'Edit Skema',
            'mode' => 'edit',
            'skema' => $skema,
            'kategoriList' => SkemaSertifikasi::KATEGORI,
            'asesorList' => $this->asesorTersedia(),
        ]);
    }

    public function update(SkemaRequest $request, SkemaSertifikasi $skema, JadwalAsesmenService $jadwal): RedirectResponse
    {
        $fileLama = null;

    DB::transaction(function () use ($request, $skema, $jadwal, &$fileLama) {
        $data = $this->skemaData($request);
        $tanggalLama = $skema->tanggal_pelaksanaan?->toDateString();

            if ($request->hasFile('silabus')) {
                $fileLama = $skema->file_silabus;
                $data['file_silabus'] = $request->file('silabus')->store('silabus-skema', 'public');
            } elseif ($request->boolean('hapus_silabus')) {
                $fileLama = $skema->file_silabus;
                $data['file_silabus'] = null;
            }

            $skema->update($data);
        $this->syncUnits($skema, $request->input('units', []));
        $skema->asesor()->sync($request->input('asesor_ids', []));

        if ($skema->wasChanged(['tanggal_pelaksanaan', 'waktu_mulai', 'kuota_gelombang'])) {
            $jadwal->sinkronDariSkema($skema, $tanggalLama, $request->user()->id);
        }
    });
        if ($fileLama) {
            Storage::disk('public')->delete($fileLama);
        }

        return redirect()
            ->route('admin.skema.index')
            ->with('success', "Skema \"{$skema->nama_skema}\" berhasil diperbarui.");
    }

    public function destroy(SkemaSertifikasi $skema): RedirectResponse
    {
        try {
            $skema->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return back()->with('error', "Skema \"{$skema->nama_skema}\" sudah dipakai (pendaftaran, jadwal, atau sertifikat) sehingga tidak bisa dihapus. Ubah statusnya menjadi nonaktif saja.");
            }

            throw $e;
        }

        if ($skema->file_silabus) {
            Storage::disk('public')->delete($skema->file_silabus);
        }

        return back()->with('success', "Skema \"{$skema->nama_skema}\" berhasil dihapus.");
    }

    private function skemaData(SkemaRequest $request): array
    {
        return [
            'nama_skema' => $request->input('nama_skema'),
            'kode_skema' => $request->input('kode_skema'),
            'kategori' => $request->input('kategori'),
            'jenis_skema' => $request->input('jenis_skema'),
            'deskripsi' => $request->input('deskripsi'),
            'peluang_karir' => $request->input('peluang_karir', []),
            'tanggal_pelaksanaan' => $request->input('tanggal_pelaksanaan'),
            'waktu_mulai' => $request->input('waktu_mulai'),
            'kuota_gelombang' => $request->integer('kuota_gelombang'),
            'batas_daftar' => $request->input('batas_daftar'),
            'status' => $request->menerbitkan() ? 'aktif' : 'nonaktif',
            'diperbarui_oleh' => $request->user()->id,
            'diperbarui_pada' => now(),
        ];
    }

    /** Samakan unit di database dengan unit yang dikirim form (tambah, ubah, hapus). */
    private function syncUnits(SkemaSertifikasi $skema, array $units): void
    {
        $existing = $skema->unitKompetensi()->pluck('id')->all();
        $kept = [];

        foreach (array_values($units) as $i => $row) {
            $payload = [
                'kode_unit' => $row['kode_unit'],
                'judul_unit' => $row['judul_unit'],
                'standar_rujukan' => $row['standar_rujukan'] ?? null,
                'jumlah_elemen' => (int) ($row['jumlah_elemen'] ?? 0),
                'urutan' => $i + 1,
            ];

            $id = isset($row['id']) ? (int) $row['id'] : null;

            if ($id && in_array($id, $existing, true)) {
                $skema->unitKompetensi()->whereKey($id)->update($payload);
                $kept[] = $id;
            } else {
                $kept[] = $skema->unitKompetensi()->create($payload)->id;
            }
        }

        $remove = array_values(array_diff($existing, $kept));

        if ($remove) {
            if (DB::table('detail_penilaian_unit')->whereIn('unit_kompetensi_id', $remove)->exists()) {
                throw ValidationException::withMessages([
                    'units' => 'Sebagian unit kompetensi yang dihapus sudah dipakai pada penilaian sehingga tidak dapat dihapus.',
                ]);
            }

            UnitKompetensi::whereIn('id', $remove)->delete();
        }
    }

    /** Asesor yang sudah disetujui, siap ditugaskan ke skema. */
    private function asesorTersedia(): array
    {
        return User::where('role', 'asesor')
            ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))
            ->with('asesorProfile.kompetensi')
            ->orderBy('name')
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'bnsp' => $u->asesorProfile?->no_registrasi_bnsp ?: '-',
                'bidang' => $u->asesorProfile?->kompetensi->first()?->nama_kompetensi ?: '-',
            ])
            ->values()
            ->all();
    }
}