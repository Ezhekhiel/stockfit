<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Otomatis tutup status Not Yet dari hari sebelumnya menjadi Done setiap pergantian hari
Schedule::call(function () {
    $updated = \Illuminate\Support\Facades\DB::table('chemical___moves')
        ->where('status', 'Not Yet')
        ->where('created_at', '<', now()->startOfDay())
        ->update([
            'status' => 'Done',
            'updated_at' => now(),
        ]);

    if ($updated > 0) {
        \Illuminate\Support\Facades\Cache::forget('chemical___moves');
        \Illuminate\Support\Facades\Cache::forget('chemical___database');
    }
})->dailyAt('00:05');

// Bersihkan file .tmp sisa export laravel-excel yang lebih dari 24 jam
Schedule::call(function () {
    $cacheDir = storage_path('framework/cache/laravel-excel');
    if (! is_dir($cacheDir)) {
        return;
    }
    $cutoff = now()->subDay()->getTimestamp();
    foreach (glob($cacheDir . DIRECTORY_SEPARATOR . '*.tmp') ?: [] as $file) {
        if (is_file($file) && filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
})->daily();
