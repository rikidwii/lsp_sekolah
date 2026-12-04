<x-layouts.app :title="$title">
    @php
        $inp = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500';
        $lbl = 'block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5';
        $v = fn ($k) => old($k, $nilai[$k] ?? '');
        $tabLain = ['Role & Hak Akses', 'Notifikasi & Email', 'Integrasi BNSP Cloud'];
        $terakhirText = $terakhir ? $terakhir->copy()->locale('id')->translatedFormat('d M Y, H:i').' WIB' : 'Belum pernah disimpan';
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">
            <p class="font-semibold mb-1">Pengaturan belum bisa disimpan:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-2xl font-bold text-slate-900">Pengaturan Sistem</h2>
                <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium">BNSP Certified</span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Kelola konfigurasi website, hak akses, lisensi resmi BNSP, dan notifikasi LSP Anda.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('guest.index') }}" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">Pratinjau Portal Publik</a>
            <button type="submit" form="form-pengaturan" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                <x-icon name="check" class="w-4 h-4" /> Simpan Pengaturan
            </button>
        </div>
    </div>

    {{-- Tab --}}
    <div class="flex flex-wrap gap-2 pb-5 mb-6 border-b border-slate-100">
        <span class="px-4 py-2 rounded-xl bg-emerald-800 text-white text-sm font-medium">Profil Website</span>
        @foreach ($tabLain as $tab)
            <span title="Belum tersedia" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-300 cursor-not-allowed">{{ $tab }}</span>
        @endforeach
    </div>

    <div class="grid xl:grid-cols-3 gap-6 items-start">
        {{-- Form --}}
        <div class="xl:col-span-2 min-w-0 space-y-6">
            <form id="form-pengaturan" method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data"
                  class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl">
                @csrf
                @method('PUT')

                <div class="flex items-start justify-between gap-3 px-6 py-5 border-b border-slate-100">
                    <div>
                        <h3 class="font-semibold text-slate-900 text-lg">Informasi Dasar Lembaga</h3>
                        <p class="text-xs text-slate-400 mt-1">Identitas resmi Lembaga Sertifikasi Profesi yang tercantum di sertifikat & sertifikasi BNSP.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Lisensi Aktif</span>
                </div>

                <div class="p-6 space-y-5">
                    {{-- Logo --}}
                    <div class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/30 p-4 flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="w-24 h-24 rounded-2xl border-2 border-dashed border-emerald-300 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img id="logo-preview" src="{{ $nilai['logo'] ? asset('storage/'.$nilai['logo']) : '' }}" alt="Logo LSP" class="w-full h-full object-cover {{ $nilai['logo'] ? '' : 'hidden' }}">
                            <span id="logo-kosong" class="text-[11px] text-emerald-700 text-center px-2 {{ $nilai['logo'] ? 'hidden' : '' }}">Ganti Logo</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-800">Logo Resmi LSP</p>
                            <p class="text-xs text-slate-500 mt-1">Format PNG, JPG, atau WEBP maksimal 2MB. Disarankan beresolusi 1:1 (minimal 400×400 px).</p>
                            <div class="flex items-center gap-4 mt-3">
                                <label class="px-4 py-2 rounded-lg border border-emerald-300 bg-white text-emerald-800 text-xs font-semibold cursor-pointer">
                                    Pilih File Baru
                                    <input type="file" id="logo-input" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                </label>
                                @if ($nilai['logo'])
                                    <label class="flex items-center gap-1.5 text-xs text-slate-500 cursor-pointer">
                                        <input type="checkbox" name="hapus_logo" value="1" class="rounded border-slate-300 text-rose-600" @checked(old('hapus_logo'))> Hapus logo saat disimpan
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $lbl }}">Nama LSP *</label>
                            <input type="text" name="nama_lsp" value="{{ $v('nama_lsp') }}" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Nomor Lisensi BNSP *</label>
                            <input type="text" name="nomor_lisensi" value="{{ $v('nomor_lisensi') }}" class="{{ $inp }} font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="{{ $lbl }} flex items-center justify-between">
                            <span>Alamat Lengkap Kantor LSP *</span>
                            <span class="normal-case font-normal text-[11px] text-slate-400">Digunakan pada kop surat & blanko sertifikasi</span>
                        </label>
                        <textarea name="alamat" rows="3" class="{{ $inp }}">{{ $v('alamat') }}</textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $lbl }}">Email Kontak Resmi *</label>
                            <input type="email" name="email_kontak" value="{{ $v('email_kontak') }}" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Nomor Telepon Kantor</label>
                            <input type="text" name="telepon" value="{{ $v('telepon') }}" class="{{ $inp }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $lbl }}">Website Publik / Subdomain</label>
                            <input type="text" name="website" value="{{ $v('website') }}" placeholder="https://lsp.sekolah.sch.id" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Ketua / Direktur LSP</label>
                            <input type="text" name="ketua" value="{{ $v('ketua') }}" class="{{ $inp }}">
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-slate-100">
                    <p class="text-xs text-slate-500 flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Terakhir disimpan: {{ $terakhirText }}</p>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.pengaturan') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">Simpan Perubahan</button>
                    </div>
                </div>
            </form>

            <div class="flex gap-3 bg-emerald-50 border border-emerald-100 rounded-2xl p-5 text-sm">
                <x-icon name="alert" class="text-emerald-600 shrink-0" />
                <p class="text-emerald-900"><span class="font-semibold">Ketentuan BNSP:</span> Setiap pergantian Nama Lembaga, Nomor Lisensi, atau Penanggung Jawab LSP wajib disertai Surat Keputusan (SK) resmi dari Badan Nasional Sertifikasi Profesi.</p>
            </div>
        </div>

        {{-- Panel kanan --}}
        <aside class="space-y-6 min-w-0">
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">Status Sistem</h3>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">Online</span>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3"><dt class="text-slate-500">Framework</dt><dd class="font-semibold text-slate-800">Laravel {{ $sistem['laravel'] }}</dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="text-slate-500">Versi PHP</dt><dd class="font-semibold text-slate-800">{{ $sistem['php'] }}</dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="text-slate-500">Sinkronisasi BNSP</dt><dd class="font-semibold text-slate-400">Belum terhubung</dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="text-slate-500">Berkas Unggahan</dt><dd class="font-semibold text-slate-800">{{ $sistem['storage'] }}</dd></div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Database Latency</dt>
                        <dd class="font-mono text-xs font-semibold text-emerald-700">{{ $sistem['latency'] }} ms ({{ $sistem['latency'] < 100 ? 'Optimal' : 'Lambat' }})</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">Keamanan</h3>
                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 text-[11px] font-medium">Status Saat Ini</span>
                </div>
                <ul class="mt-4 space-y-4 text-sm">
                    <li class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-slate-800">Autentikasi 2 Faktor (2FA)</p>
                            <p class="text-xs text-slate-400">Direncanakan untuk Admin & Asesor</p>
                        </div>
                        <span class="text-[11px] px-2 py-1 rounded-full bg-slate-100 text-slate-500 whitespace-nowrap">Belum tersedia</span>
                    </li>
                    <li class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-slate-800">Sesi Timeout</p>
                            <p class="text-xs text-slate-400">Mengikuti konfigurasi server</p>
                        </div>
                        <span class="text-[11px] px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 whitespace-nowrap">{{ $sistem['timeout'] }} menit</span>
                    </li>
                    <li class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-slate-800">Audit Log & Rekam Jejak</p>
                            <p class="text-xs text-slate-400">Mencatat aksi tulis administrator</p>
                        </div>
                        <span class="text-[11px] px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 whitespace-nowrap">Aktif</span>
                    </li>
                </ul>
            </div>
        </aside>
    </div>

    <script>
        // Pratinjau logo yang baru dipilih
        const logoInput = document.getElementById('logo-input');
        const logoPreview = document.getElementById('logo-preview');
        const logoKosong = document.getElementById('logo-kosong');

        logoInput.addEventListener('change', () => {
            const f = logoInput.files[0];
            if (!f) return;
            logoPreview.src = URL.createObjectURL(f);
            logoPreview.classList.remove('hidden');
            logoKosong.classList.add('hidden');
        });
    </script>
</x-layouts.app>