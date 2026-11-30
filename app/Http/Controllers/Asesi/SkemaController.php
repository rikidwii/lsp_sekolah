<?php

namespace App\Http\Controllers\Asesi;

use App\Http\Controllers\Controller;
use App\Models\AsesiProfile;
use App\Models\DokumenPersyaratan;
use App\Models\JadwalAsesmen;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\PesertaJadwal;
use App\Models\SkemaSertifikasi;
use App\Support\TahapPendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SkemaController extends Controller
{
    private const PASS = 75;          // ambang lulus
    private const BOBOT_TEORI = 0.3;  // skor akhir = teori 30% + praktik 70%
    private const BOBOT_PRAKTIK = 0.7;

    /** Dokumen persyaratan: kunci => [label, nama field upload] */
    private const DOKUMEN = [
        'ktp'         => 'KTP / Kartu Pelajar',
        'transkrip'   => 'Transkrip Nilai',
        'foto'        => 'Pas Foto',
        'rekomendasi' => 'Surat Rekomendasi',
    ];

    /* ===================================================================== */
    /*  INDEX : Daftar Skema Sertifikasi                                      */
    /* ===================================================================== */

    public function index(Request $request): View
    {
        $user = $request->user();

        $daftar = Pendaftaran::with([
                'skema' => fn ($q) => $q->withCount('unit'),
                'pesertaJadwal.jadwal.asesor',
                'pesertaJadwal.penilaian.sertifikat',
            ])
            ->where('asesi_id', $user->id)
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('tanggal_daftar')->orderBy('id')
            ->get();

        $aktifList = collect();
        $riwayat   = collect();
        $diikutiId = [];   // skema yang tidak boleh didaftar lagi (berjalan, kompeten, maupun belum kompeten)

        foreach ($daftar as $p) {
            $nilai = $p->pesertaJadwal?->penilaian;

            $diikutiId[] = $p->skema_id;   // skema yang pernah diikuti tidak bisa didaftar lagi

            if ($nilai?->status_kelulusan === 'belum_kompeten') {
                continue;   // tidak tampil di sini (lihat menu Hasil & Kelulusan)
            }

            if ($nilai?->status_kelulusan === 'kompeten') {
                $riwayat->push($this->petaRiwayat($p, $nilai));
            } else {
                $aktifList->push($this->petaAktif($p, $user));
            }
        }

        $tersedia = SkemaSertifikasi::withCount('unit')
            ->where('status', 'aktif')
            ->where(fn ($q) => $q->whereNull('batas_daftar')->orWhereDate('batas_daftar', '>=', today()))
            ->whereNotIn('id', $diikutiId)
            ->orderBy('nama_skema')
            ->get()
            ->map(fn ($s) => (object) [
                'kode'        => $s->kode_skema,
                'nama'        => $s->nama_skema,
                'jenis'       => $s->tipe ?? 'Klaster',
                'warna'       => $this->warna($s->tipe),
                'ikon'        => $this->ikonIndex($s->kategori),
                'jumlah_unit' => $s->unit_count,
                'deskripsi'   => Str::limit(strip_tags((string) $s->deskripsi), 140),
                'url_detail'  => route('asesi.skema.detail', ['skema' => $s->kode_skema]),
                'url_daftar'  => route('asesi.skema.daftar', ['skema' => $s->kode_skema]),
            ]);

        return view('asesi.skema.index', [
            'title'     => 'Daftar Skema',
            'aktifList' => $aktifList->values(),
            'riwayat'   => $riwayat->values(),
            'tersedia'  => $tersedia,
        ]);
    }

    private function petaAktif(Pendaftaran $p, $user): object
    {
        [$tahap, $kunci] = TahapPendaftaran::evaluasi($p);
        $jd = $p->pesertaJadwal?->jadwal;

        return (object) [
            'kode'                => $p->skema->kode_skema,
            'jenis'               => $p->skema->tipe ?? 'Klaster',
            'nama'                => $p->skema->nama_skema,
            'deskripsi'           => Str::limit(strip_tags((string) $p->skema->deskripsi), 220),
            'status_proses'       => TahapPendaftaran::STATUS_PROSES[$kunci] ?? '-',
            'no_registrasi'       => $p->kode_pendaftaran,
            'tanggal_daftar'      => $p->tanggal_daftar,
            'waktu_mulai'         => $jd ? substr((string) $jd->jam_mulai, 0, 5) . ' WIB' : null,
            'tanggal_pelaksanaan' => $jd?->tanggal,
            'asesor'              => $jd?->asesor?->name ?? 'Akan ditetapkan',
            'tahap'               => max(1, min(4, $tahap)),
            'pesan'               => TahapPendaftaran::pesan($kunci, $p),
            'url_silabus'         => $this->urlSilabus($p->skema),
            'nama_asesi'          => $user->name,
        ];
    }

    private function petaRiwayat(Pendaftaran $p, $nilai): object
    {
        $sert  = TahapPendaftaran::sertifikatTerbit($p);
        $skor  = ((float) $nilai->skor_ujian_teori * self::BOBOT_TEORI) + ((float) $nilai->skor_ujian_praktik * self::BOBOT_PRAKTIK);
        $kode  = $p->skema->kode_skema;

        return (object) [
            'kode'              => $kode,
            'nama'              => $p->skema->nama_skema,
            'skor'              => number_format($skor, 1, '.', ''),
            'diterbitkan'       => $sert?->tanggal_terbit,
            'no_sertifikat'     => $sert?->nomor_sertifikat,
            'berlaku_sampai'    => $sert?->tanggal_kadaluarsa?->locale('id')->translatedFormat('F Y'),
            'sertifikat_terbit' => (bool) ($sert && $sert->file_path),
            'url_transkrip'     => route('asesi.skema.transkrip', ['kode' => $kode]),
            'url_sertifikat'    => route('asesi.skema.sertifikat', ['kode' => $kode]),
        ];
    }

    /* ===================================================================== */
    /*  DAFTAR : wizard pendaftaran (GET)                                     */
    /* ===================================================================== */

    public function daftar(Request $request): View
    {
        $user = $request->user();

        $terblokir = $this->skemaTerblokir($user->id);

        $skema = SkemaSertifikasi::withCount('unit')
            ->where('status', 'aktif')
            ->where(fn ($q) => $q->whereNull('batas_daftar')->orWhereDate('batas_daftar', '>=', today()))
            ->whereNotIn('id', $terblokir)
            ->orderBy('nama_skema')
            ->get();

        $daftarSkema = $skema->map(fn ($s) => (object) [
            'kode'        => $s->kode_skema,
            'nama'        => $s->nama_skema,
            'tipe'        => $s->tipe ?? 'Klaster',
            'durasi'      => $s->durasi_ujian,
            'jumlah_unit' => $s->unit_count,
            'kategori'    => $s->kategori ?: 'Umum',
            'ikon'        => $this->ikonDaftar($s->kategori),
            'tone'        => ['Klaster' => 'teal', 'Okupasi' => 'cyan', 'KKNI' => 'blue'][$s->tipe ?? 'Klaster'] ?? 'teal',
            'status'      => 'tersedia',
            'url_detail'  => route('asesi.skema.detail', ['skema' => $s->kode_skema]),
        ]);

        return view('asesi.skema.daftar', [
            'title'       => 'Pendaftaran Sertifikasi',
            'daftarSkema' => $daftarSkema,
            'kategori'    => $daftarSkema->pluck('kategori')->unique()->values()->all(),
            'profil'      => (object) [
                'nama'          => $user->name,
                'nisn'          => $user->asesiProfile?->nis_nisn,
                'kelas_jurusan' => $user->asesiProfile?->kelas_jurusan,
                'asal_sekolah'  => $user->asesiProfile?->asal_sekolah,
                'email'         => $user->email,
                'no_hp'         => $user->phone,
                'alamat'        => $user->address,
            ],
            'dipilih'     => old('skema_kode', $request->query('skema')),
            'urlSimpan'   => route('asesi.skema.daftar.store'),
            'urlBatal'    => route('asesi.skema.index'),
        ]);
    }

    /* ===================================================================== */
    /*  STORE : simpan pendaftaran (POST)                                     */
    /* ===================================================================== */

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'skema_kode'         => ['required', 'string', Rule::exists('skema_sertifikasi', 'kode_skema')->where('status', 'aktif')],
            'nama_lengkap'       => ['required', 'string', 'max:100'],
            'nisn'               => ['required', 'regex:/^\d{8,12}$/', Rule::unique('asesi_profiles', 'nis_nisn')->ignore($user->id, 'user_id')],
            'kelas_jurusan'      => ['required', 'string', 'max:100'],
            'asal_sekolah'       => ['required', 'string', 'max:150'],
            'no_hp'              => ['required', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
            'alamat'             => ['required', 'string', 'max:500'],
            'dokumen_ktp'        => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'dokumen_transkrip'  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'dokumen_foto'       => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'dokumen_rekomendasi' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'required' => ':attribute wajib diisi.',
            'max'      => ':attribute terlalu panjang / terlalu besar.',
            'mimes'    => 'Format :attribute tidak didukung.',
            'regex'    => 'Format :attribute tidak valid.',
            'unique'   => ':attribute sudah dipakai akun lain.',
            'exists'   => 'Skema yang dipilih tidak tersedia.',
            'file'     => ':attribute harus berupa file.',
        ], [
            'skema_kode' => 'Skema', 'nama_lengkap' => 'Nama lengkap', 'nisn' => 'NIS/NISN',
            'kelas_jurusan' => 'Kelas/Jurusan', 'asal_sekolah' => 'Asal sekolah', 'no_hp' => 'Nomor HP',
            'alamat' => 'Alamat', 'dokumen_ktp' => 'Dokumen KTP/Kartu Pelajar',
            'dokumen_transkrip' => 'Dokumen transkrip nilai', 'dokumen_foto' => 'Pas foto',
            'dokumen_rekomendasi' => 'Surat rekomendasi',
        ]);

        $tersimpan = [];   // path file yang sudah ditulis, dihapus bila transaksi gagal

        try {
            $pendaftaran = DB::transaction(function () use ($request, $user, $data, &$tersimpan) {
                $skema = SkemaSertifikasi::where('kode_skema', $data['skema_kode'])->lockForUpdate()->first();

                if (! $skema || $skema->status !== 'aktif') {
                    throw ValidationException::withMessages(['skema_kode' => 'Skema yang dipilih tidak tersedia.']);
                }
                if ($skema->batas_daftar && $skema->batas_daftar->lt(today())) {
                    throw ValidationException::withMessages(['skema_kode' => 'Batas pendaftaran skema ini sudah lewat.']);
                }

                // Skema yang pernah diikuti (apa pun hasilnya) tidak bisa didaftar lagi; asesi hanya bisa memilih skema lain.
                $sudah = Pendaftaran::where('asesi_id', $user->id)->where('skema_id', $skema->id)
                    ->where('status', '!=', 'dibatalkan')->exists();
                if ($sudah) {
                    throw ValidationException::withMessages(['skema_kode' => 'Kamu sudah pernah mengikuti skema ini. Silakan pilih skema lain.']);
                }

                // Admin yang menetapkan jadwal: tempatkan asesi ke jadwal terdekat yang belum mulai dan masih ada kuota.
                $jadwal = $this->pilihJadwal($skema);
                if (! $jadwal) {
                    throw ValidationException::withMessages(['skema_kode' => 'Belum ada jadwal asesmen yang tersedia untuk skema ini. Silakan coba lagi nanti.']);
                }

                // Data diri
                $user->forceFill(['name' => $data['nama_lengkap'], 'phone' => $data['no_hp'], 'address' => $data['alamat']])->save();

                $profil = AsesiProfile::where('user_id', $user->id)->first() ?? new AsesiProfile();
                $profil->forceFill([
                    'user_id'       => $user->id,
                    'nis_nisn'      => $data['nisn'],
                    'asal_sekolah'  => $data['asal_sekolah'],
                    'kelas_jurusan' => $data['kelas_jurusan'],
                ])->save();

                // Pendaftaran: langsung menjadi peserta (tanpa verifikasi admin)
                $p = Pendaftaran::create([
                    'kode_pendaftaran' => 'TMP' . Str::upper(Str::random(12)),
                    'asesi_id'         => $user->id,
                    'skema_id'         => $skema->id,
                    'status'           => 'terjadwal',
                    'tanggal_daftar'   => today(),
                ]);
                $p->update(['kode_pendaftaran' => sprintf('REG-BNSP-%s-%05d', now()->format('Y'), $p->id)]);

                PesertaJadwal::create([
                    'jadwal_id'        => $jadwal->id,
                    'pendaftaran_id'   => $p->id,
                    'status_kehadiran' => 'wajib_hadir',
                ]);

                // Dokumen persyaratan
                foreach (self::DOKUMEN as $kunci => $label) {
                    $file = $request->file('dokumen_' . $kunci);
                    $path = $file->store('dokumen-persyaratan/' . $p->id, 'local');
                    $tersimpan[] = $path;

                    DokumenPersyaratan::create([
                        'pendaftaran_id' => $p->id,
                        'jenis_dokumen'  => $kunci,
                        'nama_file'      => $file->getClientOriginalName(),
                        'path_file'      => $path,
                        'ukuran_file_kb' => (int) ceil($file->getSize() / 1024),
                        'status_verifikasi' => 'menunggu',
                        'uploaded_at'    => now(),
                    ]);
                }

                Notifikasi::create([
                    'user_id' => $user->id,
                    'judul'   => 'Pendaftaran Berhasil',
                    'pesan'   => sprintf(
                        'Kamu terdaftar pada skema %s. Asesmen dijadwalkan %s pukul %s WIB.',
                        $skema->nama_skema,
                        $jadwal->tanggal->locale('id')->translatedFormat('d F Y'),
                        substr((string) $jadwal->jam_mulai, 0, 5)
                    ),
                    'jenis'   => 'success',
                    'is_read' => false,
                ]);

                return $p;
            });
        } catch (Throwable $e) {
            foreach ($tersimpan as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;   // ValidationException kembali ke form; error lain ditangani Laravel
        }

        return redirect()->route('asesi.skema.index')
            ->with('status', 'Pendaftaran berhasil! Nomor registrasimu: ' . $pendaftaran->kode_pendaftaran);
    }

    /** Jadwal terdekat yang belum dimulai dan kuotanya cukup (kuota 0 = tidak dibatasi). */
    private function pilihJadwal(SkemaSertifikasi $skema): ?JadwalAsesmen
    {
        return JadwalAsesmen::where('skema_id', $skema->id)
            ->where(fn ($q) => $q->whereDate('tanggal', '>', today())
                ->orWhere(fn ($q2) => $q2->whereDate('tanggal', today())->where('jam_mulai', '>', now()->format('H:i:s'))))
            ->withCount('peserta')
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->first(fn ($j) => $j->kuota <= 0 || $j->peserta_count < $j->kuota);
    }

    /** id skema yang tidak boleh didaftar lagi: semua skema yang pernah diikuti (kecuali pendaftaran yang dibatalkan). */
    private function skemaTerblokir(int $userId): array
    {
        return Pendaftaran::where('asesi_id', $userId)->where('status', '!=', 'dibatalkan')
            ->pluck('skema_id')->unique()->values()->all();
    }

    /* ===================================================================== */
    /*  DETAIL skema                                                          */
    /* ===================================================================== */

    public function detail(Request $request, string $skema): View
    {
        $s = SkemaSertifikasi::with('unit')
            ->where('kode_skema', $skema)->where('status', 'aktif')
            ->firstOrFail();

        $jadwal = $this->pilihJadwalBaca($s);

        $alasan = null;
        if ($s->batas_daftar && $s->batas_daftar->lt(today())) {
            $alasan = 'Batas pendaftaran sudah lewat.';
        } elseif (! $jadwal) {
            $alasan = 'Belum ada jadwal asesmen yang tersedia.';
        } elseif (in_array($s->id, $this->skemaTerblokir($request->user()->id), true)) {
            $alasan = 'Kamu sudah mengikuti skema ini.';
        }

        $obj = (object) [
            'kode'              => $s->kode_skema,
            'nama'              => $s->nama_skema,
            'tipe'              => $s->tipe ?? 'Klaster',
            'status'            => 'tersedia',
            'deskripsi'         => array_values(array_filter(preg_split('/\R+/', trim((string) $s->deskripsi)))),
            'peluang_karir'     => (array) ($s->peluang_karir ?? []),
            'waktu_pelaksanaan' => $jadwal?->tanggal,
            'waktu_mulai'       => $jadwal ? substr((string) $jadwal->jam_mulai, 0, 5) . ' WIB' : null,
            'kuota'             => $jadwal && $jadwal->kuota > 0 ? $jadwal->kuota : $s->kuota_gelombang,
            'batas_daftar'      => $s->batas_daftar,
            'bisa_daftar'       => $alasan === null,
            'alasan_tutup'      => $alasan,
            'url_daftar'        => route('asesi.skema.daftar', ['skema' => $s->kode_skema]),
            'url_silabus'       => $this->urlSilabus($s),
            'url_kembali'       => route('asesi.skema.daftar'),
        ];

        $unit = $s->unit->map(fn ($u) => (object) ['kode' => $u->kode_unit, 'judul' => $u->judul_unit]);

        return view('asesi.skema.detail', [
            'title' => $s->nama_skema,
            'skema' => $obj,
            'unit'  => $unit,
        ]);
    }

    /** Jadwal terdekat yang akan menampung pendaftar baru (tanpa lock, hanya untuk ditampilkan). */
    private function pilihJadwalBaca(SkemaSertifikasi $skema): ?JadwalAsesmen
    {
        return JadwalAsesmen::where('skema_id', $skema->id)
            ->where(fn ($q) => $q->whereDate('tanggal', '>', today())
                ->orWhere(fn ($q2) => $q2->whereDate('tanggal', today())->where('jam_mulai', '>', now()->format('H:i:s'))))
            ->withCount('peserta')
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')
            ->get()
            ->first(fn ($j) => $j->kuota <= 0 || $j->peserta_count < $j->kuota);
    }

    /* ===================================================================== */
    /*  TRANSKRIP (PDF) dan SERTIFIKAT (unduh file dari admin)                */
    /* ===================================================================== */

    /** Transkrip dibuat oleh HasilController (satu sumber data); di sini hanya mengarahkan berdasarkan kode skema. */
    public function transkrip(Request $request, string $kode)
    {
        $p = Pendaftaran::where('asesi_id', $request->user()->id)
            ->whereHas('skema', fn ($q) => $q->where('kode_skema', $kode))
            ->whereHas('pesertaJadwal.penilaian', fn ($q) => $q->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']))
            ->orderByDesc('id')
            ->first();

        abort_if(! $p, 404, 'Transkrip belum tersedia.');

        return redirect()->route('asesi.hasil.transkrip', $p->id);
    }

    public function sertifikat(Request $request, string $kode)
    {
        $user = $request->user();

        $s = \App\Models\Sertifikat::where('asesi_id', $user->id)
            ->where('status', '!=', 'dicabut')
            ->whereHas('skema', fn ($q) => $q->where('kode_skema', $kode))
            ->orderByDesc('id')
            ->first();

        abort_if(! $s || ! $s->file_path, 404, 'Sertifikat belum diterbitkan.');

        $disk = collect(['local', 'public'])->first(fn ($d) => Storage::disk($d)->exists($s->file_path));
        abort_if(! $disk, 404, 'File sertifikat tidak ditemukan.');

        // Tandai sudah dilihat: progres skema ini di dashboard boleh digantikan skema berikutnya.
        if (Schema::hasColumn('sertifikat', 'dilihat_asesi_at') && $s->dilihat_asesi_at === null) {
            $s->forceFill(['dilihat_asesi_at' => now()])->save();
        }

        $ext  = pathinfo($s->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = 'Sertifikat-' . Str::slug($s->nomor_sertifikat ?: $kode) . '.' . $ext;

        return Storage::disk($disk)->download($s->file_path, $nama);
    }

    /* ===================================================================== */
    /*  Helper tampilan                                                       */
    /* ===================================================================== */

    private function urlSilabus(SkemaSertifikasi $s): ?string
    {
        return $s->file_silabus ? Storage::disk('public')->url($s->file_silabus) : null;
    }

    private function warna(?string $tipe): string
    {
        return ['Klaster' => 'emerald', 'Okupasi' => 'blue', 'KKNI' => 'violet'][$tipe ?? 'Klaster'] ?? 'emerald';
    }

    /** ikon kartu di halaman index: image|server|phone|code|award */
    private function ikonIndex(?string $kategori): string
    {
        $k = Str::lower((string) $kategori);

        return match (true) {
            Str::contains($k, ['desain', 'grafis', 'multimedia', 'visual']) => 'image',
            Str::contains($k, ['jaringan', 'network', 'server'])             => 'server',
            Str::contains($k, ['mobile', 'android', 'seluler'])              => 'phone',
            Str::contains($k, ['program', 'web', 'software', 'perangkat lunak', 'informasi']) => 'code',
            default                                                          => 'award',
        };
    }

    /** ikon kartu di wizard: code|network|tools|store|database */
    private function ikonDaftar(?string $kategori): string
    {
        $k = Str::lower((string) $kategori);

        return match (true) {
            Str::contains($k, ['jaringan', 'network'])                       => 'network',
            Str::contains($k, ['desain', 'grafis', 'teknik', 'mesin'])       => 'tools',
            Str::contains($k, ['bisnis', 'ritel', 'niaga', 'akuntansi'])     => 'store',
            Str::contains($k, ['data', 'basis'])                             => 'database',
            default                                                          => 'code',
        };
    }
}