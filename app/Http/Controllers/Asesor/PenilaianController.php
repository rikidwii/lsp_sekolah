<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\DetailPenilaianUnit;
use App\Models\Penilaian;
use App\Models\Pendaftaran;
use App\Models\PesertaJadwal;
use App\Models\UnitKompetensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PenilaianController extends Controller
{
    public function show(int $pendaftaranId): View
    {
        $pendaftaran = Pendaftaran::with([
            'asesi.asesiProfile',
            'skema.unitKompetensi' => fn ($q) => $q->orderBy('urutan')->orderBy('id'),
            'pesertaJadwal.jadwal',
            'pesertaJadwal.penilaian.detailUnit',
        ])->findOrFail($pendaftaranId);

        $asesi = $pendaftaran->asesi;
        $skema = $pendaftaran->skema;
        $units = $skema?->unitKompetensi ?? collect();
        $pesertaJadwal = $pendaftaran->pesertaJadwal;
        $jadwal = $pesertaJadwal?->jadwal;
        $penilaian = $pesertaJadwal?->penilaian;
        $detailMap = $penilaian
            ? $penilaian->detailUnit->keyBy('unit_kompetensi_id')
            : collect();

        return view('asesor.asesi.nilai', [
            'title' => 'Detail Penilaian — ' . ($asesi?->name ?? 'Asesi'),
            'pendaftaran' => $pendaftaran,
            'asesi' => $asesi,
            'profile' => $asesi?->asesiProfile,
            'skema' => $skema,
            'jadwal' => $jadwal,
            'pesertaJadwal' => $pesertaJadwal,
            'units' => $units,
            'penilaian' => $penilaian,
            'detailMap' => $detailMap,
        ]);
    }

    public function store(Request $request, int $pendaftaranId): RedirectResponse
    {
        $pendaftaran = Pendaftaran::with([
            'skema.unitKompetensi',
            'pesertaJadwal.penilaian.detailUnit',
        ])->findOrFail($pendaftaranId);

        $validated = $request->validate([
            'skor_ujian_teori' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skor_ujian_praktik' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rekomendasi' => ['required', 'in:kompeten,belum_kompeten'],
            'catatan_asesor' => ['nullable', 'string', 'max:2000'],
            'unit' => ['nullable', 'array'],
            'unit.*.hasil' => ['nullable', 'in:kompeten,belum_kompeten'],
            'unit.*.catatan' => ['nullable', 'string', 'max:1500'],
            'unit.*.bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $pesertaJadwal = $pendaftaran->pesertaJadwal;
        if (! $pesertaJadwal) {
            return back()->withErrors([
                'peserta_jadwal' => 'Asesi ini belum terhubung ke jadwal asesmen (peserta_jadwal).',
            ])->withInput();
        }

        DB::transaction(function () use ($request, $validated, $pendaftaran, $pesertaJadwal) {
            $penilaian = Penilaian::updateOrCreate(
                ['peserta_jadwal_id' => $pesertaJadwal->id],
                [
                    'asesor_id' => Auth::id(),
                    'skor_ujian_teori' => $validated['skor_ujian_teori'] ?? null,
                    'skor_ujian_praktik' => $validated['skor_ujian_praktik'] ?? null,
                    'catatan_asesor' => $validated['catatan_asesor'] ?? null,
                    'status_kelulusan' => $validated['rekomendasi'],
                    'tanggal_penilaian' => now()->toDateString(),
                ]
            );

            $existingDetails = $penilaian->detailUnit()->get()->keyBy('unit_kompetensi_id');
            $unitInputs = $validated['unit'] ?? [];
            $units = $pendaftaran->skema?->unitKompetensi ?? collect();

            foreach ($units as $unit) {
                $uid = $unit->id;
                $rowInput = $unitInputs[$uid] ?? [];
                $existing = $existingDetails->get($uid);
                $buktiPath = $existing?->bukti_file;

                if ($request->hasFile("unit.{$uid}.bukti_file")) {
                    if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                        Storage::disk('public')->delete($buktiPath);
                    }
                    $buktiPath = $request->file("unit.{$uid}.bukti_file")
                        ->store("bukti-penilaian/{$penilaian->id}", 'public');
                }

                $hasil = $rowInput['hasil'] ?? $existing?->hasil;
                $catatan = array_key_exists('catatan', $rowInput)
                    ? $rowInput['catatan']
                    : $existing?->catatan;

                if (! is_null($hasil) || ! empty($catatan) || ! empty($buktiPath) || $existing) {
                    DetailPenilaianUnit::updateOrCreate(
                        [
                            'penilaian_id' => $penilaian->id,
                            'unit_kompetensi_id' => $uid,
                        ],
                        [
                            'hasil' => $hasil,
                            'catatan' => $catatan,
                            'bukti_file' => $buktiPath,
                        ]
                    );
                }
            }

            if ($pendaftaran->status !== 'selesai') {
                $pendaftaran->update(['status' => 'selesai']);
            }
        });

        return redirect()
            ->route('asesor.penilaian.show', $pendaftaran->id)
            ->with('success', 'Penilaian asesmen berhasil disimpan.');
    }

    public function destroyBukti(int $detailId): RedirectResponse
    {
        $detail = DetailPenilaianUnit::with('penilaian.pesertaJadwal')->findOrFail($detailId);
        $pendaftaranId = $detail->penilaian?->pesertaJadwal?->pendaftaran_id;

        if ($detail->bukti_file && Storage::disk('public')->exists($detail->bukti_file)) {
            Storage::disk('public')->delete($detail->bukti_file);
        }

        $detail->update(['bukti_file' => null]);

        if ($pendaftaranId) {
            return redirect()
                ->route('asesor.penilaian.show', $pendaftaranId)
                ->with('success', 'File bukti berhasil dihapus.');
        }

        return back()->with('success', 'File bukti berhasil dihapus.');
    }
}