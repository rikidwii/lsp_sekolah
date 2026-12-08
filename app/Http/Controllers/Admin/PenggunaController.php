<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $role = in_array($request->query('role'), ['admin', 'asesor', 'asesi'], true) ? $request->query('role') : '';
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : '';
        $akses = in_array($request->query('akses'), ['super_admin', 'staf', 'asesor', 'asesi'], true) ? $request->query('akses') : '';
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with(['asesiProfile', 'asesorProfile.kompetensi'])
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($akses !== '', function ($q) use ($akses) {
                match ($akses) {
                    'super_admin' => $q->where('role', 'admin')->where('tingkat_admin', 'super_admin'),
                    'staf' => $q->where('role', 'admin')->where(fn ($x) => $x->where('tingkat_admin', 'staf')->orWhereNull('tingkat_admin')),
                    default => $q->where('role', $akses),
                };
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhereHas('asesiProfile', fn ($a) => $a->where('nis_nisn', 'like', "%{$search}%"))
                        ->orWhereHas('asesorProfile', fn ($a) => $a->where('no_registrasi_bnsp', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("FIELD(role, 'admin', 'asesor', 'asesi')")
            ->orderBy('name')
            ->paginate(6)
            ->withQueryString();

        $total = User::count();
        $asesi = User::where('role', 'asesi')->count();
        $admin = User::where('role', 'admin')->count();
        $superAdmin = User::where('role', 'admin')->where('tingkat_admin', 'super_admin')->count();

        $stats = [
            'total' => $total,
            'baru_bulan_ini' => User::whereYear('created_at', now()->year)->whereMonth('created_at', now()->month)->count(),
            'asesi' => $asesi,
            'asesi_persen' => $total > 0 ? round($asesi / $total * 100, 1) : 0,
            'asesor' => User::where('role', 'asesor')->where('status', 'aktif')
                ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))->count(),
            'admin' => $admin,
            'super_admin' => $superAdmin,
            'staf' => $admin - $superAdmin,
        ];

        $jumlah = [
            '' => $total,
            'admin' => $admin,
            'asesor' => User::where('role', 'asesor')->count(),
            'asesi' => $asesi,
        ];

        return view('admin.pengguna.index', [
            'title' => 'Kelola Pengguna',
            'users' => $users,
            'stats' => $stats,
            'jumlah' => $jumlah,
            'roleAktif' => $role,
            'filters' => compact('search', 'status', 'akses'),
        ]);
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['status' => $user->status === 'aktif' ? 'nonaktif' : 'aktif']);

        return back()->with('success', "Akun {$user->name} sekarang berstatus {$user->status}.");
    }

    public function resetSandi(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Sandi akun Anda sendiri tidak direset dari sini.');
        }

        $sementara = Str::password(10, symbols: false);
        $user->forceFill(['password' => $sementara, 'remember_token' => Str::random(60)])->save();

        return back()->with('success', "Sandi {$user->name} direset. Sandi sementara: {$sementara} (catat sekarang, hanya ditampilkan sekali).");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->status === 'aktif') {
            return back()->with('error', 'Nonaktifkan akun terlebih dahulu sebelum menghapusnya.');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return back()->with('error', "Akun {$user->name} masih punya data terkait (pendaftaran, jadwal, atau sertifikat) sehingga tidak bisa dihapus. Biarkan berstatus nonaktif.");
            }

            throw $e;
        }

        return back()->with('success', "Akun {$user->name} berhasil dihapus.");
    }
    public function export(Request $request): StreamedResponse
{
    $role = in_array($request->query('role'), ['admin', 'asesor', 'asesi'], true) ? $request->query('role') : '';
    $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : '';
    $search = trim((string) $request->query('q', ''));

    $users = User::query()
        ->with(['asesiProfile', 'asesorProfile.kompetensi'])
        ->when($role !== '', fn ($q) => $q->where('role', $role))
        ->when($status !== '', fn ($q) => $q->where('status', $status))
        ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
            ->where('name', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")))
        ->orderBy('role')->orderBy('name')
        ->get();

    return response()->streamDownload(function () use ($users) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nama', 'Email', 'Role', 'Tingkat Admin', 'NIP / No. Registrasi / NISN', 'Bidang / Asal Sekolah', 'Status', 'Terakhir Aktif']);

        foreach ($users as $u) {
            $id = match ($u->role) {
                'admin' => $u->nip,
                'asesor' => $u->asesorProfile?->no_registrasi_bnsp,
                default => $u->asesiProfile?->nis_nisn,
            };
            $bidang = match ($u->role) {
                'asesor' => $u->asesorProfile?->kompetensi->first()?->nama_kompetensi,
                'asesi' => $u->asesiProfile?->asal_sekolah,
                default => null,
            };
            
            fputcsv($out, [
                $u->name, $u->email, $u->role, $u->tingkat_admin ?? '-',
                $id ? "\t".$id : '-', $bidang ?: '-', $u->status,
                $u->terakhir_aktif?->format('d/m/Y H:i') ?? '-',
                ]);
            }
            fclose($out);
        }, 'pengguna-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}