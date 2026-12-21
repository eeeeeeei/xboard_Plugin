<?php

namespace Plugin\AdminInsights\Controllers;

use App\Http\Controllers\PluginController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Plugin\AdminInsights\Services\RegistrationCommissionService;
use Plugin\AdminInsights\Services\ReportService;
use Plugin\AdminInsights\Services\TimeRange;
use Throwable;

final class InsightsController extends PluginController
{
    public function dashboard()
    {
        if ($error = $this->beforePluginAction()) {
            abort($error[0], $error[1]);
        }
        return view('AdminInsights::dashboard');
    }

    public function report(Request $request)
    {
        if ($error = $this->beforePluginAction()) {
            return $this->fail([400, $error[1]]);
        }
        $input = $this->validateQuery($request);
        $range = $this->range($input);
        $meta = $this->metadata();
        $scope = $input['scope'] ?? 'all';
        $report = $scope === 'all' ? $this->service($range, $input)->report($meta, $input['page'], $input['per_page']) : ['meta' => $meta];
        $additional = $this->registrationCommissionService($range, $input)->report($input['page'], $input['per_page'], $scope);
        return $this->success($report + $additional)
            ->header('Cache-Control', 'private, no-store');
    }

    public function meta(Request $request)
    {
        if ($error = $this->beforePluginAction()) {
            return $this->fail([400, $error[1]]);
        }
        return $this->success($this->metadata());
    }

    public function storage()
    {
        if ($error = $this->beforePluginAction()) {
            return $this->fail([400, $error[1]]);
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $schema = $connection->getSchemaBuilder();
        $prefix = $connection->getTablePrefix();
        $labels = [
            'traffic' => '流量秒级明细', 'traffic_hourly' => '流量小时归档', 'events' => '流量事件去重',
            'online' => '在线快照', 'online_bitmaps' => '在线成员位图', 'online_users' => '旧版在线成员',
            'orders' => '订单归档', 'payments' => '支付聚合', 'state' => '采集状态', 'traffic_archive' => '流量归档水位',
        ];
        $tableNames = array_map(static fn (string $key) => $prefix . 'plugin_insight_' . $key, array_keys($labels));
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            // 读取数据库目录的行数估算和表／索引空间，避免扫描历史统计表。
            $stats = $connection->selectFromWriteConnection(
                'SELECT table_name AS name, table_rows AS estimated_rows, data_length + index_length AS size
                 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('
                    . implode(', ', array_fill(0, count($tableNames), '?')) . ')',
                $tableNames,
            );
            $stats = array_map(static fn (object $table) => (array) $table, $stats);
        } else {
            $schemaName = match ($driver) {
                'sqlite' => 'main',
                'pgsql' => $connection->scalar('SELECT current_schema()', [], false),
                default => null,
            };
            $stats = $schema->getTables($schemaName);
        }
        $stats = array_column($stats, null, 'name');
        $tables = [];
        foreach ($labels as $key => $label) {
            $name = $prefix . 'plugin_insight_' . $key;
            $tables[] = [
                'name' => $name,
                'label' => $label,
                'size_bytes' => isset($stats[$name]['size']) ? (int) $stats[$name]['size'] : null,
                'estimated_rows' => isset($stats[$name]['estimated_rows']) ? (int) $stats[$name]['estimated_rows'] : null,
            ];
        }

        $sizes = array_column($tables, 'size_bytes');
        return $this->success([
            'tables' => $tables,
            'size_bytes' => in_array(null, $sizes, true) ? null : array_sum($sizes),
            'checked_at' => time(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function validateQuery(Request $request): array
    {
        $fields = [
            'start' => ['required', 'string', 'max:64'],
            'end' => ['required', 'string', 'max:64'],
            'interval' => ['required', 'in:hour,day,week,month'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'node_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'invite_user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'commission_type' => ['sometimes', 'nullable', 'integer', Rule::in(array_keys(Order::$typeMap))],
            'payment_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'scope' => ['sometimes', 'in:all,registrations,commissions'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
        $input = Validator::make($request->query(), $fields)->validate();
        $input['page'] = (int) ($input['page'] ?? 1);
        $input['per_page'] = (int) ($input['per_page'] ?? 25);
        foreach (['user_id', 'node_id', 'invite_user_id', 'commission_type', 'payment_id'] as $field) {
            $input[$field] = isset($input[$field]) && $input[$field] !== '' ? (int) $input[$field] : null;
        }
        return $input;
    }

    private function range(array $input): TimeRange
    {
        return new TimeRange($input['start'], $input['end'], $input['interval'], $this->timezone());
    }

    private function service(TimeRange $range, array $input): ReportService
    {
        return new ReportService($range, $input['user_id'], $input['node_id']);
    }

    private function registrationCommissionService(TimeRange $range, array $input): RegistrationCommissionService
    {
        return new RegistrationCommissionService($range, $input['user_id'], $input['invite_user_id'], $input['commission_type'], $input['payment_id']);
    }

    private function metadata(): array
    {
        return RegistrationCommissionService::metadata(ReportService::metadata($this->timezone()));
    }

    private function timezone(): string
    {
        $timezone = $this->getConfig('timezone', 'Asia/Shanghai');
        try {
            new \DateTimeZone($timezone);
            return $timezone;
        } catch (Throwable) {
            throw ValidationException::withMessages(['timezone' => '插件报表时区配置无效。']);
        }
    }
}
