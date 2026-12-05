<?php

namespace App\Services;

final class TicketPass
{
    private const PREFIX = 'TIKETIN:1:';

    public static function encode(string $token): string
    {
        return self::PREFIX . $token;
    }

    public static function read(string $input): ?string
    {
        if (preg_match('/\A(?:TIKETIN:1:)?([a-f0-9]{64})\z/i', $input, $parts)) {
            return strtolower($parts[1]);
        }
        if (preg_match('/\AET-[a-f0-9]{16}\z/i', $input)) {
            return strtoupper($input);
        }
        return null;
    }
}
