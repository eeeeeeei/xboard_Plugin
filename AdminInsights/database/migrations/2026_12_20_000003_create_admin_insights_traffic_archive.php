<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_insight_traffic_hourly', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at');
            $table->unsignedBigInteger('node_id');
            $table->string('protocol', 32);
            $table->unsignedBigInteger('user_id');
            foreach (['u', 'd', 'billed_u', 'billed_d'] as $column) {
                $table->unsignedBigInteger($column);
            }
            $table->primary(['bucket_at', 'node_id', 'protocol', 'user_id']);
            $table->index(['node_id', 'bucket_at'], 'insight_hourly_node_bucket');
            $table->index(['user_id', 'bucket_at'], 'insight_hourly_user_bucket');
        });

        Schema::create('plugin_insight_traffic_archive', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('archived_before');
            $table->unsignedBigInteger('replay_before');
        });
        DB::table('plugin_insight_traffic_archive')->insert(['id' => 1, 'archived_before' => 0, 'replay_before' => 0]);
    }

    public function down(): void
    {
        // Hourly rows and already-pruned event IDs cannot be restored by a schema rollback.
        Schema::dropIfExists('plugin_insight_traffic_archive');
        Schema::dropIfExists('plugin_insight_traffic_hourly');
    }
};
