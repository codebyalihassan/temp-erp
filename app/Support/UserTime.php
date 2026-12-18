<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

/**
 * Turns storage-zone instants (America/Chicago) into the logged-in user's
 * display zone when a clock time is printed. Date-only values and database
 * writes stay in the storage zone.
 */
class UserTime
{
    private const STORAGE_FORMATS = [
        'Y-m-d H:i:s',
        'Y-m-d H:i:s.u',
        'Y-m-d H:i:s.v',
        'Y-m-d',
        'Y-m',
        'H:i:s',
        'H:i',
        'd',
        'm',
        'Y',
    ];

    /**
     * Carbon rawFormat hook. Null means "print the original value".
     */
    public static function formatInstant(DateTimeInterface $date, string $format): ?string
    {
        $allowStorageFormat = in_array($format, self::STORAGE_FORMATS, true) && self::calledFromToString();

        return self::render($date, $format, $allowStorageFormat);
    }

    private static function render(DateTimeInterface $date, string $format, bool $allowStorageFormat): ?string
    {
        $display = self::displayTimezone();
        $storage = self::storageTimezone();
        if ($display === null || $display === $storage) {
            return null;
        }
        if (str_contains($format, '\\T')) {
            return null;
        }
        if (!self::showsClock($format)) {
            return null;
        }
        if (in_array($format, self::STORAGE_FORMATS, true) && !$allowStorageFormat) {
            return null;
        }

        $tzName = $date->getTimezone() ? $date->getTimezone()->getName() : $storage;
        if ($tzName !== $storage) {
            return null;
        }

        try {
            return DateTimeImmutable::createFromInterface($date)
                ->setTimezone(new DateTimeZone($display))
                ->format($format);
        } catch (Throwable $e) {
            return null;
        }
    }

    private static function showsClock(string $format): bool
    {
        $stripped = preg_replace('/\\\\./', '', $format) ?? $format;

        return (bool) preg_match('/[aAgGhHisuv]/', $stripped);
    }

    private static function calledFromToString(): bool
    {
        $fromToString = false;

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12) as $frame) {
            $function = $frame['function'] ?? '';
            $class = $frame['class'] ?? '';

            // Parsing a Carbon back into an instant must see the storage wall time.
            if (in_array($function, ['strtotime', 'date', 'gmdate'], true)) {
                return false;
            }
            if (in_array($class, ['DateTime', 'DateTimeImmutable', 'DateTimeZone'], true)) {
                return false;
            }
            if ($function === '__toString') {
                $fromToString = true;
            }
        }

        return $fromToString;
    }

    private static bool $resolvingUser = false;

    private static function displayTimezone(): ?string
    {
        if (function_exists('config')) {
            $display = config('app.display_timezone');
            if (is_string($display) && $display !== '') {
                return $display;
            }
        }

        if (self::$resolvingUser || !function_exists('auth') || !auth()->check()) {
            return null;
        }

        $user = auth()->user();
        if (!$user || !method_exists($user, 'displayTimezone')) {
            return null;
        }

        self::$resolvingUser = true;
        try {
            $display = $user->displayTimezone();
        } finally {
            self::$resolvingUser = false;
        }

        if (function_exists('config') && is_string($display) && $display !== '') {
            config(['app.display_timezone' => $display]);
        }

        return is_string($display) && $display !== '' ? $display : null;
    }

    private static function storageTimezone(): string
    {
        $storage = function_exists('config') ? config('app.timezone', 'America/Chicago') : 'America/Chicago';

        return is_string($storage) && $storage !== '' ? $storage : 'America/Chicago';
    }
}
