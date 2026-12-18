<?php

// Nilai bawaan sampai tabel settings tersedia.
return [
    // Mati: aplikasi bekerja sebagai satu toko dan semua fitur cabang disembunyikan
    'multi_branch' => (bool) env('MULTI_BRANCH', false),
    'demo_account_password' => env('DEMO_ACCOUNT_PASSWORD'),
    'demo_quick_login' => (bool) env('DEMO_QUICK_LOGIN', false),
    'company' => [
        'name' => 'CV Baja Contoh Mandiri',
        'address' => 'Jl. Contoh Industri No. 18, Cikarang Utara, Bekasi 17530',
        'phone' => '021-5550-1801',
        'email' => 'kantor@retailops.test',
        'tax_id' => '00.000.000.0-000.000',
    ],
    'documents' => ['invoice' => 'INV-{nomor}/{tahun}', 'purchase' => 'PO-{nomor}/{tahun}', 'delivery' => 'SJ-{nomor}/{tahun}', 'digits' => 3],
    'commission_rate' => 1.00,
    'target_margin' => 15,
    'default_term' => 30,
];
