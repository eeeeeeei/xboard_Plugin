<?php

namespace Plugin\AdminInsights\Tests;

use App\Models\Order;
use App\Models\User;
use App\Providers\PluginServiceProvider;
use App\Services\Plugin\PluginManager;
use DateTimeImmutable;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\SanctumServiceProvider;
use Monolog\Handler\NullHandler;
use PDOException;
use Plugin\AdminInsights\Jobs\CollectTraffic;
use Plugin\AdminInsights\Jobs\MaintainStorage;
use Plugin\AdminInsights\Services\Collector;
use Plugin\AdminInsights\Services\OnlineSnapshots;
use Plugin\AdminInsights\Services\TrafficArchive;
use Tests\TestCase;

// vendor/bin/phpunit --no-configuration --do-not-cache-result --bootstrap vendor/autoload.php plugins/AdminInsights/tests/IntegrationTest.php
final class IntegrationTest extends TestCase
{
    private const CODE = 'admin_insights';
    private const PREFIX = '/api/v1/admin-insights/';
    private const START = '2024-01-31T23:00:00+08:00';
    private const MIDNIGHT = '2024-02-01T00:00:00+08:00';
    private const END = '2024-02-02T01:00:00+08:00';
    private const NODE_NAME = '=A&B <节点>';

    private string $adminToken;
    private string $userToken;

