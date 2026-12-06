<?php

namespace App\Http\Controllers\Asesi;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\Sertifikat;
use App\Support\TahapPendaftaran;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AsesiDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Inisial dari nama: "Ahmad Fauzi" -> "AF"
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

        // Semua pendaftaran milik asesi ini (eager loading, tanpa N+1)
        $daftar = Pendaftaran::with(['skema', 'pesertaJadwal.jadwal.asesor', 'pesertaJadwal.penilaian.sertifikat'])
            ->where('asesi_id', $user->id)
            ->latest('created_at')->latest('id')
            ->get();

        // Tidak ada penolakan/verifikasi: begitu mendaftar, asesi langsung menjadi peserta skema.
        // Skema yang diikuti = semua pendaftaran kecuali yang dibatalkan.
        $diikuti = $daftar->reject(fn ($p) => $p->status === 'dibatalkan');

        // Hitung tahap tiap skema yang diikuti, urut dari yang PALING AWAL didaftar
        $hitung = $diikuti
            ->sortBy(fn ($p) => $p->tanggal_daftar->format('Y-m-d') . '-' . str_pad((string) $p->id, 10, '0', STR_PAD_LEFT))
            ->values()
            ->map(fn ($p) => ['p' => $p, 'ev' => TahapPendaftaran::evaluasi($p)]);

        // Progres yang tampil: skema paling awal yang BELUM tuntas. Skema berikutnya baru tampil setelah
        // skema itu tuntas (sampai tahap 4 dan sertifikat sudah dilihat asesi). Bila semua sudah tuntas,
        // tetap tampil skema yang terakhir dijalankan.
        $pilih = $hitung->first(fn ($x) => ! $x['ev'][2])
            ?? $hitung->sortBy(fn ($x) => ($x['p']->pesertaJadwal?->jadwal?->tanggal?->format('Y-m-d') ?? $x['p']->tanggal_daftar->format('Y-m-d')) . '-' . str_pad((string) $x['p']->id, 10, '0', STR_PAD_LEFT))->last();

        $aktif = $pilih['p'] ?? null;
        [$tahap, $kunciPesan] = $pilih ? $pilih['ev'] : [0, 'belum', false];

        $steps = collect(TahapPendaftaran::STEPS)->map(function ($label, $i) use ($tahap) {
            $n = $i + 1;
            $status = $n < $tahap ? 'done' : ($n === $tahap ? 'current' : 'pending');
            $text = ['done' => 'Selesai', 'current' => 'Sedang Berlangsung', 'pending' => $n === 4 ? 'Final' : 'Menunggu'][$status];

            return compact('label', 'status', 'text');
        });

        $pesan = TahapPendaftaran::pesan($kunciPesan, $aktif);

        // Jadwal hari ini dan seterusnya (hanya pendaftaran yang masih berjalan), terdekat di urutan pertama
        $jadwal = $diikuti->reject(fn ($p) => $p->status === 'selesai')
            ->map(fn ($p) => $p->pesertaJadwal?->jadwal ? [$p, $p->pesertaJadwal->jadwal] : null)
            ->filter()
            ->filter(fn ($x) => $x[1]->tanggal->gte(today()))
            ->sortBy(fn ($x) => $x[1]->tanggal->format('Y-m-d') . ' ' . $x[1]->jam_mulai)
            ->values()
            ->map(fn ($x) => (object) [
                'judul'       => $x[0]->skema->nama_skema,
                'jenis'       => $x[0]->skema->tipe ?? 'Klaster',
                'bidang'      => $x[0]->skema->kategori,
                'tanggal'     => $x[1]->tanggal,
                'waktu_mulai' => Carbon::parse($x[1]->jam_mulai)->format('H:i'),
                'asesor'      => $x[1]->asesor?->name,
                'persiapan'   => null,   // isi bila nanti jadwal_asesmen punya kolom catatan
            ]);

        $next    = $jadwal->first();
        $selisih = $next ? (int) today()->diffInDays($next->tanggal->copy()->startOfDay(), false) : null;

        // Notifikasi (tabel `notifikasi` buatan sendiri)
        $notifs = Notifikasi::where('user_id', $user->id)->latest('created_at')->latest('id')->limit(5)->get();
        $unread = Notifikasi::where('user_id', $user->id)->where('is_read', false)->count();

        return view('asesi.dashboard.index', [
            'title'      => 'Dashboard',
            'user'       => $user,
            'initials'   => $initials,
            'noReg'      => $aktif?->kode_pendaftaran ?? sprintf('ASI-%s-%05d', $user->created_at->format('Y'), $user->id),
            'aktif'      => (bool) $aktif,
            'skemaAktif' => $aktif?->skema?->nama_skema,
            'tahap'      => $tahap,
            'persen'     => $tahap ? min(100, (int) round($tahap / 4 * 100)) : 0,
            'steps'      => $steps,
            'pesanTahap' => $pesan,
            'jadwal'     => $jadwal,
            'stat'       => [
                'skema'      => $diikuti->count(),
                'terdekat'   => $next?->tanggal->locale('id')->translatedFormat('d M Y'),
                'badgeH'     => $selisih === null ? 'Belum ada' : ($selisih <= 0 ? 'H-0 Hari Ini' : "H-{$selisih}"),
                'sertifikat' => Sertifikat::where('asesi_id', $user->id)->where('status', '!=', 'dicabut')->count(),
            ],
            'notifs'     => $notifs,
            'unread'     => $unread,
        ]);
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->id)->where('is_read', false)->update(['is_read' => true]);

        return back();
    }
}