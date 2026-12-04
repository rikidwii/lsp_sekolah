@php
    $user = auth()->user();
    $items = config("navigation.{$user->role}", []);
    $logo = \App\Models\Pengaturan::ambil('logo');

    $pendingAsesor = $user->role === 'admin'
        ? \App\Models\AsesorProfile::where('status_verifikasi', 'menunggu')->count()
        : null;

    $totalAsesi = $user->role === 'asesor'
        ? \App\Models\User::where('role', 'asesi')->count()
        : null;

    $totalSkema = $user->role === 'asesi'
        ? \App\Models\SkemaSertifikasi::where('status', 'aktif')->count()
        : null;

    $totalSkemaAdmin = $user->role === 'admin'
        ? \App\Models\SkemaSertifikasi::count()
        : null;

    $inisial = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
@endphp

<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-slate-100 -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col">
    <div class="px-5 py-6 flex items-center gap-3 border-b border-slate-100">
        @if ($logo)
            <img src="{{ asset('storage/'.$logo) }}" alt="Logo LSP" class="w-11 h-11 rounded-xl object-cover">
        @else
            <div class="w-11 h-11 rounded-xl bg-emerald-700 flex items-center justify-center text-white">
                <x-icon name="certificate" class="w-6 h-6" />
            </div>
        @endif
        <div>
            <p class="font-semibold text-slate-800 leading-tight">Lembaga Sertifikasi</p>
            <p class="text-xs text-emerald-600 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Portal Asesi Resmi
            </p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-1">
        <p class="px-2 pb-2 text-xs font-semibold text-slate-400 tracking-wide">NAVIGASI UTAMA</p>

        @foreach ($items as $item)
            @php
                $url = route($item['route'], $item['params'] ?? []);
                $active = isset($item['active'])
                    ? request()->routeIs($item['active'])
                    : request()->url() === $url;
                $badge = $item['badge'] ?? null;
                if (($item['dynamic_badge'] ?? null) === 'pending_asesor') {
                    $badge = $pendingAsesor > 0 ? $pendingAsesor.' Baru' : null;
                }
                if (($item['dynamic_badge'] ?? null) === 'total_asesi') {
                    $badge = (string) $totalAsesi;
                }
                if (($item['dynamic_badge'] ?? null) === 'total_skema') {
                    $badge = $totalSkema.' Skema';
                }
                if (($item['dynamic_badge'] ?? null) === 'total_skema_admin') {
                    $badge = $totalSkemaAdmin.' Skema';
                }
            @endphp
            <a href="{{ $url }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                      {{ $active ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                <x-icon :name="$item['icon']" class="w-5 h-5 {{ $active ? 'text-white' : 'text-slate-400' }}" />
                <span class="flex-1">{{ $item['label'] }}</span>
                @if ($badge)
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $badge }}</span>
                @endif
                @if (! empty($item['dot']))
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="px-4 pb-4 space-y-3">
        @if ($user->isAdmin())
            <p class="px-2 pb-1 text-xs font-semibold text-slate-400 tracking-wide">SISTEM & AKUN</p>

            <a href="{{ route('admin.pengaturan') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-emerald-50 text-emerald-800 font-medium text-sm {{ request()->routeIs('admin.pengaturan*') ? 'ring-2 ring-emerald-300' : '' }}">
                <span class="w-8 h-8 rounded-lg bg-emerald-700 text-white flex items-center justify-center">
                    <x-icon name="gear" class="w-4 h-4" />
                </span>
                Pengaturan sistem
            </a>

            <a href="{{ route('admin.profil') }}"
               class="flex items-center gap-3 px-3 py-3 rounded-xl border text-sm {{ request()->routeIs('admin.profil*') ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-100 hover:bg-slate-50' }}">
                @if ($user->foto_profil)
                    <img src="{{ asset('storage/'.$user->foto_profil) }}" alt="" class="w-9 h-9 rounded-lg object-cover shrink-0">
                @else
                    <span class="w-9 h-9 rounded-lg bg-emerald-800 text-white flex items-center justify-center text-xs font-semibold shrink-0">{{ $inisial }}</span>
                @endif
                <div class="min-w-0">
                    <p class="font-medium text-slate-800 truncate">{{ $user->name }}</p>
                    <p class="text-slate-400 text-xs">Status: {{ ucfirst($user->status) }}</p>
                </div>
            </a>
        @else
            <div class="px-3 py-3 rounded-xl bg-emerald-50 text-sm space-y-1">
                <p class="font-semibold text-slate-800 flex items-center gap-2">
                    <x-icon name="headset" class="w-4 h-4 text-emerald-700" /> Pusat Bantuan
                </p>
                <p class="text-slate-500 text-xs">Butuh panduan pengisian dokumen asesmen?</p>
                <a href="mailto:admin@lsp-sekolah.sch.id" class="text-emerald-700 text-xs font-medium">Hubungi Admin →</a>
            </div>

            @if ($user->isAsesor())
                <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl border border-slate-100 text-sm">
                    <span class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-semibold text-xs">
                        {{ $inisial }}
                    </span>
                    <div class="flex-1">
                        <p class="font-medium text-slate-800 leading-tight">{{ $user->name }}</p>
                        <p class="text-slate-400 text-xs">{{ $user->asesorProfile?->no_registrasi_bnsp ?? '-' }}</p>
                    </div>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
            @endif
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2.5 text-sm font-medium text-rose-500 hover:bg-rose-50 rounded-xl">
                <x-icon name="logout" class="w-5 h-5" /> Log Out
            </button>
        </form>
    </div>
</aside>

<div id="sidebar-backdrop" class="fixed inset-0 bg-black/30 z-30 hidden lg:hidden"></div>