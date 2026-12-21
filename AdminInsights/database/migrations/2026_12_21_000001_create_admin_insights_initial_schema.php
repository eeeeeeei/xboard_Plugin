<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'plugin_insight_traffic',
        'plugin_insight_events',
        'plugin_insight_online',
        'plugin_insight_online_users',
        'plugin_insight_online_bitmaps',
        'plugin_insight_orders',
        'plugin_insight_payments',
        'plugin_insight_state',
        'plugin_insight_traffic_hourly',
        'plugin_insight_traffic_archive',
    ];

    public function up(): void
    {
        $missingTables = array_filter(self::TABLES, fn (string $table): bool => !Schema::hasTable($table));
        if ($missingTables === []) {
            return;
        }
        if (count($missingTables) !== count(self::TABLES)) {
            throw new RuntimeException('运营洞察数据表不完整，缺少：' . implode('、', $missingTables) . '。未修改现有数据。');
        }

        Schema::create('plugin_insight_traffic', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at');
            $table->unsignedBigInteger('node_id');
            $table->string('protocol', 32);
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('u');
            $table->unsignedBigInteger('d');
            $table->unsignedBigInteger('billed_u');
            $table->unsignedBigInteger('billed_d');
            $table->primary(['bucket_at', 'node_id', 'protocol', 'user_id']);
            $table->index(['node_id', 'bucket_at'], 'insight_traffic_node_bucket');
            $table->index(['protocol', 'bucket_at'], 'insight_traffic_protocol_bucket');
            $table->index(['user_id', 'bucket_at'], 'insight_traffic_user_bucket');
        });

        Schema::create('plugin_insight_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('received_at')->index();
        });

        Schema::create('plugin_insight_online', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at')->primary();
            $table->unsignedBigInteger('user_count');
        });

        Schema::create('plugin_insight_online_users', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at');
            $table->unsignedBigInteger('user_id');
            $table->primary(['bucket_at', 'user_id']);
            $table->index(['user_id', 'bucket_at'], 'insight_online_users_user_bucket');
        });

        Schema::create('plugin_insight_online_bitmaps', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at')->primary();
            $table->longText('payload');
            $table->boolean('legacy_pending');
            $table->index(['legacy_pending', 'bucket_at'], 'insight_online_bitmap_prune');
        });

        Schema::create('plugin_insight_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('created_at');
            $table->unsignedBigInteger('paid_at')->nullable();
            $table->integer('status');
            $table->bigInteger('total_amount');
            $table->bigInteger('balance_amount');
            $table->bigInteger('handling_amount');
            $table->index(['created_at', 'user_id'], 'insight_orders_created_user');
            $table->index(['plan_id', 'created_at', 'user_id'], 'insight_orders_plan_created_user');
            $table->index(['user_id', 'created_at'], 'insight_orders_user_created');
            $table->index(['paid_at', 'status', 'user_id', 'plan_id'], 'insight_orders_payment');
        });

        Schema::create('plugin_insight_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('bucket_at');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('order_count');
            $table->bigInteger('total_amount');
            $table->bigInteger('balance_amount');
            $table->bigInteger('handling_amount');
            $table->primary(['bucket_at', 'user_id', 'plan_id']);
            $table->index(['user_id', 'bucket_at'], 'insight_payments_user_bucket');
            $table->index(['plan_id', 'bucket_at'], 'insight_payments_plan_bucket');
        });

        Schema::create('plugin_insight_state', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value');
        });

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

        DB::table('plugin_insight_state')->insert([
            ['key' => 'orders_lock', 'value' => 'null'],
            ['key' => 'orders_synced_at', 'value' => '0'],
            ['key' => 'online_sampled_at', 'value' => '0'],
            ['key' => 'traffic_received_at', 'value' => '0'],
            ['key' => 'online_bitmap_backfill', 'value' => '-1'],
        ]);
        DB::table('plugin_insight_traffic_archive')->insert(['id' => 1, 'archived_before' => 0, 'replay_before' => 0]);
    }

    public function down(): void
    {
        // 卸载时保留统计数据，重装时沿用原表。
    }
};
