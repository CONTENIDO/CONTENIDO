<?php

/**
 * This file contains polyfill functions for PHP.
 *
 * @since      CONTENIDO 4.10.2
 * @package    Core
 * @subpackage Backend
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

if (!function_exists('array_find')) {
    /**
     * Returns the first element satisfying a callback function
     *
     * @phpVersion < PHP 8.4
     * @link https://www.php.net/manual/en/function.array-find.php
     * @param array $array The array that should be searched.
     * @return callable $callback The callback function to call to check each element.
     */
    function array_find(array $array, callable $callback): mixed
    {
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }

        return null;
    }
}

if (!function_exists('array_find_key')) {
    /**
     * Returns the key of the first element satisfying a callback function.
     *
     * @phpVersion < PHP 8.4
     * @link https://www.php.net/manual/en/function.array-find-key.php
     * @param array $array The array that should be searched.
     * @param callable $callback The callback function to call to check each element.
     * @return string|int|null
     */
    function array_find_key(array $array, callable $callback): string|int|null
    {
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $key;
            }
        }

        return null;
    }
}

if (!function_exists('array_any')) {
    /**
     * Checks if at least one array element satisfies a callback function.
     *
     * @phpVersion < PHP 8.4
     * @link https://www.php.net/manual/en/function.array-any.php
     * @param array $array The array that should be searched.
     * @param callable $callback The callback function to call to check each element.
     */
    function array_any(array $array, callable $callback): bool
    {
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('array_all')) {
    /**
     * Checks if all array elements satisfy a callback function.
     *
     * @phpVersion < PHP 8.4
     * @link https://www.php.net/manual/en/function.array-all.php
     * @param array $array The array that should be searched.
     * @param callable $callback The callback function to call to check each element.
     */
    function array_all(array $array, callable $callback): bool
    {
        foreach ($array as $key => $value) {
            if (!$callback($value, $key)) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('array_is_list')) {
    /**
     * Checks whether a given array is a list.
     *
     * @phpVersion < PHP 8.1
     * @link https://www.php.net/manual/en/function.array-is-list.php
     */
    function array_is_list(array $array): bool
    {
        if ([] === $array || $array === array_values($array)) {
            return true;
        }

        $nextKey = -1;

        foreach ($array as $k => $v) {
            if ($k !== ++$nextKey) {
                return false;
            }
        }

        return true;
    }
}
