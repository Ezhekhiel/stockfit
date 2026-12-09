<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
