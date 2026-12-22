<?php

namespace Plugin\AdminInsights\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

final class TimeRange
{
    public const INTERVALS = ['hour', 'day', 'week', 'month'];
    public const MAX_HOURLY_BUCKETS = 2000;

    public readonly int $start;
    public readonly int $end;
    public readonly array $buckets;
    private readonly DateTimeZone $timezone;

    public function __construct(
        string $start,
        string $end,
        public readonly string $interval,
        string|DateTimeZone $timezone,
    ) {
        $this->timezone = is_string($timezone) ? new DateTimeZone($timezone) : $timezone;
        if (!in_array($interval, self::INTERVALS, true)) {
            throw ValidationException::withMessages(['interval' => '请选择 hour、day、week 或 month。']);
        }
        $this->start = $this->parse($start, 'start');
        $this->end = $this->parse($end, 'end');
        if ($this->end <= $this->start) {
            throw ValidationException::withMessages(['end' => '结束时间必须晚于开始时间，且区间须包含至少一个整秒。']);
        }
        $this->buckets = $this->makeBuckets();
    }

    public function timezone(): string
    {
        return $this->timezone->getName();
    }

    public function iso(int $timestamp): string
    {
        return $this->local($timestamp)->format(DATE_ATOM);
    }

    private function parse(string $value, string $field): int
    {
        $valid = preg_match(
            '/\A(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2})(?:[.,](\d+))?)?(Z|[+-]\d{2}(?::?\d{2})?)?\z/i',
            $value,
            $parts,
            PREG_UNMATCHED_AS_NULL,
        );
        if (!$valid || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            || (int) $parts[4] > 23 || (int) $parts[5] > 59 || (int) $parts[6] > 59) {
            throw ValidationException::withMessages([$field => '请输入有效的 ISO 8601 或本地日期时间。']);
        }

        $wall = new DateTimeImmutable(sprintf('%s-%s-%sT%s:%s:%02dZ', $parts[1], $parts[2], $parts[3], $parts[4], $parts[5], (int) $parts[6]));
        $stamp = $wall->getTimestamp();
        $offset = $parts[8];
        if ($offset === null) {
            if ($parts[7] !== null) {
                throw ValidationException::withMessages([$field => '本地时间仅支持分钟或整秒，或者请显式提供时区偏移。']);
            }
            $matches = $this->wallTimes($stamp, $this->transitions($stamp - 172800, $stamp + 172800));
            if (!$matches) {
                throw ValidationException::withMessages([$field => '该本地时间在配置时区中不存在。']);
            }
            return min($matches);
        }
        if (strtoupper($offset) !== 'Z') {
            $digits = str_replace(':', '', substr($offset, 1));
            $hour = (int) substr($digits, 0, 2);
            $minute = (int) substr($digits, 2);
            if ($hour > 23 || $minute > 59) {
                throw ValidationException::withMessages([$field => '时区偏移无效。']);
            }
            $stamp -= ($offset[0] === '-' ? -1 : 1) * ($hour * 3600 + $minute * 60);
        }
        // With integer sample timestamps, ceil both ends preserves [start, end) membership.
        return $stamp + (trim($parts[7] ?? '', '0') !== '' ? 1 : 0);
    }

    private function makeBuckets(): array
    {
        $transitions = $this->transitions($this->start - 40 * 86400, $this->end + 2 * 86400);
        $wall = new DateTimeImmutable('@' . $this->wallTimestamp($this->start - 172800));
        $stop = $this->wallTimestamp($this->end + 172800);
        [$wall, $step] = match ($this->interval) {
            'hour' => [$wall->setTime((int) $wall->format('H'), 0), '+1 hour'],
            'day' => [$wall->setTime(0, 0), '+1 day'],
            'week' => [$wall->modify('monday this week')->setTime(0, 0), '+1 week'],
            'month' => [$wall->modify('first day of this month')->setTime(0, 0), '+1 month'],
        };
        $edges = [];
        $interiorEdges = 0;
        $limit = $this->interval === 'hour' ? self::MAX_HOURLY_BUCKETS : PHP_INT_MAX;
        $addEdge = function (int $edge) use (&$edges, &$interiorEdges, $limit): void {
            if (!isset($edges[$edge]) && $edge > $this->start && ++$interiorEdges >= $limit) {
                throw ValidationException::withMessages(['interval' => '小时粒度最多 ' . self::MAX_HOURLY_BUCKETS . ' 个分桶（约 83 天），请缩短区间或改用更粗的粒度。']);
            }
            $edges[$edge] = true;
        };
        for (; $wall->getTimestamp() <= $stop; $wall = $wall->modify($step)) {
            $stamp = $wall->getTimestamp();
            $matches = $this->wallTimes($stamp, $transitions);
            if ($this->interval !== 'hour') {
                // A nonexistent midnight starts at the first instant after the clock skips it.
                $matches = $matches ? [min($matches)] : [$this->afterGap($stamp, $transitions)];
            }
            foreach ($matches as $edge) {
                if ($edge !== null && $edge < $this->end) {
                    $addEdge($edge);
                }
            }
        }
        if ($this->interval === 'hour') {
            for ($i = 1; $i < count($transitions); ++$i) {
                if ($transitions[$i]['offset'] !== $transitions[$i - 1]['offset'] && $transitions[$i]['ts'] < $this->end) {
                    $addEdge($transitions[$i]['ts']);
                }
            }
        }
        $edges[$this->end] = true;
        $boundaries = array_keys($edges);
        sort($boundaries, SORT_NUMERIC);

        $labelFormat = match ($this->interval) {
            'hour' => 'Y-m-d H:i P',
            'month' => 'Y-m',
            default => 'Y-m-d',
        };
        $buckets = [];
        for ($i = 1; $i < count($boundaries); ++$i) {
            if ($boundaries[$i] <= $this->start) {
                continue;
            }
            $buckets[] = [
                'start' => max($this->start, $boundaries[$i - 1]),
                'end' => $boundaries[$i],
                'label' => $this->local($boundaries[$i - 1])->format($labelFormat),
            ];
            if (count($buckets) > $limit) {
                throw ValidationException::withMessages(['interval' => '小时粒度最多 ' . self::MAX_HOURLY_BUCKETS . ' 个分桶（约 83 天），请缩短区间或改用更粗的粒度。']);
            }
        }
        return $buckets;
    }

    private function wallTimestamp(int $timestamp): int
    {
        return $timestamp + $this->local($timestamp)->getOffset();
    }

    private function local(int $timestamp): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . $timestamp))->setTimezone($this->timezone);
    }

    private function transitions(int $from, int $to): array
    {
        return $this->timezone->getTransitions($from, $to) ?: [['ts' => $from, 'offset' => $this->local($from)->getOffset()]];
    }

    private function wallTimes(int $wall, array $transitions): array
    {
        $matches = [];
        foreach ($transitions as $i => $transition) {
            $instant = $wall - $transition['offset'];
            if ($instant >= $transition['ts'] && $instant < ($transitions[$i + 1]['ts'] ?? PHP_INT_MAX)) {
                $matches[] = $instant;
            }
        }
        return $matches;
    }

    private function afterGap(int $wall, array $transitions): ?int
    {
        for ($i = 1; $i < count($transitions); ++$i) {
            $instant = $transitions[$i]['ts'];
            if ($wall >= $instant + $transitions[$i - 1]['offset'] && $wall < $instant + $transitions[$i]['offset']) {
                return $instant;
            }
        }
        return null;
    }
}
