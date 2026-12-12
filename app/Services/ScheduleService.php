<?php

declare(strict_types=1);

namespace App\Services;

use DateInterval;
use DateTime;

final class ScheduleService
{
    public static function slots(): array
    {
        $hours = SettingService::hours();
        $tz = new \DateTimeZone((string) config('app.timezone', 'Africa/Johannesburg'));
        $now = new DateTime('now', $tz);
        $slots = [['value' => 'ASAP', 'label' => 'As soon as possible']];
        $map = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        for ($day = 0; $day < 2; $day++) {
            $date = (clone $now)->add(new DateInterval('P' . $day . 'D'));
            $key = $map[(int) $date->format('w')];
            $window = $hours[$key] ?? null;
            if (!is_array($window) || count($window) < 2) {
                continue;
            }
            [$open, $close] = $window;
            $cursor = DateTime::createFromFormat('Y-m-d H:i', $date->format('Y-m-d') . ' ' . $open, $tz);
            $end = DateTime::createFromFormat('Y-m-d H:i', $date->format('Y-m-d') . ' ' . $close, $tz);
            if (!$cursor || !$end) {
                continue;
            }
            while ($cursor < $end) {
                if ($cursor > $now) {
                    $label = ($day === 0 ? 'Today' : 'Tomorrow') . ', ' . $cursor->format('g:i A');
                    $slots[] = ['value' => $cursor->format('Y-m-d H:i'), 'label' => $label];
                }
                $cursor->add(new DateInterval('PT30M'));
            }
        }
        return $slots;
    }

    public static function isAllowed(string $value): bool
    {
        foreach (self::slots() as $slot) {
            if ($slot['value'] === $value) {
                return true;
            }
        }
        return false;
    }
}
