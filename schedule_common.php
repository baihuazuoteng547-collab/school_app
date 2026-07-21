<?php
// スケジュール・空き時間カレンダー共通処理

const SCHEDULE_BUSINESS_START = '09:00:00';
const SCHEDULE_BUSINESS_END   = '17:00:00';

const SCHEDULE_WEEKDAY_LABELS = ['日', '月', '火', '水', '木', '金', '土'];

/**
 * 指定した年月を含む、6週間分（42マス）のカレンダーグリッドを返す。
 */
function schedule_month_grid(int $year, int $month): array
{
    $firstOfMonth = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $startWeekday = (int)$firstOfMonth->format('w');
    $gridStart    = $firstOfMonth->sub(new DateInterval('P' . $startWeekday . 'D'));
    $today        = (new DateTimeImmutable())->format('Y-m-d');

    $days = [];

    for ($i = 0; $i < 42; $i++) {
        $date = $gridStart->add(new DateInterval('P' . $i . 'D'));

        $days[] = [
            'ymd'      => $date->format('Y-m-d'),
            'day'      => (int)$date->format('j'),
            'in_month' => (int)$date->format('n') === $month,
            'is_today' => $date->format('Y-m-d') === $today,
            'is_past'  => $date->format('Y-m-d') < $today,
        ];
    }

    return $days;
}

/**
 * 忙しい時間帯のリスト（['start'=>'H:i:s','end'=>'H:i:s']）から、
 * 営業時間内の空き時間を計算して返す。
 */
function schedule_free_windows(array $busyIntervals, string $dayStart = SCHEDULE_BUSINESS_START, string $dayEnd = SCHEDULE_BUSINESS_END): array
{
    usort($busyIntervals, fn($a, $b) => strcmp($a['start'], $b['start']));

    $merged = [];

    foreach ($busyIntervals as $interval) {
        $last = count($merged) - 1;

        if ($last >= 0 && $interval['start'] <= $merged[$last]['end']) {
            $merged[$last]['end'] = max($merged[$last]['end'], $interval['end']);
        } else {
            $merged[] = $interval;
        }
    }

    $free = [];
    $cursor = $dayStart;

    foreach ($merged as $busy) {
        if ($busy['start'] > $cursor) {
            $free[] = ['start' => $cursor, 'end' => $busy['start']];
        }
        if ($busy['end'] > $cursor) {
            $cursor = $busy['end'];
        }
    }

    if ($cursor < $dayEnd) {
        $free[] = ['start' => $cursor, 'end' => $dayEnd];
    }

    return $free;
}

function schedule_time_short(string $time): string
{
    return substr($time, 0, 5);
}
