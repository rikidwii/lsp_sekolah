<x-layouts.app :title="$title">
    @php
        $isEdit = $mode === 'edit';
        $draf = ! $isEdit || $sertifikat->status === 'draf';   // boleh disimpan sebagai draf
        $terbitVal = old('tanggal_terbit', $isEdit ? $sertifikat->tanggal_terbit?->format('Y-m-d') : today()->toDateString());
        $kadaVal = old('tanggal_kadaluarsa', $sertifikat->tanggal_kadaluarsa?->format('Y-m-d'));
        $nomorVal = old('nomor_sertifikat', $sertifikat->nomor_sertifikat);
        $statusVal = old('status', $sertifikat->status === 'dicabut' ? 'dicabut' : 'aktif');

        $js = [
            'kandidat' => $kandidat,
            'pilih' => old('penilaian_id', $pilih),
            'berkas' => $berkas,
            'maksMb' => 15,
        ];

        $inp = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500';
        $lbl = 'block text-[11px] font-semibold text-slate-500 uppercase tracking-wide mb-1.5';
        $card = 'bg-white border border-slate-100 rounded-2xl p-6';
    @endphp

    <form id="sertifikat-form" method="POST" enctype="multipart/form-data"
          action="{{ $isEdit ? route('admin.sertifikat.update', $sertifikat) : route('admin.sertifikat.store') }}"
          class="pb-28">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
            <div>
                <p class="text-xs text-slate-400">
                    Portal Admin <span class="mx-1">›</span>
                    <a href="{{ route('admin.sertifikat.index') }}" class="hover:text-emerald-700">Kelola Sertifikat</a> <span class="mx-1">›</span>
                    <span class="text-emerald-700 font-medium">{{ $isEdit ? 'Edit Sertifikat' : 'Tambah Sertifikat' }}</span>
                </p>
                <h2 class="text-3xl font-bold text-slate-900 mt-2">{{ $isEdit ? 'Edit Sertifikat' : 'Tambahkan Sertifikat Baru' }}</h2>
                <span class="inline-flex items-center gap-2 mt-3 px-3 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold uppercase tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Unggah Manual / Pre-Issued
                </span>
                <p class="text-sm text-slate-500 mt-3 max-w-2xl">Unggah file sertifikat kompetensi resmi (PDF atau pindaian resolusi tinggi) yang telah diterbitkan oleh BNSP pusat untuk disimpan secara digital dan didistribusikan ke portal asesi.</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" id="buka-panduan" class="px-4 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-sm font-medium hover:bg-emerald-100">Panduan Format File</button>
                <a href="{{ route('admin.sertifikat.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-medium"><x-icon name="arrow-left" class="w-4 h-4" /> Kembali ke Kelola</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 px-5 py-4 rounded-xl bg-rose-50 text-rose-700 text-sm">
                <p class="font-semibold mb-1">Sertifikat belum bisa disimpan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="grid xl:grid-cols-5 gap-6 items-start">
            {{-- ============ Kolom kiri ============ --}}
            <div class="xl:col-span-3 space-y-6 min-w-0">
                {{-- 1. Asesi & skema --}}
                <section class="{{ $card }} border-l-4 border-l-emerald-500">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0"><x-icon name="user-check" /></span>
                            <div>
                                <h3 class="font-semibold text-slate-900 text-lg">Pilih Asesi & Skema Sertifikasi</h3>
                                <p class="text-xs text-slate-400">Data kelulusan diambil dari hasil penilaian asesor.</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium whitespace-nowrap"><x-icon name="check" class="w-3.5 h-3.5" /> Lulus Asesmen</span>
                    </div>

                    <div class="mt-6 space-y-4">
                        @if ($isEdit)
                            <p class="text-xs text-slate-500">Asesi pada sertifikat tidak dapat diganti. Untuk asesi lain, tambahkan sertifikat baru.</p>
                        @else
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="cari-asesi" class="text-[11px] font-semibold text-emerald-800 uppercase tracking-wide">Cari Nama Asesi / NISN Siswa</label>
                                    <button type="button" id="ganti-asesi" class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wide hover:underline">Ganti Asesi</button>
                                </div>
                                <input type="text" id="cari-asesi" placeholder="Ketik nama atau NISN untuk mempersempit daftar..." class="{{ $inp }}">
                                <select name="penilaian_id" id="penilaian_id" class="{{ $inp }} mt-2"></select>
                                <p id="kandidat-info" class="text-xs text-slate-400 mt-1.5"></p>
                            </div>
                        @endif

                        <div id="skema-kartu" class="hidden rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm text-slate-600 flex items-center gap-2"><x-icon name="certificate" class="w-4 h-4 text-emerald-700" /> Skema Sertifikasi:</p>
                                <div class="flex gap-2">
                                    <span id="k-kode" class="px-2.5 py-1 rounded-md bg-emerald-800 text-white font-mono text-[11px]"></span>
                                    <span id="k-jenis" class="px-2.5 py-1 rounded-md bg-amber-400 text-amber-950 text-[11px] font-semibold"></span>
                                </div>
                            </div>
                            <p id="k-skema" class="font-semibold text-slate-900 mt-2"></p>
                            <p id="k-asesi" class="text-xs text-slate-500 mt-0.5"></p>

                            <div class="grid sm:grid-cols-3 gap-3 mt-4">
                                <div class="rounded-xl border border-slate-100 bg-white p-3">
                                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Skor Teori / Praktik</p>
                                    <p id="k-skor" class="text-sm font-bold text-slate-800 mt-1"></p>
                                </div>
                                <div class="rounded-xl border border-slate-100 bg-white p-3">
                                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Tanggal Pelaksanaan</p>
                                    <p id="k-pelaksanaan" class="text-sm font-bold text-slate-800 mt-1"></p>
                                </div>
                                <div class="rounded-xl border border-slate-100 bg-white p-3">
                                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Tanggal Kelulusan</p>
                                    <p id="k-kelulusan" class="text-sm font-bold text-slate-800 mt-1"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Unggah --}}
                <section class="{{ $card }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0"><x-icon name="upload" /></span>
                            <div>
                                <h3 class="font-semibold text-slate-900 text-lg">Area Unggah File Sertifikat</h3>
                                <p class="text-xs text-slate-400">File resmi bertanda tangan digital atau hasil pindaian resmi.</p>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-medium whitespace-nowrap">Maks. 15 MB</span>
                    </div>

                    <label id="dropzone" for="berkas" class="mt-5 flex flex-col items-center justify-center text-center rounded-2xl border-2 border-dashed border-emerald-300 bg-emerald-50/30 px-6 py-10 cursor-pointer hover:bg-emerald-50 transition">
                        <span class="w-14 h-14 rounded-2xl bg-emerald-600 text-white flex items-center justify-center"><x-icon name="upload" class="w-7 h-7" /></span>
                        <span class="mt-4 text-sm font-medium text-slate-800">Tarik & letakkan file berkas sertifikat di sini, atau <span class="text-emerald-700 underline">Jelajahi File</span></span>
                        <span class="text-xs text-slate-500 mt-1">Mendukung format PDF, JPG, atau PNG (maksimal 15 MB)</span>
                        <input type="file" id="berkas" name="berkas" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="sr-only">
                    </label>
                    <p id="berkas-pesan" class="text-rose-500 text-xs mt-2"></p>

                    <div id="file-kartu" class="hidden mt-4 rounded-2xl border border-slate-100 bg-gradient-to-br from-white to-emerald-50/40 p-4">
                        <div class="flex items-start gap-3">
                            <span id="fk-ext" class="w-11 h-11 rounded-xl bg-rose-500 text-white text-[11px] font-bold flex items-center justify-center shrink-0">PDF</span>
                            <div class="flex-1 min-w-0">
                                <p id="fk-nama" class="text-sm font-semibold text-slate-800 truncate"></p>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500">
                                    <span id="fk-ukuran"></span>
                                    <span id="fk-sha" class="font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600"></span>
                                </div>
                                <p id="fk-status" class="text-xs text-emerald-700 mt-2"></p>
                            </div>
                            <button type="button" id="fk-hapus" class="hidden p-2 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Batalkan berkas terpilih" aria-label="Batalkan berkas terpilih"><x-icon name="trash" /></button>
                        </div>
                    </div>
                </section>

                {{-- 3. Konfigurasi --}}
                <section class="{{ $card }}">
                    <div class="flex items-start gap-3">
                        <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><x-icon name="clipboard" /></span>
                        <div>
                            <h3 class="font-semibold text-slate-900 text-lg">Konfigurasi Masa Berlaku & Distribusi</h3>
                            <p class="text-xs text-slate-400">Parameter blangko fisik dan integrasi portal asesi.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid sm:grid-cols-3 gap-4">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                            <label for="tanggal_terbit" class="{{ $lbl }}">Tanggal Terbit BNSP</label>
                            <input type="date" id="tanggal_terbit" name="tanggal_terbit" max="{{ today()->toDateString() }}" value="{{ $terbitVal }}" class="{{ $inp }}">
                            @error('tanggal_terbit') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                            <label for="tanggal_kadaluarsa" class="{{ $lbl }}">Berlaku Hingga (3 Thn)</label>
                            <input type="date" id="tanggal_kadaluarsa" name="tanggal_kadaluarsa" value="{{ $kadaVal }}" class="{{ $inp }}">
                            @error('tanggal_kadaluarsa') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="rounded-2xl border border-amber-100 bg-amber-50/50 p-4">
                            <label for="nomor_sertifikat" class="{{ $lbl }}">No. Seri Sertifikat</label>
                            <input type="text" id="nomor_sertifikat" name="nomor_sertifikat" maxlength="100" value="{{ $nomorVal }}" placeholder="BK-BNSP-JATIM-0001" class="{{ $inp }} font-mono">
                            @error('nomor_sertifikat') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($isEdit && ! $draf)
                        <div class="mt-4 rounded-2xl border border-slate-100 p-4">
                            <label for="status" class="{{ $lbl }}">Status Sertifikat</label>
                            <select id="status" name="status" class="{{ $inp }} sm:max-w-xs">
                                <option value="aktif" @selected($statusVal === 'aktif')>Aktif (terbit)</option>
                                <option value="dicabut" @selected($statusVal === 'dicabut')>Dicabut</option>
                            </select>
                            <p class="text-xs text-slate-400 mt-1.5">Sertifikat yang dicabut dipindah ke Arsip dan asesi diberi tahu. Status "Kedaluwarsa" ditentukan otomatis dari tanggal berlaku hingga.</p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- ============ Kolom kanan ============ --}}
            <div class="xl:col-span-2 min-w-0">
                <section class="{{ $card }} xl:sticky xl:top-24">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-slate-900 text-lg">Pratinjau Berkas</h3>
                            <p class="text-xs text-slate-400">Tampilan dokumen yang akan diakses asesi.</p>
                        </div>
                        <span class="px-2 py-1 rounded-md bg-emerald-800 text-white text-[10px] font-bold tracking-wide">BERKAS</span>
                    </div>

                    <div id="preview-box" class="mt-4"></div>
                    <a id="preview-link" href="#" target="_blank" rel="noopener" class="hidden mt-3 text-xs font-medium text-emerald-700 hover:underline">Buka di tab baru →</a>

                    <div class="grid grid-cols-3 gap-3 mt-5">
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-3">
                            <p class="text-[10px] font-semibold text-emerald-700 uppercase">No. Seri</p>
                            <p id="m-nomor" class="text-xs font-mono font-bold text-slate-800 mt-1 break-all">-</p>
                        </div>
                        <div class="rounded-xl border border-sky-100 bg-sky-50/50 p-3">
                            <p class="text-[10px] font-semibold text-sky-700 uppercase">Tanggal Terbit</p>
                            <p id="m-terbit" class="text-xs font-bold text-slate-800 mt-1">-</p>
                        </div>
                        <div class="rounded-xl border border-amber-100 bg-amber-50/50 p-3">
                            <p class="text-[10px] font-semibold text-amber-700 uppercase">Berlaku Hingga</p>
                            <p id="m-berlaku" class="text-xs font-bold text-slate-800 mt-1">-</p>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Bilah aksi --}}
        <div class="fixed bottom-0 inset-x-0 lg:left-72 z-20 bg-white border-t border-slate-100 px-4 sm:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span id="status-ikon" class="w-9 h-9 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0"><x-icon name="alert" class="w-5 h-5" /></span>
                <div class="min-w-0">
                    <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-800">
                        <span id="status-judul"></span>
                        <span id="status-badge" class="text-[10px] px-2 py-0.5 rounded-full font-semibold"></span>
                    </p>
                    <p id="status-sub" class="text-xs text-slate-500 truncate"></p>
                </div>
            </div>

            <div class="flex items-center gap-2 ml-auto">
                <a href="{{ route('admin.sertifikat.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-medium">Batal</a>
                @if ($isEdit && $sertifikat->status === 'draf')
                    <button type="submit" form="form-hapus" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-600 text-sm font-medium hover:bg-rose-50">Hapus Draf</button>
                @endif
                @if ($draf)
                    <button type="submit" name="aksi" value="draf" class="px-4 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-medium hover:bg-emerald-100">Simpan sebagai Draf</button>
                @endif
                <button type="submit" name="aksi" value="terbitkan" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">
                    <x-icon name="upload" class="w-4 h-4" /> {{ $draf ? 'Simpan & Publikasikan Sertifikat' : 'Simpan Perubahan' }}
                </button>
            </div>
        </div>
    </form>

    @if ($isEdit && $sertifikat->status === 'draf')
        <form id="form-hapus" method="POST" action="{{ route('admin.sertifikat.destroy', $sertifikat) }}"
              onsubmit="return confirm('Hapus draf sertifikat ini? Berkas yang sudah terunggah ikut dihapus.')">
            @csrf
            @method('DELETE')
        </form>
    @endif

    {{-- Panduan format --}}
    <dialog id="dlg-panduan" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-3xl bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-br from-emerald-50 to-white">
            <h3 class="text-xl font-bold text-slate-900">Panduan Format File</h3>
            <p class="text-xs text-slate-500 mt-1">Agar sertifikat tampil jelas bagi asesi dan mudah divalidasi.</p>
        </div>
        <ul class="px-6 py-5 space-y-3 text-sm text-slate-600">
            <li class="flex gap-3"><span class="mt-0.5 text-emerald-600">✓</span> Format berkas <b>PDF</b>, <b>JPG</b>, atau <b>PNG</b>, ukuran maksimal <b>15 MB</b>.</li>
            <li class="flex gap-3"><span class="mt-0.5 text-emerald-600">✓</span> Untuk hasil pindaian, gunakan resolusi minimal <b>300 DPI</b> agar tulisan dan kode QR terbaca jelas.</li>
            <li class="flex gap-3"><span class="mt-0.5 text-emerald-600">✓</span> Pastikan nama asesi dan nomor sertifikat pada berkas sama dengan data yang diisi.</li>
            <li class="flex gap-3"><span class="mt-0.5 text-emerald-600">✓</span> Sistem menghitung <b>checksum SHA-256</b> berkas saat disimpan, sebagai bukti berkas tidak berubah.</li>
            <li class="flex gap-3"><span class="mt-0.5 text-emerald-600">✓</span> Draf dapat disimpan tanpa melengkapi semua kolom. Menerbitkan mewajibkan nomor seri, tanggal, masa berlaku, dan berkas.</li>
        </ul>
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60 text-right">
            <button type="button" data-tutup class="px-5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Mengerti</button>
        </div>
    </dialog>

    <script>
        (() => {
            const D = @js($js);
            const $ = (id) => document.getElementById(id);
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const form = $('sertifikat-form');
            const sel = $('penilaian_id'), cari = $('cari-asesi');
            const terbit = $('tanggal_terbit'), kada = $('tanggal_kadaluarsa'), nomor = $('nomor_sertifikat');
            const input = $('berkas'), drop = $('dropzone');
            const OK = ['application/pdf', 'image/jpeg', 'image/png'];

            let terpilih = D.pilih ? Number(D.pilih) : null;
            if (!D.kandidat.some((k) => k.id === terpilih)) terpilih = null;
            let urlBlob = null;

            // Enter di kolom isian tidak boleh langsung mengirim form
            form.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });

            // ---------- Asesi ----------
            function opsi() {
                if (!sel) return;
                const q = (cari.value || '').trim().toLowerCase();
                const cocok = D.kandidat.filter((k) => k.id === terpilih || !q || (k.nama + ' ' + (k.nis || '') + ' ' + k.skema).toLowerCase().includes(q));

                sel.innerHTML = '<option value="">Pilih asesi yang dinyatakan kompeten</option>' + cocok.map((k) =>
                    `<option value="${k.id}" ${k.id === terpilih ? 'selected' : ''}>${esc(k.nama)} (NISN: ${esc(k.nis || '-')} · ${esc(k.kelas || '-')} · ${esc(k.sekolah || '-')})</option>`).join('');

                $('kandidat-info').textContent = D.kandidat.length
                    ? D.kandidat.length + ' asesi kompeten belum memiliki sertifikat.'
                    : 'Tidak ada asesi yang menunggu penerbitan sertifikat.';
            }

            function kartu() {
                const k = D.kandidat.find((x) => x.id === terpilih);
                $('skema-kartu').classList.toggle('hidden', !k);
                if (!k) return;
                $('k-kode').textContent = k.kode;
                $('k-jenis').textContent = k.jenis;
                $('k-skema').textContent = k.skema;
                $('k-asesi').textContent = k.nama + ' · NISN ' + (k.nis || '-') + ' · ' + (k.sekolah || '-');
                $('k-skor').textContent = k.teori + ' / ' + k.praktik;
                $('k-pelaksanaan').textContent = k.pelaksanaan;
                $('k-kelulusan').textContent = k.kelulusan;
            }

            if (sel) {
                sel.addEventListener('change', () => { terpilih = sel.value ? Number(sel.value) : null; kartu(); status(); });
                cari.addEventListener('input', opsi);
                $('ganti-asesi').addEventListener('click', () => { terpilih = null; cari.value = ''; opsi(); kartu(); status(); cari.focus(); });
            }

            // ---------- Tanggal & nomor ----------
            const plus3 = (v) => {
                if (!v) return '';
                const [y, m, d] = v.split('-').map(Number);
                const t = new Date(y + 3, m - 1, d);
                return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0');
            };
            const tgl = (v) => (v ? v.split('-').reverse().join('/') : '-');
            let auto = plus3(terbit.value);

            function meta() {
                $('m-nomor').textContent = nomor.value.trim() || '-';
                $('m-terbit').textContent = tgl(terbit.value);
                $('m-berlaku').textContent = tgl(kada.value);
            }

            terbit.addEventListener('change', () => {
                const baru = plus3(terbit.value);
                if (!kada.value || kada.value === auto) kada.value = baru;   // masa berlaku otomatis 3 tahun, kecuali sudah diubah manual
                auto = baru;
                meta(); status();
            });
            [kada, nomor].forEach((el) => el.addEventListener('input', () => { meta(); status(); }));

            // ---------- Berkas ----------
            const ekstensi = (nama) => (nama.split('.').pop() || '').toLowerCase();
            const ukuranTeks = (kb) => (kb >= 1024 ? (kb / 1024).toFixed(1).replace('.', ',') + ' MB' : (kb || 0) + ' KB');

            function preview(url, tipe) {
                const box = $('preview-box'), link = $('preview-link');
                if (!url) {
                    box.innerHTML = '<div class="flex items-center justify-center h-64 rounded-xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400 text-center px-6">Belum ada berkas dipilih. Pratinjau muncul setelah berkas diunggah.</div>';
                    link.classList.add('hidden');
                    return;
                }
                box.innerHTML = tipe === 'pdf'
                    ? `<iframe src="${url}" title="Pratinjau berkas" class="w-full h-[30rem] rounded-xl border border-slate-200 bg-white"></iframe>`
                    : `<img src="${url}" alt="Pratinjau berkas" class="max-h-[30rem] w-auto mx-auto rounded-xl border border-slate-200 bg-white">`;
                link.href = url;
                link.classList.remove('hidden');
            }

            function kartuFile(o) {
                $('file-kartu').classList.remove('hidden');
                $('fk-ext').textContent = (o.ext || 'file').toUpperCase();
                $('fk-ext').className = 'w-11 h-11 rounded-xl text-white text-[11px] font-bold flex items-center justify-center shrink-0 ' + (o.ext === 'pdf' ? 'bg-rose-500' : 'bg-sky-500');
                $('fk-nama').textContent = o.nama;
                $('fk-ukuran').textContent = ukuranTeks(o.ukuran);
                $('fk-sha').textContent = o.sha ? 'SHA-256: ' + o.sha.slice(0, 6) + '…' + o.sha.slice(-4) : 'SHA-256 dihitung saat disimpan';
                $('fk-sha').title = o.sha || '';
                $('fk-status').textContent = o.status;
                $('fk-hapus').classList.toggle('hidden', !o.baru);
            }

            async function sha(file) {
                if (!(window.crypto && crypto.subtle)) return null;
                const h = await crypto.subtle.digest('SHA-256', await file.arrayBuffer());
                return [...new Uint8Array(h)].map((b) => b.toString(16).padStart(2, '0')).join('');
            }

            function validasi(file) {
                const pesan = $('berkas-pesan');
                pesan.textContent = '';
                if (!(OK.includes(file.type) || ['pdf', 'jpg', 'jpeg', 'png'].includes(ekstensi(file.name)))) {
                    pesan.textContent = 'Format berkas harus PDF, JPG, atau PNG.';
                    return false;
                }
                if (file.size > D.maksMb * 1024 * 1024) {
                    pesan.textContent = 'Ukuran berkas maksimal ' + D.maksMb + ' MB.';
                    return false;
                }
                return true;
            }

            function resetFile() {
                if (urlBlob) { URL.revokeObjectURL(urlBlob); urlBlob = null; }
                input.value = '';
                $('berkas-pesan').textContent = '';

                if (D.berkas) {
                    preview(D.berkas.url, D.berkas.ext === 'pdf' ? 'pdf' : 'img');
                    kartuFile({ nama: D.berkas.nama, ukuran: D.berkas.ukuran, ext: D.berkas.ext, sha: D.berkas.checksum, status: 'Berkas saat ini (tersimpan di server).', baru: false });
                } else {
                    preview(null);
                    $('file-kartu').classList.add('hidden');
                }
                status();
            }

            input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) { resetFile(); return; }
                if (!validasi(file)) { input.value = ''; return; }

                if (urlBlob) URL.revokeObjectURL(urlBlob);
                urlBlob = URL.createObjectURL(file);
                const ext = ekstensi(file.name);

                preview(urlBlob, ext === 'pdf' ? 'pdf' : 'img');
                kartuFile({ nama: file.name, ukuran: Math.ceil(file.size / 1024), ext, status: 'Berkas siap diunggah saat disimpan.', baru: true });
                sha(file).then((h) => { if (h && input.files[0] === file) { $('fk-sha').textContent = 'SHA-256: ' + h.slice(0, 6) + '…' + h.slice(-4); $('fk-sha').title = h; } });
                status();
            });

            $('fk-hapus').addEventListener('click', resetFile);

            ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('bg-emerald-100'); }));
            ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('bg-emerald-100'); }));
            drop.addEventListener('drop', (e) => {
                const f = e.dataTransfer.files[0];
                if (!f) return;
                const dt = new DataTransfer();
                dt.items.add(f);
                input.files = dt.files;
                input.dispatchEvent(new Event('change'));
            });

            // ---------- Kesiapan ----------
            function status() {
                const k = D.kandidat.find((x) => x.id === terpilih);
                const kurang = [];
                if (!k) kurang.push('asesi');
                if (!nomor.value.trim()) kurang.push('nomor seri');
                if (!terbit.value) kurang.push('tanggal terbit');
                if (!kada.value) kurang.push('masa berlaku');
                if (!(input.files && input.files.length) && !D.berkas) kurang.push('berkas');

                const siap = kurang.length === 0;
                $('status-judul').textContent = siap ? 'Berkas dan metadata siap dipublikasikan.' : 'Lengkapi untuk menerbitkan: ' + kurang.join(', ') + '.';
                $('status-badge').textContent = siap ? 'Siap Live' : 'Belum lengkap';
                $('status-badge').className = 'text-[10px] px-2 py-0.5 rounded-full font-semibold ' + (siap ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700');
                $('status-ikon').className = 'w-9 h-9 rounded-full flex items-center justify-center shrink-0 ' + (siap ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600');
                $('status-sub').textContent = siap && k
                    ? 'Sertifikat akan langsung tampil di menu "Sertifikat Saya" asesi ' + k.nama + '.'
                    : 'Draf dapat disimpan kapan saja tanpa melengkapi semua kolom.';
            }

            // ---------- Panduan ----------
            const dlg = $('dlg-panduan');
            $('buka-panduan').addEventListener('click', () => dlg.showModal());
            dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
            dlg.querySelectorAll('[data-tutup]').forEach((b) => b.addEventListener('click', () => dlg.close()));

            // ---------- Awal ----------
            opsi();
            kartu();
            if (!kada.value && terbit.value) kada.value = auto;
            meta();
            resetFile();
        })();
    </script>
</x-layouts.app>