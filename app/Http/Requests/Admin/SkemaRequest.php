<?php

namespace App\Http\Requests\Admin;

use App\Models\AsesorProfile;
use App\Models\SkemaSertifikasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkemaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware role:admin di route
    }

    /** Skema berstatus aktif hanya jika bukan "draft" dan toggle dibuka. */
    public function menerbitkan(): bool
    {
        return $this->input('aksi') !== 'draft' && $this->boolean('status_aktif');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'peluang_karir' => collect($this->input('peluang_karir', []))
                ->map(fn ($t) => trim((string) $t))
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        $skemaId = $this->route('skema')?->id;

        return [
            'nama_skema' => ['required', 'string', 'max:255'],
            'kode_skema' => ['required', 'string', 'max:50', Rule::unique('skema_sertifikasi', 'kode_skema')->ignore($skemaId)],
            'kategori' => ['required', Rule::in(SkemaSertifikasi::KATEGORI)],
            'jenis_skema' => ['required', Rule::in(['klaster', 'okupasi', 'kkni'])],
            'deskripsi' => ['required', 'string'],
            'peluang_karir' => ['nullable', 'array', 'max:10'],
            'peluang_karir.*' => ['string', 'max:50'],

            'tanggal_pelaksanaan' => ['required', 'date', 'after_or_equal:batas_daftar'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'kuota_gelombang' => ['required', 'integer', 'min:1', 'max:10000'],
            'batas_daftar' => ['required', 'date'],
            'silabus' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],

            'units' => ['nullable', 'array'],
            'units.*.id' => ['nullable', 'integer'],
            'units.*.kode_unit' => ['required', 'string', 'max:50', 'distinct'],
            'units.*.judul_unit' => ['required', 'string', 'max:255'],
            'units.*.standar_rujukan' => ['nullable', 'string', 'max:255'],
            'units.*.jumlah_elemen' => ['nullable', 'integer', 'min:0', 'max:99'],

            'asesor_ids' => [Rule::requiredIf($this->menerbitkan()), 'nullable', 'array'],
            'asesor_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($q) {
                    $q->where('role', 'asesor')
                        ->whereIn('id', AsesorProfile::where('status_verifikasi', 'disetujui')->select('user_id'));
                }),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_skema' => 'nama skema',
            'kode_skema' => 'kode skema',
            'jenis_skema' => 'format skema',
            'deskripsi' => 'deskripsi',
            'peluang_karir.*' => 'peluang karir',
            'tanggal_pelaksanaan' => 'tanggal pelaksanaan',
            'waktu_mulai' => 'waktu mulai',
            'kuota_gelombang' => 'kuota peserta',
            'batas_daftar' => 'batas pendaftaran',
            'silabus' => 'dokumen silabus',
            'units.*.judul_unit' => 'judul unit',
            'units.*.standar_rujukan' => 'standar rujukan',
            'units.*.jumlah_elemen' => 'jumlah elemen',
            'asesor_ids' => 'asesor penguji',
            'asesor_ids.*' => 'asesor penguji',
        ];
    }

    public function messages(): array
    {
        return [
            'kode_skema.unique' => 'Kode skema ini sudah dipakai skema lain.',
            'tanggal_pelaksanaan.after_or_equal' => 'Tanggal pelaksanaan tidak boleh lebih awal dari batas pendaftaran.',
            'waktu_mulai.date_format' => 'Format waktu mulai tidak valid.',
            'silabus.mimes' => 'Dokumen silabus harus berformat PDF.',
            'silabus.max' => 'Ukuran dokumen silabus maksimal 5MB.',
            'units.*.kode_unit.required' => 'Kode unit pada baris :position wajib diisi.',
            'units.*.kode_unit.distinct' => 'Kode unit pada baris :position duplikat.',
            'units.*.judul_unit.required' => 'Judul unit pada baris :position wajib diisi.',
            'asesor_ids.required' => 'Pilih minimal 1 asesor penguji sebelum menerbitkan skema.',
            'asesor_ids.*.exists' => 'Asesor yang dipilih belum disetujui atau tidak ditemukan.',
        ];
    }
}