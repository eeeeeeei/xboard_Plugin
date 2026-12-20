<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_insight_online_bitmaps', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at')->primary();
            $table->longText('payload');
            $table->boolean('legacy_pending');
            $table->index(['legacy_pending', 'bucket_at'], 'insight_online_bitmap_prune');
        });

        DB::table('plugin_insight_state')->insert(['key' => 'online_bitmap_backfill', 'value' => '-1']);
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_insight_online_bitmaps');
        DB::table('plugin_insight_state')->where('key', 'online_bitmap_backfill')->delete();
    }
};
