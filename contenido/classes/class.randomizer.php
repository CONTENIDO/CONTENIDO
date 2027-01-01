<?php

/**
 * This file contains the randomizer utility class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Util
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Randomizer helper class.
 * Implements similar functions like the build in `Random\Randomizer` since PHP 8.2.
 *
 * @package    Core
 * @subpackage Util
 */
class cRandomizer
{
    /**
     * Generates a random hexadecimal string with the given character length.
     *
     * @throws cInvalidArgumentException|cException
     */
    public static function getBytes(int $length = 32): string
    {
        if ($length < 1) {
            throw new cInvalidArgumentException('Length must be at least 1.');
        }

        $byteLength = intdiv($length, 2) + ($length % 2);

        try {
            return substr(bin2hex(random_bytes($byteLength)), 0, $length);
        } catch (Exception $e) {
            // `\Random\RandomException` is available as of PHP 8.2, catch `Exception` and throw a custom exception.
            throw new cException('Secure random bytes generation failed.', 0, $e);
        }
    }

    /**
     * Generates a random string of the given length using the supplied character set.
     *
     * @param string $string Characters to use.
     *      Use ASCII character sets only, multibyte charactes could produce invalid UTF-8!
     * @throws cInvalidArgumentException|cException
     */
    public static function getBytesFromString(
        string $string = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
        int $length = 32
    ): string {
        if ($length < 1) {
            throw new cInvalidArgumentException('Length must be at least 1.');
        }

        $maxIndex = strlen($string) - 1;
        if ($maxIndex < 0) {
            throw new cInvalidArgumentException('Character set cannot be empty.');
        }

        $result = '';
        for ($i = 0; $i < $length; $i++) {
            try {
                $result .= $string[random_int(0, $maxIndex)];
            } catch (Exception $e) {
                // `\Random\RandomException` is available as of PHP 8.2, catch `Exception` and throw a custom exception.
                throw new cException('Secure random int generation failed.', 0, $e);
            }
        }

        return $result;
    }

    /**
     * Generates a random integer within the given range.
     *
     * @throws cInvalidArgumentException|cException
     */
    public static function getInt(int $min = 0, int $max = PHP_INT_MAX): int
    {
        if ($max < $min) {
            throw new cInvalidArgumentException(
                'Maximum must be greater than or equal to minimum.'
            );
        }

        try {
            return random_int($min, $max);
        } catch (Exception $e) {
            // `\Random\RandomException` is available as of PHP 8.2, catch `Exception` and throw a custom exception.
            throw new cException('Secure random int generation failed.', 0, $e);
        }
    }

    /**
     * Generates a random integer value.
     *
     * @throws cInvalidArgumentException|cException
     */
    public static function nextInt(): int
    {
        return self::getInt();
    }
}
