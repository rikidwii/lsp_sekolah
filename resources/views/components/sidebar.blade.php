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
    $portalLabel = match ($user->role) {
    'admin'  => 'Portal Admin',
    'asesor' => 'Portal Asesor Resmi',
    default  => 'Portal Asesi Resmi',
};
@endphp

<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-slate-100 -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col">
    <div class="px-5 py-6 flex items-center gap-3 border-b border-slate-100">
    @if ($logo)
        <img src="{{ asset('storage/'.$logo) }}" alt="Logo LSP" class="w-11 h-11 rounded-xl object-cover">
    @else
        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-600 to-emerald-800 flex items-center justify-center text-white shadow-sm ring-2 ring-emerald-100">
            
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
            </svg>
        </div>
    @endif
    <div>
        <p class="font-semibold text-slate-800 leading-tight">Lembaga Sertifikasi</p>
        <p class="text-xs text-emerald-600 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ $portalLabel }}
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
                <a href="{{ route('asesor.profil.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl border transition text-sm {{ request()->routeIs('asesor.profil.*') ? 'border-emerald-300 bg-emerald-50/70' : 'border-slate-100 hover:bg-slate-50' }}">
                    <span class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-semibold text-xs">
                        {{ $inisial }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-slate-800 leading-tight truncate">{{ $user->name }}</p>
                        <p class="text-slate-400 text-xs truncate">{{ $user->asesorProfile?->no_registrasi_bnsp ?? '-' }}</p>
                    </div>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </a>
            @endif
        @endif
@if (auth()->check() && auth()->user()->role === 'asesi')
    @php
        $u = auth()->user();
        $parts = preg_split('/\s+/', trim($u->name ?? 'A'));
        $inisial = strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
        $nisn = $u->asesiProfile?->nis_nisn ?: '-';
        $isProfilActive = request()->routeIs('asesi.profil.*');
    @endphp
    <a href="{{ route('asesi.profil.index') }}"
       class="mb-3 flex items-center gap-3 rounded-xl border-l-4 border-l-[#0b5a49] bg-gradient-to-r from-emerald-50/90 to-slate-50 p-3 transition-all hover:shadow-sm {{ $isProfilActive ? 'ring-1 ring-[#0b5a49]/40 bg-emerald-50' : '' }}">
        @if ($u->foto_profil)
            <img src="{{ asset('storage/' . $u->foto_profil) }}" alt="{{ $u->name }}"
                 class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-emerald-200">
        @else
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-emerald-300 bg-white text-xs font-bold text-[#0b5a49]">
                {{ $inisial }}
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-bold text-[#0b5a49]">{{ $u->name }}</p>
            <p class="truncate font-mono text-[10px] text-slate-500">NISN: {{ $nisn }}</p>
        </div>
        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
    </a>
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