<?php

/*
 * This file is part of the Carbon package.
 *
 * (c) Brian Nesbitt <brian@nesbot.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Carbon\Exceptions;

use Exception;
use RuntimeException;

class PeriodFilterSafetyException extends RuntimeException
{
    /**
     * @var bool
     */
    private static $detectionEnabled = true;

    /**
     * Constructor.
     *
     * @param string          $disallowedFilter
     * @param int             $code
     * @param \Exception|null $previous
     */
    public function __construct($disallowedFilter, $code = 0, Exception $previous = null)
    {
        parent::__construct(
            "For safety reason, unserializing CarbonPeriod objects with $disallowedFilter is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow them, wrap the unserialization".
            ' into $result = PeriodFilterSafetyException::allow(function () use ($data) { return unserialize($data); })',
            $code,
            $previous
        );
    }

    /**
     * @return bool
     */
    public static function isDetectionEnabled()
    {
        return self::$detectionEnabled;
    }

    /**
     * Run the given action with the detection disabled.
     *
     * @param callable $action
     *
     * @return mixed
     */
    public static function allow($action)
    {
        $enabled = self::$detectionEnabled;
        self::$detectionEnabled = false;

        // No "finally" before PHP 5.5
        try {
            $result = call_user_func($action);
        } catch (\Exception $exception) {
            self::$detectionEnabled = $enabled;

            throw $exception;
        } catch (\Throwable $exception) {
            self::$detectionEnabled = $enabled;

            throw $exception;
        }

        self::$detectionEnabled = $enabled;

        return $result;
    }
}
