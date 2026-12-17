<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

Artisan::command('demo:reset', function () {
    if (app()->isProduction()) {
        $this->error('Perintah ini menghapus semua data dan tidak tersedia di produksi.');

        return 1;
    }
    $this->call('migrate', ['--force' => true]);
    app(DatabaseSeeder::class)->run();
    $this->info('Data contoh 12 bulan terakhir siap dipakai.');
})->purpose('Ganti seluruh isi database dengan data contoh terbaru');
