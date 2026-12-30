<?php

/**
 * This file contains the I18N helper class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage I18N
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Internationalization (i18n) class.
 *
 * @package    Core
 * @subpackage I18N
 */
class cI18nHelper
{
    /**
     * Strips all unnecessary information from the $accept string.
     * Example: de,nl;q=0.7,en-us;q=0.3 would become an array with de,nl,en-us
     *
     * @param string $accept Comma separated list of languages to accept
     * @return array array with the short form of the accept languages
     */
    public static function stripAcceptLanguages(string $accept): array
    {
        $languages = explode(',', $accept);
        $shortLanguages = [];
        foreach ($languages as $value) {
            $components = explode(';', $value);
            $shortLanguages[] = $components[0];
        }

        return $shortLanguages;
    }


    /**
     * Tries to match the language given by $accept to one of the languages in the system.
     *
     * @param string $accept Language to accept
     * @return ?string The locale key for the given accept-string
     */
    public static function matchBrowserAccept(string $accept): ?string
    {
        $availableLanguages = i18nGetAvailableLanguages();

        // Try to match the whole accept string
        foreach ($availableLanguages as $key => $value) {
            // Two-character lowercase language codes (ISO 639-1 code), e.g. 'de', 'en'
            $isoCode = $value[3] ?? null;
            if ($accept == $isoCode) {
                return $key;
            }
        }

        // Whoops, we are still here. Let's match the stripped-down string. Example:
        // de-ch isn't in the list. Cut it down after the '-' to 'de' which should be in the list.
        $accept = cString::getPartOfString($accept, 0, 2);
        foreach ($availableLanguages as $key => $value) {
            // Two-character lowercase language codes (ISO 639-1 code), e.g. 'de', 'en'
            $isoCode = $value[3] ?? null;
            if ($accept == $isoCode) {
                return $key;
            }
        }

        // Whoops, still here? Seems that we didn't find any language. Return the default (german, yikes)
        return null;
    }

    /**
     * Returns the available_languages array to prevent globals.
     *
     * @return array All available languages
     */
    public static function getAvailableLanguages(): array
    {
        // Array notes:
        // - First field: Language
        // - Second field: Country
        // - Third field: ISO-Encoding
        // - Fourth field: Browser accept mapping
        // - Fifth field: SPAW language
        return [
            'ar_AA' => [
                'Arabic',
                'Arabic Countries',
                'ISO8859-6',
                'ar',
                'en',
            ],
            'be_BY' => [
                'Byelorussian',
                'Belarus',
                'ISO8859-5',
                'be',
                'en',
            ],
            'bg_BG' => [
                'Bulgarian',
                'Bulgaria',
                'ISO8859-5',
                'bg',
                'en',
            ],
            'cs_CZ' => [
                'Czech',
                'Czech Republic',
                'ISO8859-2',
                'cs',
                'cz',
            ],
            'da_DK' => [
                'Danish',
                'Denmark',
                'ISO8859-1',
                'da',
                'dk',
            ],
            'de_CH' => [
                'German',
                'Switzerland',
                'ISO8859-1',
                'de-ch',
                'de',
            ],
            'de_DE' => [
                'German',
                'Germany',
                'ISO8859-1',
                'de',
                'de',
            ],
            'el_GR' => [
                'Greek',
                'Greece',
                'ISO8859-7',
                'el',
                'en',
            ],
            'en_GB' => [
                'English',
                'Great Britain',
                'ISO8859-1',
                'en-gb',
                'en',
            ],
            'en_US' => [
                'English',
                'United States',
                'ISO8859-1',
                'en',
                'en',
            ],
            'es_ES' => [
                'Spanish',
                'Spain',
                'ISO8859-1',
                'es',
                'es',
            ],
            'fi_FI' => [
                'Finnish',
                'Finland',
                'ISO8859-1',
                'fi',
                'en',
            ],
            'fr_BE' => [
                'French',
                'Belgium',
                'ISO8859-1',
                'fr-be',
                'fr',
            ],
            'fr_CA' => [
                'French',
                'Canada',
                'ISO8859-1',
                'fr-ca',
                'fr',
            ],
            'fr_FR' => [
                'French',
                'France',
                'ISO8859-1',
                'fr',
                'fr',
            ],
            'fr_CH' => [
                'French',
                'Switzerland',
                'ISO8859-1',
                'fr-ch',
                'fr',
            ],
            'hr_HR' => [
                'Croatian',
                'Croatia',
                'ISO8859-2',
                'hr',
                'en',
            ],
            'hu_HU' => [
                'Hungarian',
                'Hungary',
                'ISO8859-2',
                'hu',
                'hu',
            ],
            'is_IS' => [
                'Icelandic',
                'Iceland',
                'ISO8859-1',
                'is',
                'en',
            ],
            'it_IT' => [
                'Italian',
                'Italy',
                'ISO8859-1',
                'it',
                'it',
            ],
            'iw_IL' => [
                'Hebrew',
                'Israel',
                'ISO8859-8',
                'he',
                'he',
            ],
            'nl_BE' => [
                'Dutch',
                'Belgium',
                'ISO8859-1',
                'nl-be',
                'nl',
            ],
            'nl_NL' => [
                'Dutch',
                'Netherlands',
                'ISO8859-1',
                'nl',
                'nl',
            ],
            'no_NO' => [
                'Norwegian',
                'Norway',
                'ISO8859-1',
                'no',
                'en',
            ],
            'pl_PL' => [
                'Polish',
                'Poland',
                'ISO8859-2',
                'pl',
                'en',
            ],
            'pt_BR' => [
                'Brazilian',
                'Brazil',
                'ISO8859-1',
                'pt-br',
                'br',
            ],
            'pt_PT' => [
                'Portuguese',
                'Portugal',
                'ISO8859-1',
                'pt',
                'en',
            ],
            'ro_RO' => [
                'Romanian',
                'Romania',
                'ISO8859-2',
                'ro',
                'en',
            ],
            'ru_RU' => [
                'Russian',
                'Russia',
                'ISO8859-5',
                'ru',
                'ru',
            ],
            'sh_SP' => [
                'Serbian Latin',
                'Yugoslavia',
                'ISO8859-2',
                'sr',
                'en',
            ],
            'sl_SI' => [
                'Slovene',
                'Slovenia',
                'ISO8859-2',
                'sl',
                'en',
            ],
            'sk_SK' => [
                'Slovak',
                'Slovakia',
                'ISO8859-2',
                'sk',
                'en',
            ],
            'sq_AL' => [
                'Albanian',
                'Albania',
                'ISO8859-1',
                'sq',
                'en',
            ],
            'sr_SP' => [
                'Serbian Cyrillic',
                'Yugoslavia',
                'ISO8859-5',
                'sr-cy',
                'en',
            ],
            'sv_SE' => [
                'Swedish',
                'Sweden',
                'ISO8859-1',
                'sv',
                'se',
            ],
            'tr_TR' => [
                'Turkish',
                'Turkey',
                'ISO8859-9',
                'tr',
                'tr',
            ],
        ];
    }

