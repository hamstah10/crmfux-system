<?php

namespace App\Dto\Analytics;

class DateRangeDto
{
    public function __construct(
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        public readonly string $label = '',
    ) {}

    public static function thisMonth(\DateTimeZone $tz = null): self
    {
        $tz = $tz ?? new \DateTimeZone('UTC');
        return new self(
            new \DateTimeImmutable('first day of this month 00:00:00', $tz),
            new \DateTimeImmutable('last day of this month 23:59:59', $tz),
            'Diesen Monat',
        );
    }

    public static function fromRequest(?string $from, ?string $to, string $timezone = 'UTC'): self
    {
        $tz = new \DateTimeZone($timezone);
        try {
            $f = $from ? new \DateTimeImmutable($from . ' 00:00:00', $tz) : new \DateTimeImmutable('first day of this month 00:00:00', $tz);
            $t = $to   ? new \DateTimeImmutable($to   . ' 23:59:59', $tz) : new \DateTimeImmutable('last day of this month 23:59:59', $tz);
        } catch (\Exception) {
            $f = new \DateTimeImmutable('first day of this month 00:00:00', $tz);
            $t = new \DateTimeImmutable('last day of this month 23:59:59', $tz);
        }
        return new self($f, $t, $f->format('d.m.Y') . ' – ' . $t->format('d.m.Y'));
    }

    public static function preset(string $preset, string $timezone = 'UTC'): self
    {
        $tz = new \DateTimeZone($timezone);
        return match ($preset) {
            'today'        => new self(new \DateTimeImmutable('today 00:00:00', $tz), new \DateTimeImmutable('today 23:59:59', $tz), 'Heute'),
            'yesterday'    => new self(new \DateTimeImmutable('yesterday 00:00:00', $tz), new \DateTimeImmutable('yesterday 23:59:59', $tz), 'Gestern'),
            'this_week'    => new self(new \DateTimeImmutable('monday this week 00:00:00', $tz), new \DateTimeImmutable('sunday this week 23:59:59', $tz), 'Diese Woche'),
            'last_7_days'  => new self(new \DateTimeImmutable('-6 days 00:00:00', $tz), new \DateTimeImmutable('today 23:59:59', $tz), 'Letzte 7 Tage'),
            'last_month'   => new self(new \DateTimeImmutable('first day of last month 00:00:00', $tz), new \DateTimeImmutable('last day of last month 23:59:59', $tz), 'Letzter Monat'),
            'this_year'    => new self(new \DateTimeImmutable('first day of January this year 00:00:00', $tz), new \DateTimeImmutable('last day of December this year 23:59:59', $tz), 'Dieses Jahr'),
            default        => self::thisMonth($tz),
        };
    }
}
