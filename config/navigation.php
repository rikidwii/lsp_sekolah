<?php

return [
    'admin' => [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'grid'],
        ['label' => 'Skema Sertifikasi', 'route' => 'admin.skema.index', 'active' => 'admin.skema.*', 'icon' => 'book', 'dynamic_badge' => 'total_skema_admin'],
        ['label' => 'Kelola Pengguna', 'route' => 'admin.pengguna.index', 'active' => 'admin.pengguna.*', 'icon' => 'users'],
        ['label' => 'Verifikasi Pendaftaran', 'route' => 'admin.verifikasi.index', 'active' => 'admin.verifikasi.*', 'icon' => 'user-check', 'dynamic_badge' => 'pending_asesor'],
        ['label' => 'Jadwal Asesmen', 'route' => 'admin.jadwal.index', 'active' => 'admin.jadwal.*', 'icon' => 'calendar'],
        ['label' => 'Sertifikat & Blangko', 'route' => 'admin.sertifikat.index', 'active' => 'admin.sertifikat.*', 'icon' => 'certificate'],
        ['label' => 'Laporan & Rekapitulasi', 'route' => 'admin.laporan.index', 'active' => 'admin.laporan.*', 'icon' => 'chart'],
    ],

    'asesor' => [
        ['label' => 'Dashboard', 'route' => 'asesor.dashboard.index', 'icon' => 'grid'],
        ['label' => 'Daftar Asesi', 'route' => 'asesor.asesi.index', 'icon' => 'users', 'dynamic_badge' => 'total_asesi'],
        ['label' => 'Jadwal Asesmen', 'route' => 'asesor.jadwal.index', 'params' => ['title' => 'Jadwal Asesmen'], 'icon' => 'calendar', 'dot' => true],
        ['label' => 'Riwayat Penilaian', 'route' => 'asesor.riwayat.index', 'params' => ['title' => 'Riwayat Penilaian'], 'icon' => 'clipboard'],
    ],

    'asesi' => [
        ['label' => 'Dashboard', 'route' => 'asesi.dashboard', 'icon' => 'grid'],
        ['label' => 'Daftar Skema', 'route' => 'asesi.skema.index', 'icon' => 'clipboard', 'dynamic_badge' => 'total_skema'],
        ['label' => 'Jadwal Asesmen', 'route' => 'asesi.jadwal.index', 'params' => ['title' => 'Jadwal Asesmen'], 'icon' => 'calendar', 'dot' => true],
        ['label' => 'Hasil & Kelulusan', 'route' => 'asesi.hasil.index', 'params' => ['title' => 'Hasil & Kelulusan'], 'icon' => 'chart'],
        ['label' => 'Sertifikat Saya', 'route' => 'asesi.sertifikat.index', 'params' => ['title' => 'Sertifikat Saya'], 'icon' => 'certificate'],
    ],
];