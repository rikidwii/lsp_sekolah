<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if ($user->status === 'nonaktif') {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin LSP.'])
                ->onlyInput('email');
        }

        if ($user->isAsesor()) {
            $profile = $user->asesorProfile;
            $status = $profile?->status_verifikasi;

            if ($status !== 'disetujui') {
                Auth::logout();
                $catatan = $profile?->catatan_verifikasi ? ' Catatan admin: '.$profile->catatan_verifikasi : '';

                return match ($status) {
                    'ditolak' => back()
                        ->withErrors(['email' => 'Pendaftaran asesor Anda ditolak.'.$catatan])
                        ->onlyInput('email'),
                    'perlu_revisi' => back()
                        ->withErrors(['email' => 'Berkas pendaftaran Anda perlu direvisi.'.$catatan.' Hubungi admin LSP.'])
                        ->onlyInput('email'),
                    default => redirect()->route('register.pending'),
                };
            }
        }

        $request->session()->regenerate();
        $user->forceFill(['terakhir_aktif' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}