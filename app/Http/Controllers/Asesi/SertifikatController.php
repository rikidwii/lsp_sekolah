<?php

namespace App\Http\Controllers\Asesi;

use App\Http\Controllers\Controller;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SertifikatController extends Controller
{
    /** Halaman "Sertifikat Saya": semua sertifikat yang sudah diterbitkan admin untuk asesi login. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $daftar = Sertifikat::with('skema')
            ->where('asesi_id', $user->id)
            ->where('status', '!=', 'dicabut')
            ->whereNotNull('file_path')
            ->orderByDesc('tanggal_terbit')->orderByDesc('id')
            ->get();

        // Membuka halaman ini = asesi sudah melihat sertifikatnya (dipakai dashboard untuk memajukan progres skema berikutnya).
        $this->tandaiDilihat($daftar->filter(fn ($s) => $this->kolomDilihat() && $s->dilihat_asesi_at === null));

        $sertifikat = $daftar->map(function ($s) use ($user) {
            $ext = strtolower(pathinfo($s->file_path, PATHINFO_EXTENSION));

            return (object) [
                'id'             => $s->id,
                'kode'           => $s->skema->kode_skema,
                'nama'           => $s->skema->nama_skema,
                'jenis'          => ['klaster' => 'Klaster', 'okupasi' => 'Okupasi', 'kkni' => 'KKNI'][strtolower((string) ($s->skema->jenis_skema ?? 'klaster'))] ?? 'Klaster',
                'nomor'          => $s->nomor_sertifikat,
                'nama_pemilik'   => $user->name,
                'tanggal_terbit' => $s->tanggal_terbit,
                'berlaku_sampai' => $s->tanggal_kadaluarsa,
                'aktif'          => $this->aktif($s),
                'tipe_berkas'    => $ext === 'pdf' ? 'pdf' : (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? 'image' : null),
                'lihat_url'      => route('asesi.sertifikat.lihat', $s->id),
                'download_url'   => route('asesi.sertifikat.unduh', $s->id),
                'demo'           => false,
            ];
        })->values();

        return view('asesi.sertifikat.index', [
            'title'        => 'Sertifikat Saya',
            'sertifikat'   => $sertifikat,
            'namaLsp'      => config('app.name'),
            'sinkronisasi' => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
        ]);
    }

    /** Tampilkan berkas di browser (pratinjau di kartu dan pop up). */
    public function lihat(Request $request, int $sertifikat)
    {
        [$s, $disk] = $this->berkas($request, $sertifikat);

        return Storage::disk($disk)->response($s->file_path, $this->namaFile($s), [], 'inline');
    }

    /** Unduh berkas sertifikat yang diunggah admin. */
    public function unduh(Request $request, int $sertifikat)
    {
        [$s, $disk] = $this->berkas($request, $sertifikat);
        $this->tandaiDilihat(collect([$s])->filter(fn ($x) => $this->kolomDilihat() && $x->dilihat_asesi_at === null));

        return Storage::disk($disk)->download($s->file_path, $this->namaFile($s));
    }

    /** Ambil sertifikat milik asesi login (404 bila bukan miliknya / dicabut / berkas tidak ada). */
    private function berkas(Request $request, int $id): array
    {
        $s = Sertifikat::where('id', $id)
            ->where('asesi_id', $request->user()->id)
            ->where('status', '!=', 'dicabut')
            ->whereNotNull('file_path')
            ->firstOrFail();

        $disk = collect(['local', 'public'])->first(fn ($d) => Storage::disk($d)->exists($s->file_path));
        abort_if(! $disk, 404, 'File sertifikat tidak ditemukan.');

        return [$s, $disk];
    }

    private function namaFile(Sertifikat $s): string
    {
        return 'Sertifikat-' . Str::slug($s->nomor_sertifikat) . '.' . (pathinfo($s->file_path, PATHINFO_EXTENSION) ?: 'pdf');
    }

    private function aktif(Sertifikat $s): bool
    {
        if ($s->status !== 'aktif') {
            return false;   // kadaluarsa
        }

        return ! $s->tanggal_kadaluarsa || $s->tanggal_kadaluarsa->endOfDay()->isFuture();
    }

    private function kolomDilihat(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('sertifikat', 'dilihat_asesi_at');
    }

    private function tandaiDilihat($koleksi): void
    {
        if ($koleksi->isNotEmpty()) {
            Sertifikat::whereIn('id', $koleksi->pluck('id'))->update(['dilihat_asesi_at' => now()]);
        }
    }
}