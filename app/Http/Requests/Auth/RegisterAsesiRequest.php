<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterAsesiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'asal_sekolah' => ['required', 'string', 'max:255'],
            'nis_nisn' => ['required', 'regex:/^\d{8,12}$/', 'unique:asesi_profiles,nis_nisn'],
            'password' => ['required', 'string', 'min:8'],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah terdaftar.',
            'nis_nisn.required' => 'NIS/NISN wajib diisi.',
            'nis_nisn.regex'    => 'NIS/NISN harus berupa 8 sampai 12 digit angka.',
            'nis_nisn.unique'   => 'NIS/NISN ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'agree.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.',
        ];
    }
}