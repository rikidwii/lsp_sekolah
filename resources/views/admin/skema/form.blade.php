<x-layouts.app :title="$title">
    @php
        $isEdit = $mode === 'edit';
        $hasOld = session()->hasOldInput();

        $statusAktif = $hasOld ? (bool) old('status_aktif') : ($isEdit ? $skema->status === 'aktif' : true);
        $jenis = old('jenis_skema', $skema->jenis_skema ?? 'klaster');
        $tanggal = old('tanggal_pelaksanaan', $skema->tanggal_pelaksanaan?->format('Y-m-d'));
        $waktu = old('waktu_mulai', $skema->waktu_mulai ? substr($skema->waktu_mulai, 0, 5) : '');
        $batas = old('batas_daftar', $skema->batas_daftar?->format('Y-m-d'));

        $unitsAwal = $hasOld
            ? array_values(old('units', []))
            : ($isEdit ? $skema->unitKompetensi->map(fn ($u) => [
                'id' => $u->id,
                'kode_unit' => $u->kode_unit,
                'judul_unit' => $u->judul_unit,
                'standar_rujukan' => $u->standar_rujukan,
                'jumlah_elemen' => $u->jumlah_elemen,
            ])->all() : []);

        $tagsAwal = array_values($hasOld ? old('peluang_karir', []) : ($skema->peluang_karir ?? []));

        $asesorAwal = array_map('intval', $hasOld
            ? old('asesor_ids', [])
            : ($isEdit ? $skema->asesor->pluck('id')->all() : []));

        $inp = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500';
        $lbl = 'block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5';
    @endphp

    <form id="skema-form" method="POST" enctype="multipart/form-data"
          action="{{ $isEdit ? route('admin.skema.update', $skema) : route('admin.skema.store') }}"
          class="pb-24 space-y-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-sm text-slate-500">
                <a href="{{ route('admin.skema.index') }}" class="hover:text-emerald-700">← Kelola Skema</a>
                <span class="mx-1 text-slate-300">/</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium">{{ $isEdit ? 'Edit Skema' : 'Tambah Skema Baru' }}</span>
            </p>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.skema.index') }}" class="px-4 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-sm font-medium">Batal & Kembali</a>
                <button type="submit" name="aksi" value="terbitkan" class="px-4 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Skema' }}
                </button>
            </div>
        </div>

        <div class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl p-6">
            <h2 class="text-2xl font-bold text-slate-900">{{ $isEdit ? 'Edit Skema Sertifikasi' : 'Tambah Skema Sertifikasi Baru' }}</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-2xl">Lengkapi data klasifikasi, parameter jadwal dan kuota ujian, daftar unit kompetensi baku SKKNI, serta penugasan tim asesor berlisensi BNSP.</p>
        </div>

        @if ($errors->any())
            <div class="px-5 py-4 rounded-xl bg-rose-50 text-rose-700 text-sm">
                <p class="font-semibold mb-1">Data belum bisa disimpan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1. Informasi dasar --}}
        <section class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl">
            <div class="flex items-center justify-between gap-3 px-6 py-5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white text-sm font-bold flex items-center justify-center">1</span>
                    <div>
                        <h3 class="font-semibold text-slate-900">Informasi Dasar & Klasifikasi Skema</h3>
                        <p class="text-xs text-slate-400">Nama resmi sertifikasi, kode LSP/BNSP, format skema, dan deskripsi publikasi.</p>
                    </div>
                </div>
                <span class="hidden sm:inline text-xs px-3 py-1 rounded-lg border border-emerald-100 text-emerald-700">* Bidang bertanda bintang wajib diisi</span>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2">
                        <label class="{{ $lbl }}">Nama Skema Sertifikasi *</label>
                        <input type="text" name="nama_skema" value="{{ old('nama_skema', $skema->nama_skema) }}" class="{{ $inp }}" placeholder="Junior Web Developer">
                        @error('nama_skema') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Kode Skema LSP / BNSP *</label>
                        <input type="text" name="kode_skema" value="{{ old('kode_skema', $skema->kode_skema) }}" class="{{ $inp }} font-mono" placeholder="SKM-JWD-2024-001">
                        @error('kode_skema') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid lg:grid-cols-3 gap-5">
                    <div>
                        <label class="{{ $lbl }}">Kategori / Bidang Keahlian *</label>
                        <select name="kategori" class="{{ $inp }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($kategoriList as $k)
                                <option value="{{ $k }}" @selected(old('kategori', $skema->kategori) === $k)>{{ $k }}</option>
                            @endforeach
                        </select>
                        @error('kategori') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Format / Jenis Skema *</label>
                        <div class="flex gap-2">
                            @foreach (['klaster' => 'Klaster', 'okupasi' => 'Okupasi', 'kkni' => 'KKNI II'] as $val => $text)
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="jenis_skema" value="{{ $val }}" class="peer sr-only" @checked($jenis === $val)>
                                    <span class="block text-center px-3 py-3 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 peer-checked:bg-emerald-700 peer-checked:border-emerald-700 peer-checked:text-white">{{ $text }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('jenis_skema') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Status Ketersediaan *</label>
                        <label class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                            <span id="status-label" class="text-sm font-medium {{ $statusAktif ? 'text-emerald-700' : 'text-slate-500' }}">{{ $statusAktif ? 'Aktif (Dibuka)' : 'Nonaktif (Ditutup)' }}</span>
                            <input type="checkbox" id="status-toggle" name="status_aktif" value="1" class="peer sr-only" @checked($statusAktif)>
                            <span class="relative w-11 h-6 rounded-full bg-slate-300 transition peer-checked:bg-emerald-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}">Tentang Skema / Deskripsi Lengkap *</label>
                    <textarea name="deskripsi" rows="5" class="{{ $inp }}" placeholder="Jelaskan skema ini untuk calon peserta ujian...">{{ old('deskripsi', $skema->deskripsi) }}</textarea>
                    <p class="text-xs text-slate-400 mt-1">Deskripsi ini akan tampil pada halaman informasi calon peserta ujian.</p>
                    @error('deskripsi') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="{{ $lbl }}">Peluang Karir / Okupasi Lulusan</label>
                    <div class="flex flex-wrap items-center gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50">
                        <div id="tags-box" class="contents"></div>
                        <input type="text" id="tag-input" maxlength="50" placeholder="+ Tambah Profesi" class="flex-1 min-w-[140px] rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <button type="button" id="tag-add" class="px-4 py-2 rounded-lg bg-emerald-800 text-white text-sm font-medium">Tambah</button>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Maksimal 10 profesi. Tekan Enter atau klik Tambah.</p>
                </div>
            </div>
        </section>

        {{-- 2. Parameter asesmen --}}
        <section class="bg-white border border-slate-100 border-t-4 border-t-sky-500 rounded-2xl">
            <div class="flex items-center justify-between gap-3 px-6 py-5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-sky-600 text-white text-sm font-bold flex items-center justify-center">2</span>
                    <div>
                        <h3 class="font-semibold text-slate-900">Parameter Asesmen & Informasi Pendaftaran</h3>
                        <p class="text-xs text-slate-400">Jadwal pelaksanaan asesmen, kapasitas kuota, dan deadline berkas.</p>
                    </div>
                </div>
                <span class="hidden sm:inline text-xs px-3 py-1 rounded-lg border border-sky-100 text-sky-700">Kebutuhan Landing Page & Jadwal</span>
            </div>

            <div class="p-6 space-y-6">
                <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                        <label class="{{ $lbl }}">Tanggal Pelaksanaan *</label>
                        <input type="date" name="tanggal_pelaksanaan" value="{{ $tanggal }}" class="{{ $inp }} bg-white">
                        <p class="text-xs text-emerald-700 mt-3">Terjadwal otomatis untuk peserta</p>
                        @error('tanggal_pelaksanaan') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-sky-100 bg-sky-50/40 p-4">
                        <label class="{{ $lbl }}">Waktu Mulai *</label>
                        <input type="time" name="waktu_mulai" value="{{ $waktu }}" class="{{ $inp }} bg-white">
                        <p class="text-xs text-slate-400 mt-3">Waktu mengacu pada zona waktu WIB</p>
                        @error('waktu_mulai') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-violet-100 bg-violet-50/40 p-4">
                        <label class="{{ $lbl }}">Kuota Peserta *</label>
                        <div class="relative">
                            <input type="number" name="kuota_gelombang" min="1" value="{{ old('kuota_gelombang', $skema->kuota_gelombang) }}" class="{{ $inp }} pr-20 bg-white" placeholder="30">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">Peserta</span>
                        </div>
                        <p class="text-xs text-slate-400 mt-3">Maksimum asesi per gelombang.</p>
                        @error('kuota_gelombang') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-rose-100 bg-rose-50/40 p-4">
                        <label class="{{ $lbl }}">Batas Pendaftaran *</label>
                        <input type="date" id="batas-input" name="batas_daftar" value="{{ $batas }}" class="{{ $inp }} bg-white">
                        <p id="batas-info" class="text-xs text-rose-500 mt-3 min-h-4"></p>
                        @error('batas_daftar') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}">Unggah Dokumen Silabus & Panduan Skema (.PDF)</label>
                    <div class="rounded-2xl border-2 border-dashed border-sky-200 bg-sky-50/30 p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                        <span class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 text-xs font-bold flex items-center justify-center shrink-0">PDF</span>
                        <div class="flex-1 min-w-0">
                            <p id="silabus-name" class="text-sm font-medium text-slate-800 truncate">
                                @if ($isEdit && $skema->file_silabus)
                                    {{ basename($skema->file_silabus) }}
                                @else
                                    Belum ada berkas dipilih
                                @endif
                            </p>
                            <p class="text-xs text-slate-400">Format PDF, maksimal 5MB.</p>
                            @if ($isEdit && $skema->file_silabus)
                                <div class="flex items-center gap-4 mt-1 text-xs">
                                    <a href="{{ asset('storage/'.$skema->file_silabus) }}" target="_blank" class="text-emerald-700 font-medium">Lihat berkas saat ini</a>
                                    <label class="flex items-center gap-1.5 text-slate-500 cursor-pointer">
                                        <input type="checkbox" name="hapus_silabus" value="1" class="rounded border-slate-300 text-rose-600" @checked(old('hapus_silabus'))> Hapus berkas
                                    </label>
                                </div>
                            @endif
                        </div>
                        <label class="px-4 py-2 rounded-xl bg-sky-100 text-sky-800 text-sm font-medium cursor-pointer text-center">
                            {{ $isEdit && $skema->file_silabus ? 'Ganti Berkas' : 'Pilih Berkas' }}
                            <input type="file" id="silabus-input" name="silabus" accept="application/pdf,.pdf" class="sr-only">
                        </label>
                    </div>
                    @error('silabus') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- 3. Unit kompetensi --}}
        <section class="bg-white border border-slate-100 border-t-4 border-t-violet-500 rounded-2xl">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-violet-600 text-white text-sm font-bold flex items-center justify-center">3</span>
                    <div>
                        <h3 class="font-semibold text-slate-900">Daftar Unit Kompetensi SKKNI</h3>
                        <p class="text-xs text-slate-400">Unit kompetensi baku yang diujikan pada lembar asesmen mandiri (FR.APL.02).</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span id="units-total" class="text-xs px-3 py-1.5 rounded-lg border border-violet-100 text-violet-700">Total: 0 Unit Kompetensi</span>
                    <button type="button" id="unit-add" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-medium">
                        <x-icon name="plus" class="w-4 h-4" /> Tambah Unit
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[820px]">
                    <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                        <tr>
                            <th class="text-left px-4 py-3 w-12">No</th>
                            <th class="text-left px-2 py-3 w-56">Kode Unit</th>
                            <th class="text-left px-2 py-3">Judul Unit Kompetensi</th>
                            <th class="text-left px-2 py-3 w-48">Standar Rujukan</th>
                            <th class="text-left px-2 py-3 w-24">Elemen</th>
                            <th class="text-right px-4 py-3 w-16">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="units-body" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <p id="units-empty" class="hidden px-6 py-8 text-center text-sm text-slate-400">Belum ada unit kompetensi. Klik "Tambah Unit" untuk menambahkan.</p>

            <div class="flex items-center justify-between gap-3 px-6 py-3 border-t border-slate-100 bg-slate-50/60 rounded-b-2xl text-xs">
                <p class="flex items-center gap-2 text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Daftar unit mengacu pada Keputusan Menteri Ketenagakerjaan RI.
                </p>
                <button type="button" disabled title="Fitur belum tersedia" class="font-medium text-slate-300 cursor-not-allowed">Impor Data</button>
            </div>
        </section>

        {{-- 4. Asesor --}}
        <section class="bg-white border border-slate-100 border-t-4 border-t-amber-500 rounded-2xl">
            <div class="flex items-center justify-between gap-3 px-6 py-5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-500 text-white text-sm font-bold flex items-center justify-center">4</span>
                    <div>
                        <h3 class="font-semibold text-slate-900">Penugasan Asesor Kompetensi Bersertifikat</h3>
                        <p class="text-xs text-slate-400">Tentukan asesor berlisensi BNSP yang berwenang melakukan penilaian skema ini.</p>
                    </div>
                </div>
                <span class="hidden sm:inline text-xs px-3 py-1 rounded-lg border border-amber-100 text-amber-700">Minimal 1 Asesor Penguji</span>
            </div>

            <div class="p-6 space-y-4">
                @if (empty($asesorList))
                    <p class="text-sm text-slate-500 bg-amber-50 rounded-xl px-4 py-3">
                        Belum ada asesor yang disetujui. Setujui akun asesor lebih dulu di menu Verifikasi Pendaftaran.
                    </p>
                @else
                    <p class="{{ $lbl }}">Pilih Asesor Penguji Terverifikasi</p>
                    <div id="asesor-chips" class="grid md:grid-cols-2 xl:grid-cols-3 gap-3"></div>

                    <div class="flex flex-col sm:flex-row gap-3">
                        <select id="asesor-select" class="{{ $inp }} sm:max-w-sm"></select>
                        <button type="button" id="asesor-add" class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-medium">+ Tugaskan Asesor</button>
                    </div>
                @endif
                @error('asesor_ids') <p class="text-rose-500 text-xs">{{ $message }}</p> @enderror
            </div>
        </section>

        {{-- Bilah aksi --}}
        <div class="fixed bottom-0 inset-x-0 lg:left-72 z-20 bg-white border-t border-slate-100 px-4 sm:px-8 py-3 flex items-center justify-between gap-3">
            <p class="hidden sm:flex items-center gap-2 text-xs text-slate-500">
                <span class="w-2 h-2 rounded-full bg-amber-400"></span> Perubahan belum diterbitkan ke portal asesi.
            </p>
            <div class="flex items-center gap-2 ml-auto">
                <a href="{{ route('admin.skema.index') }}" class="px-4 py-2.5 text-sm font-medium text-slate-600">Batal</a>
                @unless ($isEdit)
                    <button type="submit" name="aksi" value="draft" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-medium">Simpan sebagai Draft</button>
                @endunless
                <button type="submit" name="aksi" value="terbitkan" class="px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan & Terbitkan Skema' }}
                </button>
            </div>
        </div>
    </form>

    <script>
        const asesorList = @js($asesorList);
        const unitsAwal = @js($unitsAwal);
        let tags = @js($tagsAwal);
        let selected = @js($asesorAwal);

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const form = document.getElementById('skema-form');

        // Enter di kolom isian tidak boleh langsung mengirim form
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault();
        });

        // Status
        const toggle = document.getElementById('status-toggle');
        const statusLabel = document.getElementById('status-label');
        toggle.addEventListener('change', () => {
            statusLabel.textContent = toggle.checked ? 'Aktif (Dibuka)' : 'Nonaktif (Ditutup)';
            statusLabel.className = 'text-sm font-medium ' + (toggle.checked ? 'text-emerald-700' : 'text-slate-500');
        });

        // Keterangan batas pendaftaran
        const batasInput = document.getElementById('batas-input');
        const batasInfo = document.getElementById('batas-info');
        function renderBatas() {
            if (!batasInput.value) { batasInfo.textContent = ''; return; }
            const d = new Date(batasInput.value + 'T00:00:00');
            batasInfo.textContent = 'Tertera: ' + d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        }
        batasInput.addEventListener('change', renderBatas);
        renderBatas();

        // Nama berkas silabus
        document.getElementById('silabus-input').addEventListener('change', (e) => {
            const f = e.target.files[0];
            if (f) document.getElementById('silabus-name').textContent = f.name;
        });

        // Peluang karir
        const tagsBox = document.getElementById('tags-box');
        const tagInput = document.getElementById('tag-input');

        function renderTags() {
            tagsBox.innerHTML = tags.map((t, i) => `
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 text-xs font-medium">
                    ${esc(t)}
                    <input type="hidden" name="peluang_karir[]" value="${esc(t)}">
                    <button type="button" data-remove-tag="${i}" class="text-sky-400 hover:text-sky-700" aria-label="Hapus">&times;</button>
                </span>`).join('');
        }

        function addTag() {
            const v = tagInput.value.trim();
            if (v && !tags.includes(v) && tags.length < 10) tags.push(v);
            tagInput.value = '';
            renderTags();
        }

        tagsBox.addEventListener('click', (e) => {
            const b = e.target.closest('[data-remove-tag]');
            if (b) { tags.splice(Number(b.dataset.removeTag), 1); renderTags(); }
        });
        tagInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') addTag(); });
        document.getElementById('tag-add').addEventListener('click', addTag);
        renderTags();

        // Unit kompetensi
        const unitsBody = document.getElementById('units-body');
        const unitsEmpty = document.getElementById('units-empty');
        const cell = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-400';

        function renumberUnits() {
            const rows = unitsBody.querySelectorAll('tr');
            rows.forEach((tr, i) => {
                tr.querySelector('[data-no]').textContent = i + 1;
                tr.querySelectorAll('[data-field]').forEach((inp) => { inp.name = `units[${i}][${inp.dataset.field}]`; });
            });
            document.getElementById('units-total').textContent = `Total: ${rows.length} Unit Kompetensi`;
            unitsEmpty.classList.toggle('hidden', rows.length > 0);
        }

        function addUnit(u = {}) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="px-4 py-3 text-slate-400" data-no></td>
                <td class="px-2 py-3">
                    ${u.id ? `<input type="hidden" data-field="id" value="${esc(u.id)}">` : ''}
                    <input type="text" data-field="kode_unit" value="${esc(u.kode_unit)}" placeholder="J.620100.004.02" class="${cell} font-mono">
                </td>
                <td class="px-2 py-3"><input type="text" data-field="judul_unit" value="${esc(u.judul_unit)}" placeholder="Judul unit kompetensi" class="${cell}"></td>
                <td class="px-2 py-3"><input type="text" data-field="standar_rujukan" value="${esc(u.standar_rujukan)}" placeholder="SKKNI Kemnaker" class="${cell}"></td>
                <td class="px-2 py-3"><input type="number" min="0" max="99" data-field="jumlah_elemen" value="${esc(u.jumlah_elemen ?? 0)}" class="${cell}"></td>
                <td class="px-4 py-3 text-right">
                    <button type="button" data-remove-unit class="p-2 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus unit">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2M19 6l-1 14a1 1 0 01-1 1H7a1 1 0 01-1-1L5 6M10 11v6M14 11v6"/></svg>
                    </button>
                </td>`;
            unitsBody.appendChild(tr);
            renumberUnits();
        }

        unitsBody.addEventListener('click', (e) => {
            const b = e.target.closest('[data-remove-unit]');
            if (b) { b.closest('tr').remove(); renumberUnits(); }
        });
        document.getElementById('unit-add').addEventListener('click', () => addUnit());
        unitsAwal.forEach((u) => addUnit(u));
        renumberUnits();

        // Asesor
        const chipsBox = document.getElementById('asesor-chips');
        const asesorSelect = document.getElementById('asesor-select');

        function renderAsesor() {
            if (!chipsBox) return;
            const warna = ['bg-emerald-700', 'bg-sky-600', 'bg-violet-600', 'bg-amber-500', 'bg-rose-500'];
            const chosen = selected.map((id) => asesorList.find((a) => a.id === id)).filter(Boolean);

            chipsBox.innerHTML = chosen.map((a, i) => `
                <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3">
                    <span class="w-10 h-10 rounded-xl ${warna[i % warna.length]} text-white text-xs font-semibold flex items-center justify-center shrink-0">
                        ${esc(a.name.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase())}
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800 truncate">${esc(a.name)}</p>
                        <p class="text-[11px] font-mono text-slate-500 truncate">No: ${esc(a.bnsp)}</p>
                        <p class="text-[11px] text-slate-400 truncate">Bidang: ${esc(a.bidang)}</p>
                    </div>
                    <input type="hidden" name="asesor_ids[]" value="${a.id}">
                    <button type="button" data-remove-asesor="${a.id}" class="text-slate-400 hover:text-rose-600" aria-label="Lepas asesor">&times;</button>
                </div>`).join('');

            const sisa = asesorList.filter((a) => !selected.includes(a.id));
            asesorSelect.innerHTML = '<option value="">-- Pilih Asesor Lain dari Database --</option>'
                + sisa.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');
        }

        if (chipsBox) {
            chipsBox.addEventListener('click', (e) => {
                const b = e.target.closest('[data-remove-asesor]');
                if (b) { selected = selected.filter((id) => id !== Number(b.dataset.removeAsesor)); renderAsesor(); }
            });
            document.getElementById('asesor-add').addEventListener('click', () => {
                const id = Number(asesorSelect.value);
                if (id && !selected.includes(id)) { selected.push(id); renderAsesor(); }
            });
            renderAsesor();
        }
    </script>
</x-layouts.app>