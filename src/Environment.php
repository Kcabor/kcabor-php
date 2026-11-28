<?php

declare(strict_types=1);

namespace Kcabor;

/**
 * Test or live, read from a key or token prefix: kc_test_... / kc_live_...
 */
final class Environment
{
    public const TEST = 'test';

    public const LIVE = 'live';

    public static function fromKey(string $keyOrToken): string
    {
        if (str_starts_with($keyOrToken, 'kc_live_')) {
            return self::LIVE;
        }

        if (str_starts_with($keyOrToken, 'kc_test_')) {
            return self::TEST;
        }

        throw new \InvalidArgumentException('Not a Kcabor key or token (expected kc_test_... or kc_live_...).');
    }
}
