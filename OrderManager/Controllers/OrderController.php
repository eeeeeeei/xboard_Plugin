<?php

namespace Plugin\OrderManager\Controllers;

use App\Models\CommissionLog;
use App\Models\Order;
use App\Models\Stat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController
{
    private const DISPLAY_FIELDS = [
        'id', 'user_id', 'trade_no', 'plan_id', 'period', 'type', 'status', 'total_amount',
        'created_at', 'paid_at', 'commission_status', 'commission_balance', 'actual_commission_balance',
    ];

    public function index(Request $request)
    {
        $input = $request->validate([
            'trade_no' => ['nullable', 'string', 'max:36'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3,4'],
            'email' => ['nullable', 'string', 'max:254'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
        ]);
        $orders = Order::query()->withExists('commission_log')->orderByDesc('id');
        if (isset($input['email']) && $input['email'] !== '') {
            $orders->whereIn('user_id', User::query()->select('id')->whereRaw("email LIKE ? ESCAPE '!'", [
                '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['email']) . '%',
            ]));
        }
        foreach (['trade_no', 'status'] as $field) {
            if (isset($input[$field]) && $input[$field] !== '') {
                $orders->where($field, $input[$field]);
            }
        }

        $page = $orders->paginate(100, ['*'], 'page', (int) ($input['page'] ?? 1))->appends($input);
        $emails = User::query()->whereIn('id', $page->getCollection()->pluck('user_id')->unique())->pluck('email', 'id');
        $page->getCollection()->transform(function (Order $order) use ($emails) {
            $referenced = $this->isReferenced($order);
            $preserveReason = $this->deleteReason($order, true, $referenced);
            $clearReason = $this->deleteReason($order, false, $referenced);
            $editReason = $this->editReason($order);
            return array_merge($order->only(self::DISPLAY_FIELDS), [
                'user_email' => $emails[$order->user_id] ?? null,
                'commission_log_exists' => (bool) $order->commission_log_exists,
                'can_edit' => $editReason === null,
                'edit_reason' => $editReason,
                'can_delete' => $preserveReason === null || $clearReason === null,
                'reason' => $preserveReason === null || $clearReason === null ? null : $preserveReason,
                'can_delete_preserve_commission' => $preserveReason === null,
                'delete_preserve_reason' => $preserveReason,
                'can_delete_clear_commission' => $clearReason === null,
                'delete_clear_reason' => $clearReason,
            ]);
        });
        return $page;
    }

    public function update(Request $request, string $id)
    {
        $input = $request->validate([
            'total_amount' => $this->centsRules(),
            'original_amount' => $this->centsRules(),
            'original_status' => ['sometimes', 'integer', 'in:0,1,2,3,4'],
        ]);

        return DB::transaction(function () use ($id, $input) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $this->checkOriginal($order, $input);
            abort_if(($reason = $this->editReason($order)) !== null, 409, $reason ?? '');
            $order->total_amount = (int) $input['total_amount'];
            $order->save();
            return response()->json(['data' => $order->only(self::DISPLAY_FIELDS)]);
        }, 3);
    }

    public function destroy(Request $request, string $id)
    {
        $input = $request->validate([
            'preserve_commission' => ['required', function ($attribute, $value, $fail) {
                if (!is_bool($value)) {
                    $fail('preserve_commission 必须为 JSON boolean（true 或 false）');
                }
            }],
            'original_amount' => $this->centsRules(),
            'original_status' => ['required', 'integer', 'in:0,1,2,3,4'],
        ]);

        return DB::transaction(function () use ($id, $input) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $this->checkOriginal($order, $input);
            $reason = $this->deleteReason($order, $input['preserve_commission'], $this->isReferenced($order));
            abort_if($reason !== null, 409, $reason ?? '');

            $cleared = $input['preserve_commission'] ? [] : $this->clearCommissionLogs([$order->trade_no]);
            $this->deleteWithAudit($order, $input['preserve_commission'], $cleared[$order->trade_no] ?? null);

            return response()->json([
                'data' => true,
                'message' => $input['preserve_commission']
                    ? '订单已真实删除；已发放佣金日志和用户余额原样保留。'
                    : '订单已真实删除；已删除所有相关用户佣金发放记录并同步统计，不扣减用户已入账余额。',
            ]);
        }, 3);
    }

    public function batchDestroy(Request $request)
    {
        $input = $request->validate([
            'preserve_commission' => ['required', function ($attribute, $value, $fail) {
                if (!is_bool($value)) {
                    $fail('preserve_commission 必须为 JSON boolean（true 或 false）');
                }
            }],
            'orders' => ['required', 'array', 'min:1', 'max:100'],
            'orders.*' => ['required', 'array'],
            'orders.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'orders.*.original_amount' => $this->centsRules(),
            'orders.*.original_status' => ['required', 'integer', 'in:0,1,2,3,4'],
        ]);

        return DB::transaction(function () use ($input) {
            $originals = collect($input['orders'])->keyBy('id');
            $orders = Order::query()->whereIn('id', $originals->keys())->orderBy('id')->lockForUpdate()->get();
            foreach ($originals as $id => $original) {
                abort_unless($orders->contains('id', $id), 404, '订单 ID ' . $id . ' 不存在');
            }
            foreach ($orders as $order) {
                $this->checkOriginal($order, $originals[$order->id]);
                $reason = $this->deleteReason($order, $input['preserve_commission'], $this->isReferenced($order));
                abort_if($reason !== null, 409, '订单 ' . $order->trade_no . '：' . $reason);
            }
            $cleared = $input['preserve_commission'] ? [] : $this->clearCommissionLogs($orders->pluck('trade_no')->all());
            foreach ($orders as $order) {
                $this->deleteWithAudit($order, $input['preserve_commission'], $cleared[$order->trade_no] ?? null);
            }
            return response()->json([
                'data' => ['deleted_count' => $orders->count()],
                'message' => $input['preserve_commission']
                    ? '订单已批量真实删除；已发放佣金日志和用户余额原样保留。'
                    : '订单已批量真实删除；已删除所有相关用户佣金发放记录并同步统计，不扣减用户已入账余额。',
            ]);
        }, 3);
    }

    private const COMMISSION_FIELDS = ['id', 'invite_user_id', 'user_id', 'trade_no', 'order_amount', 'get_amount', 'created_at', 'updated_at'];

    public function commissions(Request $request)
    {
        $input = $request->validate([
            'email' => ['nullable', 'string', 'max:254'],
            'trade_no' => ['nullable', 'string', 'max:36'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
        ]);
        $query = CommissionLog::query()->select(self::COMMISSION_FIELDS)->orderByDesc('id');
        if (isset($input['email']) && $input['email'] !== '') {
            $query->whereIn('invite_user_id', User::query()->select('id')->whereRaw("email LIKE ? ESCAPE '!'", [
                '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['email']) . '%',
            ]));
        }
        if (isset($input['trade_no']) && $input['trade_no'] !== '') {
            $query->where('trade_no', $input['trade_no']);
        }
        $page = $query->paginate(100, ['*'], 'page', (int) ($input['page'] ?? 1))->appends($input);
        $logs = $page->getCollection();
        $emails = User::query()->whereIn('id', $logs->pluck('invite_user_id')->merge($logs->pluck('user_id'))->unique())->pluck('email', 'id');
        $paying = Order::query()->whereIn('trade_no', $logs->pluck('trade_no'))->where('commission_status', 1)->pluck('trade_no');
        $logs->transform(fn ($log) => array_merge($log->only(self::COMMISSION_FIELDS), [
            'invite_user_email' => $emails[$log->invite_user_id] ?? null,
            'user_email' => $emails[$log->user_id] ?? null,
            'can_delete' => !$paying->contains($log->trade_no),
        ]));
        return $page;
    }

    public function destroyCommission(Request $request, string $id)
    {
        $request->merge(['logs' => [array_merge($request->except('logs'), ['id' => $id])]]);
        return $this->batchDestroyCommissions($request);
    }

    public function batchDestroyCommissions(Request $request)
    {
        $integer = ['bail', 'required', 'regex:/\A[0-9]+\z/', 'integer', 'between:1,2147483647'];
        $input = $request->validate([
            'confirmation' => ['required', 'in:确认删除'],
            'logs' => ['required', 'array', 'min:1', 'max:100'],
            'logs.*' => ['required', 'array'],
            'logs.*.id' => array_merge($integer, ['distinct']),
            'logs.*.trade_no' => ['required', 'string', 'max:36'],
            'logs.*.invite_user_id' => $integer,
            'logs.*.user_id' => $integer,
            'logs.*.order_amount' => $this->centsRules(),
            'logs.*.get_amount' => $this->centsRules(),
            'logs.*.created_at' => ['required', 'integer', 'min:0'],
            'logs.*.updated_at' => ['required', 'integer', 'min:0'],
        ]);
        return DB::transaction(function () use ($input) {
            $originals = collect($input['logs'])->keyBy('id');
            // 与订单删除保持一致，依次锁定订单、佣金日志和日报。
            $orders = Order::query()->whereIn('trade_no', $originals->pluck('trade_no')->unique())
                ->orderBy('id')->lockForUpdate()->get();
            abort_if($orders->contains(fn ($order) => (int) $order->commission_status === 1), 409, '关联订单佣金发放中，请完成结算后重试');
            $logs = CommissionLog::query()->whereIn('id', $originals->keys())->orderBy('id')->lockForUpdate()->get();
            abort_unless($logs->count() === $originals->count(), 404, '部分佣金记录不存在，请刷新；整批未删除');
            foreach ($logs as $log) {
                foreach (array_diff(self::COMMISSION_FIELDS, ['id']) as $field) {
                    abort_if((string) $log->$field !== (string) $originals[$log->id][$field], 409, '佣金记录原值已变化，请刷新；整批未删除');
                }
            }
            $this->clearLockedCommissionLogs($logs);
            foreach ($logs as $log) {
                Log::info('OrderManager commission log permanently deleted', [
                    'operator_id' => Auth::guard('sanctum')->id(),
                    'commission_log' => $log->only(self::COMMISSION_FIELDS),
                ]);
            }
            return response()->json(['data' => ['deleted_count' => $logs->count()],
                'message' => '佣金记录已永久删除，统计已同步；订单、余额及订单结算状态保持原样。']);
        }, 3);
    }

    private function clearCommissionLogs(array $tradeNos): array
    {
        $logs = CommissionLog::query()->whereIn('trade_no', $tradeNos)->orderBy('id')->lockForUpdate()->get();
        return $this->clearLockedCommissionLogs($logs);
    }

    private function clearLockedCommissionLogs(\Illuminate\Support\Collection $logs): array
    {
        $days = $logs->map(fn ($log) => strtotime(date('Y-m-d', $log->created_at)))->unique()->sort()->values();
        $stats = Stat::query()->where('record_type', 'd')->whereIn('record_at', $days)
            ->orderBy('record_at')->orderBy('id')->lockForUpdate()->get();
        $cleared = [];
        foreach ($logs->groupBy('trade_no') as $tradeNo => $entries) {
            $cleared[$tradeNo] = ['count' => $entries->count(), 'total' => (int) $entries->sum('get_amount')];
        }
        CommissionLog::query()->whereIn('id', $logs->pluck('id'))->delete();
        foreach ($stats as $stat) {
            $remaining = CommissionLog::query()->where('created_at', '>=', $stat->record_at)
                ->where('created_at', '<', strtotime('+1 day', $stat->record_at))
                ->selectRaw('COUNT(*) as commission_count, COALESCE(SUM(get_amount), 0) as commission_total')
                ->lockForUpdate()->first();
            DB::table($stat->getTable())->where('id', $stat->id)->update([
                'commission_count' => (int) $remaining->commission_count,
                'commission_total' => (int) $remaining->commission_total,
            ]);
        }
        return $cleared;
    }

    private function deleteWithAudit(Order $order, bool $preserve, ?array $cleared = null): void
    {
        $snapshot = $order->only(array_merge(self::DISPLAY_FIELDS, [
            'invite_user_id', 'surplus_amount', 'surplus_credit', 'refund_amount', 'surplus_order_ids',
        ]));
        $snapshot['commission_log_exists'] = $preserve ? $order->commission_log()->exists() : ($cleared['count'] ?? 0) > 0;
        $order->delete();
        Log::info('OrderManager order permanently deleted', array_merge([
            'operator_id' => Auth::guard('sanctum')->id(),
            'preserve_commission' => $preserve,
            'order' => $snapshot,
        ], $preserve ? [] : [
            'deleted_commission_log_count' => $cleared['count'] ?? 0,
            'deleted_commission_log_total' => $cleared['total'] ?? 0,
        ]));
    }

    private function centsRules(): array
    {
        return ['bail', 'required', 'regex:/\A[0-9]+\z/', 'integer', 'between:0,2147483647'];
    }

    private function checkOriginal(Order $order, array $input): void
    {
        abort_if((int) $order->total_amount !== (int) $input['original_amount']
            || (isset($input['original_status']) && (int) $order->status !== (int) $input['original_status']),
            409, '订单 ' . $order->trade_no . ' 金额或状态已变化，请刷新后重试');
    }

    private function isReferenced(Order $order): bool
    {
        return Order::where('id', '!=', $order->id)->where(function ($query) use ($order) {
            $query->whereJsonContains('surplus_order_ids', (int) $order->id)
                ->orWhereJsonContains('surplus_order_ids', (string) $order->id);
        })->exists();
    }

    private function deleteReason(Order $order, bool $preserve, bool $referenced): ?string
    {
        if (!in_array((int) $order->status, [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED], true)) {
            return '仅可真实删除已取消或已完成订单；待支付、开通中及已折抵订单不可删除';
        }
        if ($order->surplus_amount || $order->surplus_credit || $order->refund_amount || $order->surplus_order_ids) {
            return '订单存在退款或折抵财务关系，不可删除';
        }
        if ($referenced) {
            return '其他订单的 surplus_order_ids 引用了此订单，不可删除';
        }
        $commissionStatus = (int) $order->commission_status;
        if ($commissionStatus === 1) {
            return '佣金发放中，请先完成结算；不可硬删或猜测扣减余额';
        }
        if ((int) $order->status === Order::STATUS_COMPLETED && $commissionStatus === 0 && $order->invite_user_id !== null) {
            return '已完成订单存在自动佣金结算推进风险，请先结算佣金后再删除';
        }
        if ($preserve) {
            if ((int) $order->commission_balance > 0 && $commissionStatus === 0) {
                return '存在待发佣金，请先结算佣金，再选择保留佣金删除';
            }
        } else {
            if ((int) $order->status === Order::STATUS_COMPLETED && $commissionStatus === 0 && (int) $order->commission_balance > 0) {
                return '已完成订单存在待发佣金，请先结算，避免自动结算竞态';
            }
        }
        return null;
    }

    private function editReason(Order $order): ?string
    {
        if ((int) $order->status !== Order::STATUS_PENDING || $this->hasFinancialLinks($order)) {
            return '仅可修改未选择支付渠道且无抵扣或结算关联的待支付订单';
        }
        return null;
    }

    private function hasFinancialLinks(Order $order): bool
    {
        return $order->payment_id !== null || $order->paid_at !== null || $order->callback_no !== null
            || $order->coupon_id !== null || $order->handling_amount || $order->discount_amount
            || $order->balance_amount || $order->surplus_amount || $order->surplus_credit
            || $order->surplus_order_ids || $order->refund_amount || $order->commission_status
            || $order->commission_balance || $order->actual_commission_balance
            || ($order->getAttribute('commission_log_exists') ?? $order->commission_log()->exists());
    }
}
