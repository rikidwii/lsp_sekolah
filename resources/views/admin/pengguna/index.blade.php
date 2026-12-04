<x-layouts.app :title="$title">
    @php
        $tabs = ['' => 'Semua', 'admin' => 'Admin', 'asesor' => 'Asesor', 'asesi' => 'Asesi'];
        $avatar = ['bg-emerald-700', 'bg-sky-600', 'bg-violet-600', 'bg-amber-600', 'bg-rose-500', 'bg-teal-600'];
        $inisial = fn ($n) => mb_strtoupper(collect(explode(' ', $n))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));
        $sel = 'rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500';
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <p class="text-xs text-slate-400">Portal Admin <span class="mx-1">›</span> <span class="text-emerald-700 font-medium">Kelola Pengguna</span></p>
            <span class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Manajemen Akses LSP
            </span>
            <h2 class="text-2xl font-bold text-slate-900 mt-2">Kelola Pengguna</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-2xl">Manajemen data akun administrator, asesor penguji berlisensi, dan asesi (siswa) dalam sistem LSP.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" disabled title="Fitur belum tersedia" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-300 cursor-not-allowed">Ekspor Data</button>
            <a href="{{ route('placeholder', ['title' => 'Tambah Pengguna']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                <x-icon name="plus" /> Tambah Pengguna
            </a>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-slate-100 border-b-4 border-b-sky-400 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Pengguna</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ number_format($stats['total'], 0, ',', '.') }} <span class="text-sm font-medium text-slate-500">Akun</span></p>
            <p class="text-xs text-slate-400 mt-2"><span class="text-emerald-600 font-semibold">↑ +{{ $stats['baru_bulan_ini'] }}</span> pengguna baru bulan ini</p>
        </div>
        <div class="bg-white border border-slate-100 border-b-4 border-b-emerald-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Asesi Terdaftar</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ number_format($stats['asesi'], 0, ',', '.') }} <span class="text-sm font-medium text-slate-500">Siswa</span></p>
            <p class="text-xs text-slate-400 mt-2"><span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span>{{ $stats['asesi_persen'] }}% dari total akun LSP</p>
        </div>
        <div class="bg-white border border-slate-100 border-b-4 border-b-violet-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Asesor Aktif</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['asesor'] }} <span class="text-sm font-medium text-slate-500">Asesor</span></p>
            <p class="text-xs text-slate-400 mt-2">Sudah disetujui admin LSP</p>
        </div>
        <div class="bg-white border border-slate-100 border-b-4 border-b-amber-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Administrator</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['admin'] }} <span class="text-sm font-medium text-slate-500">Admin</span></p>
            <p class="text-xs text-slate-400 mt-2"><span class="inline-block w-1.5 h-1.5 rounded-full bg-amber-500 mr-1"></span>{{ $stats['super_admin'] }} Super Admin, {{ $stats['staf'] }} Admin Staf</p>
        </div>
    </div>

    {{-- Tab & filter --}}
    <div class="bg-white border border-slate-100 rounded-2xl p-4 mb-6 space-y-4">
        <div class="flex gap-1 bg-slate-100/70 rounded-xl p-1 w-fit max-w-full overflow-x-auto">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.pengguna.index', array_merge(request()->except(['page', 'role']), $key === '' ? [] : ['role' => $key])) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap {{ $roleAktif === $key ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    {{ $label }}
                    <span class="text-[11px] px-1.5 py-0.5 rounded-md {{ $roleAktif === $key ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/70 text-slate-500' }}">{{ $jumlah[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.pengguna.index') }}" class="flex flex-col lg:flex-row gap-3">
            @if ($roleAktif !== '')
                <input type="hidden" name="role" value="{{ $roleAktif }}">
            @endif
            <div class="relative flex-1">
                <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari nama, email, NIP, NISN, atau ID..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <select name="akses" onchange="this.form.submit()" class="{{ $sel }}">
                <option value="">Semua Hak Akses</option>
                <option value="super_admin" @selected($filters['akses'] === 'super_admin')>Super Admin</option>
                <option value="staf" @selected($filters['akses'] === 'staf')>Admin Staf</option>
                <option value="asesor" @selected($filters['akses'] === 'asesor')>Asesor Penguji</option>
                <option value="asesi" @selected($filters['akses'] === 'asesi')>Asesi (Siswa)</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="{{ $sel }}">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
            </select>
            <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-medium hover:bg-slate-200">
                <x-icon name="filter" /> Filter
            </button>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[960px]">
                <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-6 py-4 font-semibold">Pengguna / Identitas</th>
                        <th class="text-left px-3 py-4 font-semibold">Role & Hak Akses</th>
                        <th class="text-left px-3 py-4 font-semibold">Bidang / Spesialisasi</th>
                        <th class="text-left px-3 py-4 font-semibold">Terakhir Aktif</th>
                        <th class="text-left px-3 py-4 font-semibold">Status Akun</th>
                        <th class="text-right px-6 py-4 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        @php
                            $aktif = $u->status === 'aktif';
                            $diri = $u->is(auth()->user());

                            if ($u->role === 'admin') {
                                $super = $u->tingkat_admin === 'super_admin';
                                $roleLabel = $super ? 'Super Admin' : 'Admin Staf';
                                $roleStyle = $super ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700';
                                $meta = 'NIP. '.($u->nip ?: '-');
                                $bidang = '-';
                            } elseif ($u->role === 'asesor') {
                                $roleLabel = 'Asesor Penguji';
                                $roleStyle = 'bg-violet-50 text-violet-700';
                                $meta = $u->asesorProfile?->no_registrasi_bnsp ?: '-';
                                $bidang = $u->asesorProfile?->kompetensi->first()?->nama_kompetensi ?: '-';
                            } else {
                                $roleLabel = 'Asesi (Siswa)';
                                $roleStyle = 'bg-teal-50 text-teal-700';
                                $meta = 'NISN: '.($u->asesiProfile?->nis_nisn ?: '-');
                                $bidang = $u->asesiProfile?->asal_sekolah ?: '-';
                            }

                            $la = $u->terakhir_aktif;
                            $lastText = ! $la
                                ? 'Belum pernah login'
                                : ($la->isToday() ? 'Hari ini, '.$la->format('H:i')
                                    : ($la->isYesterday() ? 'Kemarin, '.$la->format('H:i')
                                        : $la->copy()->locale('id')->translatedFormat('d M Y')));
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="px-6 py-5">
                                <div class="flex items-start gap-3">
                                    <span class="w-11 h-11 rounded-full {{ $aktif ? $avatar[$u->id % count($avatar)] : 'bg-slate-300' }} text-white text-sm font-semibold flex items-center justify-center shrink-0">{{ $inisial($u->name) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800">{{ $u->name }}@if ($diri) <span class="ml-1 text-[10px] font-semibold text-emerald-600">(Anda)</span>@endif</p>
                                        <p class="text-xs text-slate-500 truncate">{{ $u->email }}</p>
                                        <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $meta }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-5"><span class="inline-flex px-3 py-1.5 rounded-full text-xs font-medium {{ $roleStyle }}">{{ $roleLabel }}</span></td>
                            <td class="px-3 py-5 text-slate-600">{{ $bidang }}</td>
                            <td class="px-3 py-5 text-slate-600 text-xs">{{ $lastText }}</td>
                            <td class="px-3 py-5">
                                <form method="POST" action="{{ route('admin.pengguna.status', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" @disabled($diri) title="{{ $diri ? 'Akun sendiri tidak dapat dinonaktifkan' : 'Ubah status akun' }}" class="inline-flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <span class="relative w-11 h-6 rounded-full transition {{ $aktif ? 'bg-emerald-600' : 'bg-slate-300' }}">
                                            <span class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white transition {{ $aktif ? 'translate-x-5' : '' }}"></span>
                                        </span>
                                        <span class="text-xs font-medium {{ $aktif ? 'text-emerald-700' : 'text-slate-400' }}">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex items-center justify-end gap-1 text-slate-400">
                                    <a href="{{ route('placeholder', ['title' => 'Detail Pengguna']) }}" title="Lihat detail" class="p-2 rounded-lg hover:bg-slate-100 hover:text-slate-700"><x-icon name="eye" /></a>
                                    <a href="{{ route('placeholder', ['title' => 'Edit Pengguna']) }}" title="Edit" class="p-2 rounded-lg hover:bg-slate-100 hover:text-slate-700"><x-icon name="pencil" /></a>

                                    @if ($aktif)
                                        @unless ($diri)
                                            <form method="POST" action="{{ route('admin.pengguna.reset', $u) }}" onsubmit="return confirm(@js('Reset sandi '.$u->name.'? Sandi sementara akan dibuat dan ditampilkan sekali.'))">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Reset sandi" class="p-2 rounded-lg hover:bg-slate-100 hover:text-slate-700"><x-icon name="key" /></button>
                                            </form>
                                        @endunless
                                    @else
                                        <form method="POST" action="{{ route('admin.pengguna.destroy', $u) }}" onsubmit="return confirm(@js('Hapus akun '.$u->name.'? Tindakan ini tidak dapat dibatalkan.'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus akun" class="p-2 rounded-lg hover:bg-rose-50 hover:text-rose-600"><x-icon name="trash" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 text-sm text-slate-500">
            <p>
                @if ($users->total() > 0)
                    Menampilkan {{ $users->firstItem() }} - {{ $users->lastItem() }} dari {{ number_format($users->total(), 0, ',', '.') }} total akun
                @else
                    Tidak ada data
                @endif
            </p>
            <x-pagination :paginator="$users" />
        </div>
    </div>
</x-layouts.app>p