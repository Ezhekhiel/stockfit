<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('whatsapp_groups', 'is_default')) {
            Schema::table('whatsapp_groups', function (Blueprint $table) {
                $table->boolean('is_default')->default(false)->after('name');
            });
        }

        if (! Schema::hasColumn('whatsapp_logs', 'event_key')) {
            Schema::table('whatsapp_logs', function (Blueprint $table) {
                $table->string('event_key')->nullable()->after('id');
                $table->string('group_name')->nullable()->after('target_group');
                $table->string('mode')->default('running')->after('status');
            });
        }

        if (! Schema::hasTable('whatsapp_routes')) {
            Schema::create('whatsapp_routes', function (Blueprint $table) {
                $table->id();
                $table->string('event_key')->unique();
                $table->string('label');
                $table->string('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('whatsapp_route_group')) {
            Schema::create('whatsapp_route_group', function (Blueprint $table) {
                $table->id();
                $table->foreignId('whatsapp_route_id')->constrained('whatsapp_routes')->cascadeOnDelete();
                $table->foreignId('whatsapp_group_id')->constrained('whatsapp_groups')->cascadeOnDelete();
                $table->unique(['whatsapp_route_id', 'whatsapp_group_id']);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('whatsapp_settings')) {
            Schema::create('whatsapp_settings', function (Blueprint $table) {
                $table->id();
                $table->string('mode')->default('running'); // running | testing
                $table->foreignId('test_group_id')->nullable()->constrained('whatsapp_groups')->nullOnDelete();
                $table->timestamps();
            });
        }

        $now = now();
        $defaultGroup = DB::table('whatsapp_groups')->where('is_default', true)->first()
            ?? DB::table('whatsapp_groups')->first();

        if ($defaultGroup && ! $defaultGroup->is_default) {
            DB::table('whatsapp_groups')
                ->where('id', $defaultGroup->id)
                ->update(['is_default' => true, 'updated_at' => $now]);
        }

        if (DB::table('whatsapp_settings')->count() === 0) {
            DB::table('whatsapp_settings')->insert([
                'mode' => 'running',
                'test_group_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $events = [
            [
                'event_key' => 'potlife_stockfit',
                'label' => 'Potlife Warning — Stockfit (LINE)',
                'description' => 'Terkirim otomatis 20 menit sebelum expired untuk mixing glue area Stockfit (LINE).',
            ],
            [
                'event_key' => 'potlife_b1',
                'label' => 'Potlife Warning — Building 1 (B1)',
                'description' => 'Terkirim otomatis 20 menit sebelum expired untuk mixing glue area Building 1 (B1).',
            ],
            [
                'event_key' => 'potlife_b2',
                'label' => 'Potlife Warning — Building 2 (B2)',
                'description' => 'Terkirim otomatis 20 menit sebelum expired untuk mixing glue area Building 2 (B2).',
            ],
            [
                'event_key' => 'potlife_general',
                'label' => 'Potlife Warning — Area Lainnya',
                'description' => 'Fallback otomatis untuk mixing glue selain LINE / B1 / B2.',
            ],
        ];

        foreach ($events as $event) {
            $exists = DB::table('whatsapp_routes')->where('event_key', $event['event_key'])->exists();
            if ($exists) {
                continue;
            }

            $routeId = DB::table('whatsapp_routes')->insertGetId([
                'event_key' => $event['event_key'],
                'label' => $event['label'],
                'description' => $event['description'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($defaultGroup) {
                DB::table('whatsapp_route_group')->insert([
                    'whatsapp_route_id' => $routeId,
                    'whatsapp_group_id' => $defaultGroup->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_settings');
        Schema::dropIfExists('whatsapp_route_group');
        Schema::dropIfExists('whatsapp_routes');

        if (Schema::hasColumn('whatsapp_logs', 'event_key')) {
            Schema::table('whatsapp_logs', function (Blueprint $table) {
                $table->dropColumn(['event_key', 'group_name', 'mode']);
            });
        }

        if (Schema::hasColumn('whatsapp_groups', 'is_default')) {
            Schema::table('whatsapp_groups', function (Blueprint $table) {
                $table->dropColumn('is_default');
            });
        }
    }
};
