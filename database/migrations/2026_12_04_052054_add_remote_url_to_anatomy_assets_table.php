<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anatomy_assets', function (Blueprint $table) {
            $table->string('remote_url', 2048)->nullable()->after('path');
        });

        DB::table('system_settings')->updateOrInsert(
            ['key' => 'assets_cdn_base_url'],
            [
                'group' => 'content',
                'value' => '',
                'type' => 'string',
                'label' => 'Assets CDN base URL',
                'description' => 'Host .glb files elsewhere (e.g. https://cdn.example.com/anatomy). App stores metadata only; mobile downloads on demand.',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        Schema::table('anatomy_assets', function (Blueprint $table) {
            $table->dropColumn('remote_url');
        });

        DB::table('system_settings')->where('key', 'assets_cdn_base_url')->delete();
    }
};
