<?php

/**
 * This file contains the array utility class.
 *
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
 * Array helper class.
 *
 * @package    Core
 * @subpackage Util
 */
class cArray
{

    /**
     * Strip whitespaces (or other characters) from the beginning and end of each item in array.
     * Similar to trim() function.
     *
     * @param array $arr Array of strings that will be trimmed.
     * @param ?string $charList Optionally the stripped characters can also be specified using
     *         the $charList parameter. Simply list all characters that you want
     *         to be stripped. With .. you can specify a range of characters.
     * @return array Array of trimmed strings.
     */
    public static function trim(array $arr, ?string $charList = NULL): array
    {
        foreach ($arr as $key => $value) {
            $arr[$key] = isset($charList) ? trim($value, $charList) : trim($value);
        }

        return $arr;
    }

    /**
     * Search for given value in given array and return key of its first occurrence.
     *
     * If value wasn't found at all false will be returned. If given array contains subarrays, these
     * will be searched too. If value is found in subarray the returned key is that of the subarray.
     *
     * Usually the values are tested for equality with the given $search. If the flag $partial is not
     * false values are tested to contain $search. Otherwise, if $strict equals true values are tested
     * for identity with $search. Otherwise, (which is the default) values are tested for equality.
     *
     * Be careful when searching by equality in arrays containing values that are no strings! The same
     * is true for searching by equality for values that are no strings. PHPs behaviour is quite weird
     * concerning comparison of different data types. E.g. '0' equals '0.0', 'foo' equals 0, 'foo'
     * equals 0.0, NULL equals '' and false equals '0'! When dealing with non strings consider using
     * the strict mode!
     *
     * Another caveat is when searching for an empty string when using the partial mode. This would lead
     * to an error and is considered a bug!
     *
     * @param array $arr Array to search
     * @param mixed $search Value to search for
     * @param bool $partial If values are tested to contain $search
     * @param bool $strict If values are tested for identity
     * @return mixed Key of the array containing the searched value or false
     * @todo There should be only one flag for $partial and $strict in order to
     *       avoid ambiguities (imagine $partial=true & $strict=true).
     */
    public static function searchRecursive(
        array $arr,
        mixed $search,
        bool $partial = false,
        bool $strict = false
    ): mixed {
        foreach ($arr as $key => $value) {
            if (is_array($value)) {
                $ret = static::searchRecursive($value, $search, $partial, $strict);
                if ($ret !== false) {
                    return $ret;
                }
            } else {
                if ($partial) {
                    // BUGFIX empty search
                    if (!cString::getStringLength($search)) {
                        return false;
                    }
                    // convert $search explicitly to string
                    // we do not want to use the ordinal value of $search
                    $found = cString::findFirstPos($value, cSecurity::toString($search)) !== false;
                } elseif ($strict) {
                    // search by identity
                    $found = $value === $search;
                } else {
                    // search by equality
                    $found = $value == $search;
                }
                if ($found) {
                    return $key;
                }
            }
        }

        return false;
    }

    /**
     * Sorts an array by changing the locale temporary to passed value.
     *
     * @param array $arr The array to sort
     * @param string $locale The locale to change before sorting, e.g. 'en_US' for English or 'de_DE' for German.
     *      If you pass a two-letter language code (e.g. 'en' for English or 'de' for German),
     *      the locale will be determined automatically.
     */
    public static function sortWithLocale(array $arr, string $locale): array
    {
        $locale = cI18nHelper::resolveLocale($locale);
        if ($locale === null) {
            return $arr;
        }

        $previousLocale = setlocale(LC_COLLATE, 0);
        if (setlocale(LC_COLLATE, $locale) === false) {
            $exception = new cInvalidArgumentException("Unsupported locale: $locale");
            $exception->log();
            return $arr;
        }

        try {
            asort($arr, SORT_LOCALE_STRING);
        } finally {
            if ($previousLocale !== false) {
                setlocale(LC_COLLATE, $previousLocale);
            }
        }

        return $arr;
    }

    /**
     * Very cool algorithm for sorting multi-dimensional arrays.
     *
     * Found at https://us2.php.net/manual/en/function.array-multisort.php
     *
     * Syntax:
     * <pre>
     * $new_array = cArray::csort($array [, 'col1' [, SORT_FLAG [,
     * SORT_FLAG]]]...);
     * </pre>
     *
     * Explanation:
     * - $array is the array you want to sort
     * - 'col1' is the name of the column you want to sort
     * - SORT_FLAGS are: SORT_ASC, SORT_DESC, SORT_REGULAR, SORT_NUMERIC, SORT_STRING
     *
     * You can repeat the 'col', FLAG, FLAG as often as you want. The highest priority is given
     * to the first - so the array is sorted by the last given column first, then the one before...
     *
     * Example:
     * <pre>
     * $array = cArray::csort($array, 'town', 'age', SORT_DESC, 'name');
     * </pre>
     *
     * @param mixed $array The array to sort
     * @param mixed ...$arguments Column names (string) and sort flags (int) alternating
     */
    public static function csort(mixed $array, ...$arguments): array
    {
        //$array = array_shift($arguments);

        if (!is_array($array) || empty($array)) {
            return $array;
        }

        $sortParams = [];
        foreach ($arguments as $arg) {
            if (is_string($arg)) {
                // Use array_column to extract the sorting values
                // and apply strtoupper for case-insensitive sorting as in your original
                $columnValues = array_column($array, $arg);
                $sortParams[] = array_map('strtoupper', $columnValues);
            } else {
                // Constants like SORT_DESC or SORT_NUMERIC go directly into the params
                $sortParams[] = $arg;
            }
        }

        // Add the original array as the last parameter so it gets reordered
        $sortParams[] = &$array;

        // Use the splat operator (...) to unpack the array as function arguments
        array_multisort(...$sortParams);

        return $array;
    }

    /**
     * Ensures that the provided array has the key, sets it by using the value.
     */
    public static function initializeKey(mixed &$array, string|int $key, mixed $default = ''): bool
    {
        if (!is_array($array)) {
            if (isset($array)) {
                return false;
            }
            $array = [];
        }

        if (!array_key_exists($key, $array)) {
            $array[$key] = $default;
        }
        return true;
    }

    /**
     * Get the first key of the given array without affecting the internal array pointer.
     *
     * @since CONTENIDO 4.10.2
     */
    public static function getFirstKey(array $array): int|string|null
    {
        return array_key_first($array);
    }

    /**
     * Get the last key of an array.
     *
     * @since CONTENIDO 4.10.2
     */
    public static function getLastKey(array $array): int|string|null
    {
        return array_key_last($array);
    }

}