    /**
     * Resolves a locale from a given locale or language code.
     *
     * @param string $locale Either the locale, e.g. 'en_US' for English or 'de_DE' for German
     *      or the language code, e.g. 'en' for English or 'de' for German.
     * @param ?string $defaultLocale The default locale to use if the given locale is not found.
     * @return ?string The resolved locale, e.g. 'en_US' for English or 'de_DE' for German.
     */
    public static function resolveLocale(string $locale, ?string $defaultLocale = null): ?string
    {
        $locale = trim($locale);

        if (preg_match('/^[a-z]{2}$/i', $locale)) {
            $languageCode = strtolower($locale);
            $resolvedLocale = self::getLocaleByLanguageCode($languageCode);

            if ($resolvedLocale === null) {
                $exception = new cInvalidArgumentException(
                    "Could not detect locale from language code: $languageCode"
                );
                $exception->log();
            }
            return $resolvedLocale;
        } elseif (isset(self::getAvailableLanguages()[$locale])) {
            return $locale;
        }

        return $defaultLocale;
    }

    /**
     * Returns the locale for a given two-letter language code.
     *
     * @param string $languageCode The language code, e.g. 'en' for English or 'de' for German.
     * @return ?string The locale, e.g. 'en_US' for English or 'de_DE' for German.
     */
    public static function getLocaleByLanguageCode(string $languageCode): ?string
    {
        $defaultMapping = [
            'de' => 'de_DE',
            'en' => 'en_US',
            'fr' => 'fr_FR',
            'nl' => 'nl_NL',
            'pt' => 'pt_PT',
        ];
        if (isset($defaultMapping[$languageCode])) {
            return $defaultMapping[$languageCode];
        }

        $candidates = [];
        foreach (array_keys(self::getAvailableLanguages()) as $locale) {
            if (str_starts_with(strtolower($locale), $languageCode . '_')) {
                $candidates[] = $locale;
            }
        }

        return count($candidates) === 1 ? $candidates[0] : null;
    }
}
