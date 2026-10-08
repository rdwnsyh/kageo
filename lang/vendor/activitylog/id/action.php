<?php

return [
    'modal' => [
        'heading'     => 'Log Aktivitas Pengguna',
        'description' => 'Lacak semua aktivitas pengguna',
        'tooltip'     => 'Aktivitas Pengguna',
    ],
    'event' => [
        'created'  => 'dibuat',
        'deleted'  => 'dihapus',
        'updated'  => 'diperbarui',
        'restored' => 'dipulihkan',
        'login'    => 'login',
        'logout'   => 'logout',
        'register' => 'registrasi',
        'verified' => 'terverifikasi',
    ],
    'view'                => 'Lihat',
    'edit'                => 'Ubah',
    'restore'             => 'Pulihkan',
    'restore_soft_delete' => [
        'label'             => 'Pulihkan Model',
        'modal_heading'     => 'Pulihkan Model Terhapus',
        'modal_description' => 'Ini akan memulihkan model yang dihapus (soft delete).',
    ],
];
