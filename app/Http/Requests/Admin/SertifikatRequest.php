<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SertifikatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware role:admin di route
    }

    /** Sertifikat yang sudah terbit selalu disimpan sebagai terbit; draf hanya bila memilih "Simpan sebagai Draf". */
    public function publikasi(): bool
    {
        $s = $this->route('sertifikat');

        return $this->input('aksi') === 'terbitkan' || ($s && $s->status !== 'draf');
    }

    public function rules(): array
    {
        $s = $this->route('sertifikat');
        $publikasi = $this->publikasi();
        $perluBerkas = $publikasi && (! $s || $s->status === 'draf') && ! filled($s?->file_path);
        $wajib = $publikasi ? 'required' : 'nullable';

        return [
            'aksi' => ['required', Rule::in(['draf', 'terbitkan'])],
            'penilaian_id' => $s ? ['nullable'] : ['required', 'integer'],
            'nomor_sertifikat' => [$wajib, 'string', 'max:100', Rule::unique('sertifikat', 'nomor_sertifikat')->ignore($s?->id)],
            'tanggal_terbit' => [$wajib, 'date', 'before_or_equal:today'],
            'tanggal_kadaluarsa' => array_filter([$wajib, 'date', $this->filled('tanggal_terbit') ? 'after:tanggal_terbit' : null]),
            'berkas' => [Rule::requiredIf($perluBerkas), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:15360'],
            'status' => ['nullable', Rule::in(['aktif', 'dicabut'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'penilaian_id' => 'asesi',
            'nomor_sertifikat' => 'nomor seri sertifikat',
            'tanggal_terbit' => 'tanggal terbit',
            'tanggal_kadaluarsa' => 'masa berlaku',
            'berkas' => 'berkas sertifikat',
        ];
    }

    public function messages(): array
    {
        return [
            'penilaian_id.required' => 'Pilih asesi yang akan diterbitkan sertifikatnya.',
            'nomor_sertifikat.required' => 'Nomor seri sertifikat wajib diisi untuk menerbitkan.',
            'nomor_sertifikat.unique' => 'Nomor seri ini sudah dipakai sertifikat lain.',
            'tanggal_terbit.required' => 'Tanggal terbit wajib diisi untuk menerbitkan.',
            'tanggal_terbit.before_or_equal' => 'Tanggal terbit tidak boleh melewati hari ini.',
            'tanggal_kadaluarsa.required' => 'Tanggal berlaku hingga wajib diisi untuk menerbitkan.',
            'tanggal_kadaluarsa.after' => 'Tanggal berlaku hingga harus setelah tanggal terbit.',
            'berkas.required' => 'Unggah berkas sertifikat terlebih dahulu untuk menerbitkan.',
            'berkas.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            'berkas.max' => 'Ukuran berkas maksimal 15MB.',
            'berkas.uploaded' => 'Unggahan gagal. Pastikan ukuran berkas tidak melebihi batas server (cek upload_max_filesize di php.ini).',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->route('sertifikat') || $v->errors()->has('penilaian_id')) {
                return;
            }

            $id = (int) $this->input('penilaian_id');

            if (! DB::table('penilaian')->where('id', $id)->where('status_kelulusan', 'kompeten')->exists()) {
                $v->errors()->add('penilaian_id', 'Asesi yang dipilih tidak ditemukan atau belum dinyatakan kompeten.');

                return;
            }

            if (DB::table('sertifikat')->where('penilaian_id', $id)->exists()) {
                $v->errors()->add('penilaian_id', 'Asesi ini sudah memiliki sertifikat atau draf. Lanjutkan dari daftar sertifikat.');
            }
        });
    }
}