    public function createApplication(): Application
    {
        // Use the real Xboard kernel without loading .env, cached config, or unrelated providers.
        $root = dirname(__DIR__, 3);
        $app = require $root . '/bootstrap/app.php';
        $app->setBasePath($root);
        $app->instance('config', new Repository([
            'app' => [
                'env' => 'testing', 'locale' => 'en', 'fallback_locale' => 'en', 'debug' => true,
                'maintenance' => ['driver' => 'cache', 'store' => 'array'],
            ],
            'database' => [
                'default' => 'sqlite',
                'connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']],
                'migrations' => 'migrations',
            ],
            // Settings explicitly request the redis-named store; neither store uses Redis here.
            'cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array'], 'redis' => ['driver' => 'array']]],
            'auth' => ['providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]],
                'guards' => ['sanctum' => ['driver' => 'sanctum', 'provider' => 'users']]],
            'sanctum' => ['routes' => false, 'guard' => []],
            'logging' => ['default' => 'daily', 'channels' => ['daily' => ['driver' => 'monolog', 'handler' => NullHandler::class]]],
            'view' => ['paths' => []],
        ]));
        $app->instance('request', Request::create('/'));
        $app->instance('env', 'testing');
        $app->bootstrapWith([]);
        Facade::setFacadeApplication($app);
        \Illuminate\Foundation\AliasLoader::getInstance()->alias('Log', \Illuminate\Support\Facades\Log::class);
        \Illuminate\Foundation\AliasLoader::getInstance()->register();
        foreach ([
            \Illuminate\Filesystem\FilesystemServiceProvider::class,
            \Illuminate\Log\LogServiceProvider::class,
            \Illuminate\Cache\CacheServiceProvider::class,
            \Illuminate\Database\DatabaseServiceProvider::class,
            \Illuminate\Database\MigrationServiceProvider::class,
            \Illuminate\Foundation\Providers\FoundationServiceProvider::class,
            \Illuminate\View\ViewServiceProvider::class,
            \Illuminate\Translation\TranslationServiceProvider::class,
            \Illuminate\Validation\ValidationServiceProvider::class,
            \Illuminate\Auth\AuthServiceProvider::class,
            \Illuminate\Hashing\HashServiceProvider::class,
            PluginServiceProvider::class,
            SanctumServiceProvider::class,
        ] as $provider) {
            $app->register($provider);
        }
        $app->boot();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            '2025_01_18_140511_create_plugins_table',
            '2025_07_26_000001_add_type_to_plugins_table',
            '2019_12_14_000001_create_personal_access_tokens_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
        Schema::create('v2_settings', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->text('value')->nullable();
        });
        Schema::create('v2_user', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->boolean('is_admin')->default(false);
            $table->unsignedBigInteger('t')->default(0);
            $table->integer('created_at')->default(0);
            $table->integer('invite_user_id')->nullable();
            $table->integer('commission_balance')->default(0);
        });
        foreach (['v2_server', 'v2_plan', 'v2_payment'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }
        Schema::create('v2_order', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'plan_id', 'status', 'total_amount', 'balance_amount', 'handling_amount', 'created_at', 'updated_at'] as $column) {
                $table->integer($column);
            }
            $table->integer('paid_at')->nullable();
            $table->string('trade_no')->nullable()->unique();
            $table->integer('type')->default(Order::TYPE_NEW_PURCHASE);
            $table->integer('payment_id')->nullable();
            $table->integer('invite_user_id')->nullable();
            $table->integer('commission_status')->default(0);
            $table->integer('commission_balance')->default(0);
        });
        Schema::create('v2_commission_log', function (Blueprint $table) {
            $table->id();
            $table->string('trade_no');
            foreach (['user_id', 'invite_user_id', 'get_amount', 'created_at'] as $column) {
                $table->integer($column);
            }
        });
        $this->adminToken = $this->token('admin@example.test', true);
        $this->userToken = $this->token('user@example.test', false);
        DB::table('v2_server')->insert(['id' => 11, 'name' => self::NODE_NAME]);
        DB::table('v2_plan')->insert([['id' => 1, 'name' => '一号'], ['id' => 2, 'name' => '二号']]);

        $manager = app(PluginManager::class);
        self::assertTrue($manager->install(self::CODE));
        self::assertDatabaseHas('v2_plugins', ['code' => self::CODE, 'is_enabled' => false]);
        self::assertTrue($manager->enable(self::CODE));
        self::assertDatabaseHas('v2_plugins', ['code' => self::CODE, 'is_enabled' => true]);
    }

    public function test_uninstall_preserves_data_and_reinstall_reuses_existing_tables(): void
    {
        DB::table('plugin_insight_state')->insert(['key' => 'uninstall-retention-test', 'value' => 'kept']);
        $manager = app(PluginManager::class);

        self::assertTrue($manager->disable(self::CODE));
        self::assertTrue($manager->uninstall(self::CODE));
        self::assertTrue(Schema::hasTable('plugin_insight_state'));
        $this->assertDatabaseHas('plugin_insight_state', ['key' => 'uninstall-retention-test', 'value' => 'kept']);

        self::assertTrue($manager->install(self::CODE));
        self::assertTrue($manager->enable(self::CODE));
        $this->assertDatabaseHas('plugin_insight_state', ['key' => 'uninstall-retention-test', 'value' => 'kept']);
    }

    public function test_real_kernel_requires_an_admin_for_all_api_routes(): void
    {
        $this->assertSame(\App\Http\Kernel::class, app(Kernel::class)::class);
        foreach ([['meta', []], ['report', $this->range()], ['storage', []]] as [$path, $query]) {
            $this->request($path, $query)->assertForbidden()->assertJsonPath('message', 'Unauthorized');
            $this->request($path, $query, $this->userToken)->assertForbidden()->assertJsonPath('message', 'Unauthorized');
        }
        $this->request('export', $this->range() + ['format' => 'xlsx', 'dataset' => 'nodes'], $this->adminToken)
            ->assertNotFound();
        $this->request('meta', [], $this->adminToken)->assertOk()
            ->assertJsonPath('data.timezone', 'Asia/Shanghai')
            ->assertJsonPath('data.max_buckets.hour', 2000)
            ->assertJsonMissingPath('data.max_export_rows')
            ->assertJsonPath('data.last_sync.traffic_received_at', null);
    }

    public function test_report_uses_half_open_local_day_and_month_buckets_and_distinct_payment_users(): void
    {
        $start = $this->stamp(self::START);
        $midnight = $this->stamp(self::MIDNIGHT);
        $end = $this->stamp(self::END);
        $collector = app(Collector::class);
        foreach ([[$start - 1, 900], [$start, 10], [$midnight - 1, 20], [$midnight, 30], [$end - 1, 40], [$end, 900]] as $i => [$at, $bytes]) {
            $collector->collectTraffic('sample-' . $i, $at, 11, 'vless', 2.0, [1 => [$bytes, 1]]);
        }
        foreach ([
            // Two orders share a payment bucket; the same user also pays in another bucket and plan.
            [1, 1, $start, $start, 1, 100], [1, 1, $start, $start, 1, 200], [1, 2, $start + 1, $midnight, 4, 300],
            [2, 2, $start - 1, $midnight, 3, 150], // payment in range, but no in-range order for this user
            [3, 1, $start, $end, 1, 800], // ordered in range, but paid at its exclusive end
            [4, 1, $midnight, $midnight, 0, 700], // unpaid status even with a payment timestamp
            [5, 1, $end, $end, 1, 900], [6, 1, $start - 1, $start - 1, 1, 900],
            [8, 1, $midnight, $end - 1, 1, 0], // zero-value paid order still converts
        ] as [$user, $plan, $created, $paid, $status, $amount]) {
            DB::table('v2_order')->insert([
                'user_id' => $user, 'plan_id' => $plan, 'created_at' => $created, 'updated_at' => $paid,
                'paid_at' => $paid, 'status' => $status, 'total_amount' => $amount,
                'balance_amount' => 0, 'handling_amount' => 0,
            ]);
        }
        $finished = false;
        for ($i = 0; $i < 10 && !$finished; ++$i) {
            $finished = $collector->syncOrdersBatch(300);
        }
        self::assertTrue($finished, '订单全量同步未完成');
        $this->assertDatabaseHas('plugin_insight_payments', ['bucket_at' => $start, 'user_id' => 1, 'plan_id' => 1, 'order_count' => 2]);

        $day = $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.summary.node_u', 100)->assertJsonPath('data.summary.user_u', 200)
            ->assertJsonPath('data.summary.paid_amount', 750)->assertJsonPath('data.summary.paid_orders', 5)
            ->assertJsonPath('data.summary.paid_users', 3)
            ->assertJsonPath('data.summary.ordering_users', 4)->assertJsonPath('data.summary.converted_users', 2)
            ->assertJsonPath('data.summary.conversion_rate', 50)->assertJsonCount(3, 'data.series');
        self::assertSame(['2024-01-31', '2024-02-01', '2024-02-02'], array_column($day->json('data.series'), 'label'));
        self::assertSame([30, 30, 40], array_column($day->json('data.series'), 'node_u'));
        self::assertSame([1, 2, 1], array_column($day->json('data.series'), 'paid_users'));
        $day->assertJsonPath('data.series.0.start', self::START)->assertJsonPath('data.series.0.end', self::MIDNIGHT)
            ->assertJsonPath('data.series.2.end', self::END);

        $month = $this->request('report', $this->range('month'), $this->adminToken)->assertOk()->assertJsonCount(2, 'data.series');
        self::assertSame(['2024-01', '2024-02'], array_column($month->json('data.series'), 'label'));
        self::assertSame([30, 70], array_column($month->json('data.series'), 'node_u'));
        self::assertSame([1, 3], array_column($month->json('data.series'), 'paid_users'));
        $month->assertJsonPath('data.series.0.end', self::MIDNIGHT)->assertJsonPath('data.series.1.start', self::MIDNIGHT);

        $this->request('report', $this->range() + ['node_id' => 999, 'user_id' => 1], $this->adminToken)->assertOk()
            ->assertJsonPath('data.summary.node_u', 0)->assertJsonPath('data.summary.paid_users', 1)
            ->assertJsonPath('data.summary.paid_orders', 3)->assertJsonPath('data.summary.conversion_rate', 100);
        $this->request('report', $this->range() + ['user_id' => 999], $this->adminToken)->assertOk()
            ->assertJsonPath('data.summary.ordering_users', 0)->assertJsonPath('data.summary.conversion_rate', null);
    }

    public function test_registrations_split_current_accounts_across_half_open_local_buckets(): void
    {
        $start = $this->stamp(self::START);
        $midnight = $this->stamp(self::MIDNIGHT);
        $end = $this->stamp(self::END);
        foreach ([[$start - 1, null], [$start, null], [$midnight - 1, 1], [$midnight, 2], [$end - 1, null], [$end, 1]] as $i => [$at, $inviter]) {
            $id = 10 + $i;
            DB::table('v2_user')->insert([
                'id' => $id, 'email' => "user{$id}@example.test", 'created_at' => $at, 'invite_user_id' => $inviter,
            ]);
        }

        $day = $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.registrations.summary.registrations', 4)
            ->assertJsonPath('data.registrations.summary.invited_registrations', 2)
            ->assertJsonPath('data.registrations.summary.direct_registrations', 2)
            ->assertJsonPath('data.registrations.rows.total', 4);
        $series = $day->json('data.registrations.series');
        self::assertSame(['2024-01-31', '2024-02-01', '2024-02-02'], array_column($series, 'label'));
        self::assertSame([2, 1, 1], array_column($series, 'registrations'));
        self::assertSame([1, 1, 0], array_column($series, 'invited_registrations'));
        self::assertSame([1, 0, 1], array_column($series, 'direct_registrations'));
        self::assertSame([14, 13, 12, 11], array_column($day->json('data.registrations.rows.data'), 'user_id'));
        self::assertSame(['direct', 'invited', 'invited', 'direct'], array_column($day->json('data.registrations.rows.data'), 'registration_type'));
        $month = $this->request('report', $this->range('month'), $this->adminToken)->assertOk()
            ->assertJsonCount(2, 'data.registrations.series')
            ->assertJsonPath('data.registrations.series.0.end', self::MIDNIGHT)
            ->assertJsonPath('data.registrations.series.1.start', self::MIDNIGHT);
        self::assertSame([2, 2], array_column($month->json('data.registrations.series'), 'registrations'));

        $this->request('report', $this->range() + ['user_id' => 12, 'invite_user_id' => 1], $this->adminToken)->assertOk()
            ->assertJsonPath('data.registrations.rows.total', 1)->assertJsonPath('data.registrations.rows.data.0.user_id', 12);
        DB::table('v2_user')->where('id', 12)->update(['invite_user_id' => null, 'email' => 'changed@example.test']);
        DB::table('v2_user')->where('id', 14)->delete();
        $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.registrations.summary.registrations', 3)
            ->assertJsonPath('data.registrations.summary.invited_registrations', 1)
            ->assertJsonPath('data.registrations.summary.direct_registrations', 2)
            ->assertJsonPath('data.registrations.rows.data.1.email', 'changed@example.test')
            ->assertJsonPath('data.registrations.rows.data.1.registration_type', 'direct');
        $this->request('report', $this->range() + ['invite_user_id' => 1], $this->adminToken)->assertOk()
            ->assertJsonPath('data.registrations.rows.total', 0);
    }

    public function test_commissions_use_settlement_logs_and_current_order_accrual_without_mixing_the_two(): void
    {
        $start = $this->stamp(self::START);
        $midnight = $this->stamp(self::MIDNIGHT);
        $end = $this->stamp(self::END);
        DB::table('v2_payment')->insert([['id' => 11, 'name' => '渠道一'], ['id' => 12, 'name' => '渠道二']]);
        DB::table('v2_user')->where('id', 1)->update(['commission_balance' => 240]);
        DB::table('v2_user')->where('id', 2)->update(['commission_balance' => 60]);
        $this->commissionOrder('settled-order', $start - 1, ['payment_id' => 11, 'commission_status' => 2]);
        $this->commissionOrder('deleted-order', $start, ['payment_id' => 11, 'commission_status' => 2]);
        foreach ([
            ['settled-order', $start - 1, 1, 100], ['settled-order', $start, 1, 17],
            ['settled-order', $midnight, 2, 23], ['deleted-order', $end - 1, 1, 7],
            ['settled-order', $end, 1, 200],
        ] as [$tradeNo, $at, $recipient, $amount]) {
            $this->commissionLog($tradeNo, $at, $recipient, $amount);
        }
        DB::table('v2_order')->where('trade_no', 'deleted-order')->delete();
        $this->commissionOrder('pending', $start, ['payment_id' => 12, 'commission_balance' => 60]);
        $this->commissionOrder('processing', $midnight, [
            'status' => Order::STATUS_PROCESSING, 'commission_status' => 1, 'commission_balance' => 40,
            'payment_id' => 11, 'type' => Order::TYPE_RENEWAL, 'user_id' => 3, 'invite_user_id' => 2,
        ]);
        $this->commissionOrder('unpaid', $start, ['status' => Order::STATUS_PENDING, 'commission_balance' => 999]);
        $this->commissionOrder('cancelled', $start, ['status' => Order::STATUS_CANCELLED, 'commission_balance' => 999]);
        $this->commissionOrder('zero', $start, ['commission_status' => 1]);
        $this->commissionOrder('no-inviter', $start, ['invite_user_id' => null, 'commission_balance' => 999]);
        $this->commissionOrder('at-end', $end, ['commission_balance' => 999]);

        $report = $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.commissions.summary.settled_logs', 3)
            ->assertJsonPath('data.commissions.summary.settled_amount', 47)
            ->assertJsonPath('data.commissions.summary.cumulative_settled_amount', 347)
            ->assertJsonPath('data.commissions.summary.current_commission_balance', 300)
            ->assertJsonPath('data.commissions.summary.pending_confirmation_order_accrual', 100)
            ->assertJsonPath('data.commissions.rows.total', 5);
        self::assertSame([17, 23, 7], array_column($report->json('data.commissions.series'), 'settled_amount'));
        self::assertSame([60, 40, 0], array_column($report->json('data.commissions.series'), 'pending_confirmation_order_accrual'));
        $rows = collect($report->json('data.commissions.rows.data'));
        $settlements = $rows->where('trade_no', 'settled-order');
        self::assertCount(2, $settlements);
        self::assertSame([11, 11], $settlements->pluck('payment_id')->all());
        self::assertSame('pending_confirmation', $rows->firstWhere('trade_no', 'pending')['status']);
        self::assertSame('processing', $rows->firstWhere('trade_no', 'processing')['status']);
        $deleted = $rows->firstWhere('trade_no', 'deleted-order');
        self::assertSame('settled', $deleted['status']);
        self::assertNull($deleted['order_type']);
        self::assertNull($deleted['payment_id']);
        $channels = collect($report->json('data.commissions.channels'))->keyBy('payment_id');
        self::assertSame(40, $channels[11]['settled_amount']);
        self::assertSame(40, $channels[11]['pending_confirmation_order_accrual']);
        self::assertSame(60, $channels[12]['pending_confirmation_order_accrual']);
        $recipients = collect($report->json('data.commissions.recipients'))->keyBy('invite_user_id');
        self::assertSame(24, $recipients[1]['settled_amount']);
        self::assertSame(23, $recipients[2]['settled_amount']);

        foreach ([
            [['user_id' => 3], 0, 40, ['processing']],
            [['invite_user_id' => 2], 23, 40, ['processing', 'settled-order']],
            [['commission_type' => Order::TYPE_NEW_PURCHASE], 40, 60, ['pending', 'settled-order', 'settled-order']],
            [['payment_id' => 11], 40, 40, ['processing', 'settled-order', 'settled-order']],
            [['payment_id' => 12], 0, 60, ['pending']],
        ] as [$filters, $settled, $accrual, $trades]) {
            $filtered = $this->request('report', $this->range() + $filters, $this->adminToken)->assertOk()
                ->assertJsonPath('data.commissions.summary.settled_amount', $settled)
                ->assertJsonPath('data.commissions.summary.pending_confirmation_order_accrual', $accrual)
                ->assertJsonPath('data.commissions.summary.cumulative_settled_amount', 347)
                ->assertJsonPath('data.commissions.summary.current_commission_balance', 300);
            self::assertEqualsCanonicalizing($trades, array_column($filtered->json('data.commissions.rows.data'), 'trade_no'));
        }
        $this->commissionLog('settled-order', $start, 1, 5);
        DB::table('v2_order')->where('trade_no', 'pending')->update(['commission_status' => 2]);
        DB::table('v2_user')->where('id', 1)->update(['commission_balance' => 245]);
        $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.commissions.summary.settled_amount', 52)
            ->assertJsonPath('data.commissions.summary.cumulative_settled_amount', 352)
            ->assertJsonPath('data.commissions.summary.current_commission_balance', 305)
            ->assertJsonPath('data.commissions.summary.pending_confirmation_order_accrual', 40);
    }

    public function test_report_accepts_a_full_year_when_bucket_count_is_within_limit(): void
    {
        $this->request('report', [
            'start' => '2024-01-01T00:00:00+08:00',
            'end' => '2025-01-01T00:00:00+08:00',
            'interval' => 'month',
        ] + $this->range(), $this->adminToken)->assertOk()
            ->assertJsonCount(12, 'data.registrations.series')
            ->assertJsonCount(12, 'data.commissions.series');
    }

    public function test_report_rejects_invalid_ranges_and_too_many_buckets(): void
    {
        foreach ([
            [['end' => self::START], 'end'],
            [['start' => '2024-02-30T00:00:00'], 'start'],
            [['end' => '2025-01-01T00:00:00+08:00', 'interval' => 'hour'], 'interval'],
        ] as [$override, $field]) {
            $this->request('report', $override + $this->range(), $this->adminToken)
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
    }

    public function test_hour_queries_allow_up_to_83_days_and_coarser_intervals_are_not_capped(): void
    {
        $hour = ['start' => '2024-01-01T00:00:00+08:00', 'interval' => 'hour'];
        $this->request('report', ['end' => '2024-03-24T00:00:00+08:00'] + $hour + $this->range(), $this->adminToken)
            ->assertOk()->assertJsonCount(1992, 'data.series');
        $this->request('report', ['end' => '2024-03-25T00:00:00+08:00'] + $hour + $this->range(), $this->adminToken)
            ->assertUnprocessable()->assertJsonValidationErrors('interval');

        $this->request('report', [
            'start' => '2015-01-01T00:00:00+08:00', 'end' => '2025-01-01T00:00:00+08:00', 'interval' => 'day',
        ] + $this->range(), $this->adminToken)->assertOk()->assertJsonCount(3653, 'data.series');
    }

    public function test_retry_rolls_back_traffic_and_redelivery_does_not_double_count(): void
    {
        $at = $this->stamp(self::START);
        $collector = app(Collector::class);
        $job = new CollectTraffic('retry-event', $at, 11, 'vless', 1.5, [1 => [11, 7]]);
        $failed = false;
        $connection = DB::connection();
        $connection->beforeExecuting(function (string $sql) use (&$failed, $connection) {
            if (!$failed && str_starts_with($sql, 'select') && str_contains($sql, 'plugin_insight_state')) {
                $pdo = $connection->getPdo();
                self::assertSame(1, (int) $pdo->query('select count(*) from plugin_insight_events')->fetchColumn());
                self::assertSame(1, (int) $pdo->query('select count(*) from plugin_insight_traffic')->fetchColumn());
                $failed = true;
                throw new PDOException('database is locked');
            }
        });
        $job->handle($collector);
        self::assertTrue($failed, '必须在两笔写入之后、提交之前触发一次可重试异常');
        $job->handle($collector);
        (new CollectTraffic('new-event', $at, 11, 'vless', 1.5, [1 => [3, 4]]))->handle($collector);
        self::assertDatabaseCount('plugin_insight_events', 2);
        self::assertDatabaseCount('plugin_insight_traffic', 1);
        $this->assertDatabaseHas('plugin_insight_traffic', ['u' => 14, 'd' => 11, 'billed_u' => 20, 'billed_d' => 16]);
        $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.meta.last_sync.traffic_received_at', $at)
            ->assertJsonPath('data.summary.node_u', 14)->assertJsonPath('data.summary.user_d', 16);
    }

    public function test_online_report_unions_legacy_and_bitmap_members_before_and_after_backfill(): void
    {
        $at = $this->stamp(self::START);
        $last = $this->stamp(self::END);
        foreach ([[$at, [1, 255, 256]], [$at + 120, []], [$last, [999]]] as [$bucket, $ids]) {
            DB::table('plugin_insight_online')->insert(['bucket_at' => $bucket, 'user_count' => count($ids)]);
            foreach ($ids as $id) {
                DB::table('plugin_insight_online_users')->insert(['bucket_at' => $bucket, 'user_id' => $id]);
            }
        }
        DB::table('v2_user')->where('id', 1)->update(['t' => $at]);
        DB::table('v2_user')->insert(['id' => 512, 'email' => 'sparse@example.test', 't' => $at]);
        DB::transaction(fn () => OnlineSnapshots::sample($at + 60, 600));
        self::assertDatabaseCount('plugin_insight_online_bitmaps', 1);
        self::assertDatabaseCount('plugin_insight_online_users', 4);

        $assertReport = function (): void {
            $this->request('report', $this->range() + ['node_id' => 999, 'user_id' => 999], $this->adminToken)
                ->assertOk()->assertJsonPath('data.summary.online_unique', 4)->assertJsonPath('data.summary.online_peak', 3)
                ->assertJsonPath('data.series.0.online_avg', 1.67)->assertJsonPath('data.series.1.online_peak', null);
        };
        $assertReport();

        OnlineSnapshots::maintain(false);
        self::assertDatabaseCount('plugin_insight_online_bitmaps', 4);
        self::assertDatabaseCount('plugin_insight_online_users', 4);
        $this->assertDatabaseHas('plugin_insight_online_bitmaps', ['bucket_at' => $at, 'legacy_pending' => true]);
        $this->assertDatabaseHas('plugin_insight_online_bitmaps', ['bucket_at' => $at + 120, 'legacy_pending' => false]);
        $assertReport();

        OnlineSnapshots::maintain(true);
        OnlineSnapshots::maintain(true);
        self::assertDatabaseCount('plugin_insight_online_users', 0);
        self::assertDatabaseCount('plugin_insight_online_bitmaps', 4);
        $this->assertDatabaseMissing('plugin_insight_online_bitmaps', ['legacy_pending' => true]);
        $assertReport();
    }

    public function test_new_online_samples_count_active_users_exactly_across_bitmap_blocks(): void
    {
        $at = $this->stamp(self::START);
        foreach ([7 => $at - 601, 8 => $at - 600, 255 => $at, 256 => $at, 65537 => $at] as $id => $activity) {
            DB::table('v2_user')->insert(['id' => $id, 'email' => "user{$id}@example.test", 't' => $activity]);
        }
        DB::transaction(fn () => OnlineSnapshots::sample($at, 600));
        DB::table('v2_user')->where('id', 7)->update(['t' => $at + 60]);
        DB::transaction(fn () => OnlineSnapshots::sample($at + 60, 600));
        DB::transaction(fn () => OnlineSnapshots::sample($at + 661, 600));

        self::assertDatabaseCount('plugin_insight_online_users', 0);
        self::assertDatabaseCount('plugin_insight_online_bitmaps', 3);
        foreach ([$at => 4, $at + 60 => 4, $at + 661 => 0] as $bucket => $count) {
            $this->assertDatabaseHas('plugin_insight_online', ['bucket_at' => $bucket, 'user_count' => $count]);
            self::assertSame($count, OnlineSnapshots::unique($bucket, $bucket + 1));
        }
        $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.summary.online_unique', 5)->assertJsonPath('data.summary.online_peak', 4);
    }

    public function test_storage_maintenance_uses_current_config_instead_of_queued_settings(): void
    {
        $now = time();
        $old = $now - 5 * 86400;
        $recent = $now - 86400;
        $collector = app(Collector::class);
        $collector->collectTraffic('old-event', $old, 11, 'vless', 1, [1 => [1, 1]]);
        $collector->collectTraffic('recent-event', $recent, 11, 'vless', 1, [1 => [1, 1]]);
        DB::table('plugin_insight_online')->insert(['bucket_at' => $old, 'user_count' => 1]);
        DB::table('plugin_insight_online_users')->insert(['bucket_at' => $old, 'user_id' => 1]);

        $plugin = DB::table('v2_plugins')->where('code', self::CODE);
        $plugin->update(['config' => json_encode(['archive_traffic' => true, 'prune_legacy_online' => true])]);
        $job = new MaintainStorage();
        $plugin->update(['config' => json_encode(['archive_traffic' => 'false', 'prune_legacy_online' => 'false'])]);
        $job->handle();
        self::assertDatabaseCount('plugin_insight_online_bitmaps', 1);
        self::assertDatabaseCount('plugin_insight_online_users', 1);
        self::assertDatabaseCount(TrafficArchive::DETAIL, 2);
        self::assertDatabaseCount(TrafficArchive::HOURLY, 0);
        self::assertDatabaseCount(TrafficArchive::EVENTS, 2);

        $plugin->update(['config' => json_encode([
            'archive_traffic' => true, 'prune_legacy_online' => 'true',
            'traffic_detail_days' => 2, 'traffic_replay_days' => 6,
        ])]);
        $job->handle();
        self::assertDatabaseCount('plugin_insight_online_users', 0);
        $this->assertDatabaseHas(TrafficArchive::HOURLY, ['bucket_at' => TrafficArchive::hour($old)]);
        $this->assertDatabaseHas(TrafficArchive::DETAIL, ['bucket_at' => $recent]);
        self::assertDatabaseCount(TrafficArchive::DETAIL, 1);
        self::assertDatabaseCount(TrafficArchive::EVENTS, 2);
    }

    public function test_maintenance_job_ignores_settings_stored_in_legacy_queued_payloads(): void
    {
        // 旧版任务把维护参数序列化进负载；新版任务执行时只读取当前配置。
        $at = time() - 300;
        DB::table('plugin_insight_online')->insert(['bucket_at' => $at, 'user_count' => 1]);
        DB::table('plugin_insight_online_users')->insert(['bucket_at' => $at, 'user_id' => 1]);
        $class = MaintainStorage::class;
        $legacyPayload = sprintf(
            'O:%d:"%s":7:{s:5:"tries";i:1;s:7:"timeout";i:60;s:9:"uniqueFor";i:600;'
            . 's:11:"pruneOnline";b:1;s:14:"archiveTraffic";b:1;s:10:"detailDays";i:1;s:10:"replayDays";i:1;}',
            strlen($class),
            $class,
        );

        $job = unserialize($legacyPayload);
        $job->handle();

        // 负载中的 pruneOnline=true 不得生效：当前配置未开启清理。
        $this->assertDatabaseHas('plugin_insight_online_users', ['bucket_at' => $at, 'user_id' => 1]);
    }

    public function test_archive_preserves_reports_across_local_day_month_and_utc_hour_boundaries(): void
    {
        $start = $this->stamp(self::START);
        $midnight = $this->stamp(self::MIDNIGHT);
        $utcMidnight = $this->stamp('2024-02-01T00:00:00Z');
        $watermark = $utcMidnight + 3600;
        $now = $watermark + 86400 + 123;
        $query = ['end' => gmdate(DATE_ATOM, $watermark + 7)] + $this->range();
        $collector = app(Collector::class);
        foreach ([
            [$start - 1, 90], [$start, 1], [$start + 123, 1], [$midnight - 1, 1], [$midnight, 4],
            [$utcMidnight - 1, 8], [$utcMidnight, 16], [$watermark - 1, 32],
            [$watermark, 64], [$watermark + 6, 128], [$watermark + 7, 256],
        ] as $i => [$at, $u]) {
            $collector->collectTraffic('boundary-' . $i, $at, 11, 'vless', 1.5, [1 => [$u, 1]]);
        }

        $assertReport = function (string $interval, array $nodeBytes, array $userBytes) use ($query): array {
            $response = $this->request('report', ['interval' => $interval] + $query, $this->adminToken)->assertOk()
                ->assertJsonPath('data.summary.node_u', 255)->assertJsonPath('data.summary.user_u', 381)
                ->assertJsonPath('data.summary.node_d', 9)->assertJsonPath('data.summary.user_d', 9)
                ->assertJsonPath('data.nodes.data.0.u', 255)->assertJsonPath('data.users.data.0.u', 381);
            $series = $response->json('data.series');
            self::assertSame($nodeBytes, array_column($series, 'node_u'));
            self::assertSame($userBytes, array_column($series, 'user_u'));
            return $series;
        };
        $before = $assertReport('day', [3, 252], [3, 378]);
        TrafficArchive::maintain(1, 2, true, $now);
        TrafficArchive::maintain(1, 2, true, $now);
        TrafficArchive::maintain(1, 2, true, $now - 3600);

        self::assertDatabaseCount(TrafficArchive::HOURLY, 5);
        self::assertDatabaseCount(TrafficArchive::DETAIL, 3);
        $this->assertDatabaseMissing(TrafficArchive::DETAIL, ['bucket_at' => $watermark - 1]);
        $this->assertDatabaseMissing(TrafficArchive::HOURLY, ['bucket_at' => $watermark]);
        $this->assertDatabaseHas(TrafficArchive::DETAIL, ['bucket_at' => $watermark, 'u' => 64]);
        $this->assertDatabaseHas(TrafficArchive::DETAIL, ['bucket_at' => $watermark + 6, 'u' => 128]);
        // Sum the billed integers from each report, not a new multiplication of the hourly raw total.
        $this->assertDatabaseHas(TrafficArchive::HOURLY, ['bucket_at' => $start, 'u' => 3, 'd' => 3, 'billed_u' => 3, 'billed_d' => 3]);
        $this->request('meta', [], $this->adminToken)->assertOk()
            ->assertJsonPath('data.traffic_archive.archived_before', $watermark)
            ->assertJsonPath('data.traffic_archive.replay_before', $now - 2 * 86400)
            ->assertJsonPath('data.traffic_archive.bucket_seconds', 3600)->assertJsonPath('data.traffic_archive.timezone', 'UTC')
            ->assertJsonPath('data.first_observed.traffic', $start - 3600);

        $day = $assertReport('day', [3, 252], [3, 378]);
        self::assertSame($before, $day);
        self::assertSame(['2024-01-31', '2024-02-01'], array_column($day, 'label'));
        self::assertSame(self::MIDNIGHT, $day[1]['start']);
        $month = $assertReport('month', [3, 252], [3, 378]);
        self::assertSame(['2024-01', '2024-02'], array_column($month, 'label'));
        $hour = $assertReport('hour', [3, 4, 0, 0, 0, 0, 0, 0, 8, 48, 192], [3, 6, 0, 0, 0, 0, 0, 0, 12, 72, 288]);
        self::assertSame('2024-02-01T08:00:00+08:00', $hour[9]['start']);
        self::assertSame('2024-02-01T09:00:07+08:00', $hour[10]['end']);

        $this->request('report', ['start' => gmdate(DATE_ATOM, $watermark + 1)] + $query, $this->adminToken)
            ->assertOk()->assertJsonPath('data.summary.node_u', 128)->assertJsonPath('data.summary.user_u', 192);
    }

    public function test_archived_late_events_are_deduplicated_and_expired_replays_are_rejected(): void
    {
        $at = $this->stamp(self::START);
        $now = $at + 2 * 86400 + 10;
        $cutoff = $at + 10;
        $collector = app(Collector::class);
        $expired = new CollectTraffic('expired', $cutoff - 1, 11, 'vless', 1.5, [1 => [1, 3]]);
        $retained = new CollectTraffic('retained', $cutoff, 11, 'vless', 1.5, [1 => [1, 3]]);
        $late = new CollectTraffic('late', $cutoff + 1, 11, 'vless', 1.5, [1 => [1, 3]]);
        $expired->handle($collector);
        $retained->handle($collector);

        TrafficArchive::maintain(1, 2, false, $now);
        self::assertDatabaseCount(TrafficArchive::DETAIL, 2);
        self::assertDatabaseCount(TrafficArchive::EVENTS, 2);
        self::assertDatabaseCount(TrafficArchive::HOURLY, 0);

        TrafficArchive::maintain(1, 2, true, $now);
        $this->assertDatabaseMissing(TrafficArchive::EVENTS, ['id' => 'expired']);
        $this->assertDatabaseHas(TrafficArchive::EVENTS, ['id' => 'retained', 'received_at' => $cutoff]);
        $expired->handle($collector);
        $retained->handle($collector);
        $late->handle($collector);
        $late->handle($collector);
        TrafficArchive::maintain(1, 2, true, $now);

        self::assertDatabaseCount(TrafficArchive::DETAIL, 0);
        self::assertDatabaseCount(TrafficArchive::HOURLY, 1);
        self::assertDatabaseCount(TrafficArchive::EVENTS, 2);
        $this->assertDatabaseMissing(TrafficArchive::EVENTS, ['id' => 'expired']);
        $this->assertDatabaseHas(TrafficArchive::EVENTS, ['id' => 'late', 'received_at' => $cutoff + 1]);
        $this->assertDatabaseHas(TrafficArchive::HOURLY, [
            'bucket_at' => $at, 'node_id' => 11, 'protocol' => 'vless', 'user_id' => 1,
            'u' => 3, 'd' => 9, 'billed_u' => 3, 'billed_d' => 12,
        ]);
        $this->request('report', $this->range(), $this->adminToken)->assertOk()
            ->assertJsonPath('data.summary.node_u', 3)->assertJsonPath('data.summary.user_d', 12)
            ->assertJsonPath('data.meta.traffic_archive.replay_before', $cutoff);
    }

    public function test_archived_traffic_reports_require_aligned_queries_but_other_scopes_do_not(): void
    {
        $plugin = DB::table('v2_plugins')->where('code', self::CODE);
        $config = json_decode($plugin->value('config'), true, 512, JSON_THROW_ON_ERROR);
        $config['timezone'] = 'Asia/Kolkata';
        $plugin->update(['config' => json_encode($config, JSON_THROW_ON_ERROR)]);

        $at = $this->stamp(self::START);
        app(Collector::class)->collectTraffic('archived', $at + 60, 11, 'vless', 1.0, [1 => [2, 3]]);
        TrafficArchive::maintain(1, 2, true, $at + 86400 + 7200);

        $aligned = ['end' => gmdate(DATE_ATOM, $at + 3600)] + $this->range();
        $partialStart = ['start' => gmdate(DATE_ATOM, $at + 1)] + $aligned;
        $partialEnd = ['end' => gmdate(DATE_ATOM, $at + 90)] + $aligned;
        $this->request('report', $aligned, $this->adminToken)->assertOk()->assertJsonPath('data.summary.node_u', 2);
        foreach ([[$partialStart, 'start'], [$partialEnd, 'end']] as [$query, $field]) {
            $this->request('report', $query, $this->adminToken)->assertUnprocessable()->assertJsonValidationErrors($field);
            foreach (['registrations', 'commissions'] as $scope) {
                $this->request('report', $query + ['scope' => $scope], $this->adminToken)->assertOk()->assertJsonStructure(['data' => [$scope => ['summary', 'rows']]]);
            }
        }

        // Even with aligned endpoints, a local hourly bucket would split the archived UTC hour.
        $split = ['interval' => 'hour'] + $aligned;
        $this->request('report', $split, $this->adminToken)->assertUnprocessable()->assertJsonValidationErrors('interval');
    }

    public function test_storage_reports_only_admin_insights_tables(): void
    {
        $startedAt = time();
        $response = $this->request('storage', [], $this->adminToken)->assertOk();
        $headers = $response->baseResponse->headers;
        self::assertTrue($headers->hasCacheControlDirective('private'));
        self::assertTrue($headers->hasCacheControlDirective('no-store'));

        $data = $response->json('data');
        self::assertIsArray($data);
        self::assertEqualsCanonicalizing(['tables', 'size_bytes', 'checked_at'], array_keys($data));
        self::assertIsInt($data['checked_at']);
        self::assertGreaterThanOrEqual($startedAt, $data['checked_at']);
        self::assertLessThanOrEqual(time(), $data['checked_at']);

        $tables = $data['tables'];
        self::assertTrue(array_is_list($tables));
        self::assertEqualsCanonicalizing([
            'plugin_insight_traffic', 'plugin_insight_traffic_hourly', 'plugin_insight_events',
            'plugin_insight_online', 'plugin_insight_online_bitmaps', 'plugin_insight_online_users',
            'plugin_insight_orders', 'plugin_insight_payments', 'plugin_insight_state', 'plugin_insight_traffic_archive',
        ], array_column($tables, 'name'));
        foreach ($tables as $table) {
            self::assertEqualsCanonicalizing(['name', 'label', 'size_bytes', 'estimated_rows'], array_keys($table));
            self::assertIsString($table['label']);
            self::assertNotSame('', trim($table['label']));
            self::assertNull($table['estimated_rows']);
            if ($table['size_bytes'] !== null) {
                self::assertIsInt($table['size_bytes']);
                self::assertGreaterThanOrEqual(0, $table['size_bytes']);
            }
        }

        $sizes = array_column($tables, 'size_bytes');
        self::assertSame(in_array(null, $sizes, true) ? null : array_sum($sizes), $data['size_bytes']);
    }

    private function request(string $path, array $query = [], ?string $token = null): TestResponse
    {
        Auth::forgetGuards(); // Each request must reauthenticate its own bearer token.
        return $this->getJson(self::PREFIX . $path . '?' . http_build_query($query),
            $token === null ? [] : ['Authorization' => 'Bearer ' . $token]);
    }

    private function commissionOrder(string $tradeNo, int $at, array $overrides = []): void
    {
        DB::table('v2_order')->insert($overrides + [
            'trade_no' => $tradeNo, 'created_at' => $at, 'updated_at' => $at,
            'user_id' => 2, 'invite_user_id' => 1, 'plan_id' => 1, 'status' => Order::STATUS_COMPLETED,
            'total_amount' => 1000, 'balance_amount' => 0, 'handling_amount' => 0,
        ]);
    }

    private function commissionLog(string $tradeNo, int $at, int $recipient, int $amount): void
    {
        DB::table('v2_commission_log')->insert([
            'trade_no' => $tradeNo, 'created_at' => $at, 'user_id' => 2,
            'invite_user_id' => $recipient, 'get_amount' => $amount,
        ]);
    }

    private function token(string $email, bool $admin): string
    {
        $id = DB::table('v2_user')->insertGetId(['email' => $email, 'is_admin' => $admin]);
        return User::query()->findOrFail($id)->createToken('integration')->plainTextToken;
    }

    private function range(string $interval = 'day'): array
    {
        return ['start' => self::START, 'end' => self::END, 'interval' => $interval];
    }

    private function stamp(string $time): int
    {
        return (new DateTimeImmutable($time))->getTimestamp();
    }
}
