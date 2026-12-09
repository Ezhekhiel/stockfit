<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nik', 50)->nullable()->after('name');
            });
        }

        // Buat filtered unique index di SQL Server (mengizinkan multiple NULL), atau regular unique di MySQL/lainnya
        $driver = DB::getDriverName();
        if ($driver === 'sqlsrv') {
            DB::statement('IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = \'users_nik_unique\' AND object_id = OBJECT_ID(\'users\')) CREATE UNIQUE INDEX users_nik_unique ON users (nik) WHERE nik IS NOT NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('nik');
            });
        }

        // Tetapkan NIK 187225 & role MASTER (1) untuk akun master irfanabdulhakk95@gmail.com
        DB::table('users')
            ->where('email', 'irfanabdulhakk95@gmail.com')
            ->update([
                'nik' => '187225',
                'role_id' => 1,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'nik')) {
            $driver = DB::getDriverName();
            if ($driver === 'sqlsrv') {
                DB::statement('IF EXISTS (SELECT 1 FROM sys.indexes WHERE name = \'users_nik_unique\' AND object_id = OBJECT_ID(\'users\')) DROP INDEX users_nik_unique ON users');
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropUnique(['nik']);
                });
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nik');
            });
        }
    }
};
