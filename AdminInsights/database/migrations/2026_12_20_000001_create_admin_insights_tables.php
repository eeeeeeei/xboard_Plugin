<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

        DB::table('plugin_insight_state')->insert([
            ['key' => 'orders_lock', 'value' => 'null'],
            ['key' => 'orders_synced_at', 'value' => '0'],
            ['key' => 'online_sampled_at', 'value' => '0'],
            ['key' => 'traffic_received_at', 'value' => '0'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_insight_state');
        Schema::dropIfExists('plugin_insight_payments');
        Schema::dropIfExists('plugin_insight_orders');
        Schema::dropIfExists('plugin_insight_online_users');
        Schema::dropIfExists('plugin_insight_online');
        Schema::dropIfExists('plugin_insight_events');
        Schema::dropIfExists('plugin_insight_traffic');
    }
};
