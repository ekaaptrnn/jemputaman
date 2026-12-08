<?php

use App\Services\GeneratorPenjemputanHarian;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('jemputan:generate {--tanggal=} {--semua-hari}', function () {
    $tanggal = $this->option('tanggal')
        ? Carbon::parse((string) $this->option('tanggal'))
        : Carbon::today();

    $jumlah = GeneratorPenjemputanHarian::generateUntukTanggal(
        $tanggal,
        null,
        (bool) $this->option('semua-hari')
    );

    $this->info("{$jumlah} penjemputan dibuat untuk tanggal {$tanggal->toDateString()}.");
})->purpose('Buat transaksi penjemputan harian dari jadwal rutin aktif');

Schedule::command('jemputan:generate')->dailyAt('06:00');
