<?php

namespace Moothold\Core;

final class CronStatus
{
    public static function file(): string
    {
        return __DIR__.'/../../storage/worker_last_run.txt';
    }

    public static function touch(): void
    {
        @file_put_contents(self::file(), (string) time());
    }

    public static function lastRun(): int
    {
        $file = self::file();
        if (!file_exists($file)) {
            return 0;
        }
        $content = @file_get_contents($file);
        if ($content === false || !is_numeric($content)) {
            return 0;
        }
        return (int) $content;
    }

    public static function isStale(int $maxSeconds = 86400): bool
    {
        $lastRun = self::lastRun();
        if ($lastRun === 0) {
            return true;
        }
        return (time() - $lastRun) > $maxSeconds;
    }

    public static function cronLine(): string
    {
        return '* * * * * php '.realpath(__DIR__.'/../..').'/bin/moothold worker once';
    }
}