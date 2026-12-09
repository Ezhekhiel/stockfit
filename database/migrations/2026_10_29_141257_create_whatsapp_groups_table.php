<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_groups')) {
            Schema::create('whatsapp_groups', function (Blueprint $table) {
                $table->id();
                $table->string('code_group')->unique(); // Contoh: 120363412826142040@g.us
                $table->string('name');                 // Nama Grup WhatsApp
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_groups');
    }
};
