<?php

namespace Plugin\AdminInsights\Controllers;

use App\Http\Controllers\PluginController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Plugin\AdminInsights\Services\ExportService;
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
        $input = $this->validateQuery($request, false);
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

    public function export(Request $request)
    {
        if ($error = $this->beforePluginAction()) {
            return $this->fail([400, $error[1]]);
        }
        $input = $this->validateQuery($request, true);
        $range = $this->range($input);
        $service = in_array($input['dataset'], ['registrations', 'registrations_summary', 'commissions'], true)
            ? $this->registrationCommissionService($range, $input) : $this->service($range, $input);
        $limit = $this->maxExportRows();
        if ($input['format'] === 'xlsx') {
            $limit = min($limit, ExportService::XLSX_MAX_DATA_ROWS);
        }
        $export = new ExportService($limit);
        return $export->download($service->exportRows($input['dataset'], $limit), $input['dataset'], $input['format'])
            ?? $this->fail([422, "导出超过 {$limit} 行，请缩小查询范围。"], null, ['max_export_rows' => $limit]);
    }

    private function validateQuery(Request $request, bool $isExport): array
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
        if ($isExport) {
            $fields['format'] = ['required', 'in:csv,xlsx'];
            $fields['dataset'] = ['required', 'in:series,nodes,users,plans,registrations,registrations_summary,commissions'];
        }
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
        return new TimeRange($input['start'], $input['end'], $input['interval'], $this->timezone(), $this->maxRangeDays());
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
        return RegistrationCommissionService::metadata(ReportService::metadata($this->timezone(), $this->maxRangeDays(), $this->maxExportRows()));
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

    private function maxRangeDays(): int
    {
        return max(1, min(93, (int) $this->getConfig('max_range_days', 93)));
    }

    private function maxExportRows(): int
    {
        return max(1, (int) $this->getConfig('max_export_rows', 100000));
    }
}
