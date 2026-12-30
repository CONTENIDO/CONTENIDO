<?php

/**
 * This file contains the I18N class.
 * Moved from:
 * - contenido/classes/class.i18n.php
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage I18N
 * @author     Murat Purc <murat@purc.de>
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
class cI18n
{
    /**
     * Stores the active locale and translation data indexed by domain:
     * - `language`: active locale identifier
     * - `domains`: domain name to locale directory path
     * - `files`: domain name to the loaded PO file contents
     * - `cache`: domain name to a map of source strings and their translations
     *
     * Example:
     * <pre>
     * [
     *     'language' => 'de_DE',
     *     'domains' => [
     *         'contenido' => '/var/www/html/contenido/locale/',
     *         'pim' => '/var/www/html/contenido/plugins/pim/locale/',
     *         'form_assistant' => '/var/www/html/contenido/plugins/form_assistant/locale/',
     *     ],
     *     'files' => [
     *         'form_assistant' => "msgid \"\"\nmsgstr \"...\"\n\nmsgid \"form\"\nmsgstr \"Formular\"\n...",
     *     ],
     *     'cache' => [
     *         'form_assistant' => [
     *             'pifa_show_form' => 'Formular sehen',
     *         ],
     *     ],
     * ]
     * </pre>
     *
     * @var array{
     *     language: ?string,
     *     domains: array<string, string>,
     *     files: array<string, string>,
     *     cache: array<string, array<string, string>>
     * }
     */
    protected static array $_i18nData = [
        'language' => null,
        'domains' => [],
        'files' => [],
        'cache' => [],
    ];

    /**
     * Initializes the i18n.
     *
     * @param string $localePath Path to the locales
     * @param string $locale Locale (language code= to set, e.g. 'de_DE', 'en_US'
     * @param string $domain Language domain
     */
    public static function init(string $localePath, string $locale, string $domain = 'contenido')
    {
        if (function_exists('bindtextdomain')) {
            // Bind the domain 'contenido' to our locale path
            bindtextdomain($domain, $localePath);

            // Set the default text domain to 'contenido'
            textdomain($domain);

            if (defined('LC_MESSAGES')) {
                setlocale(LC_MESSAGES, $locale);
            }

            if (!empty($locale)) {
                setlocale(LC_CTYPE, $locale);
            }
        }

        self::$_i18nData['domains'][$domain] = $localePath;
        self::$_i18nData['language'] = $locale;
    }

    /**
     * Returns translation of a specific text, wrapper for translate().
     *
     * @param string $string The string to translate
     * @param string $domain [optional] The domain to look up
     * @return string Returns the translation
     * @throws cException
     */
    public static function __(string $string, string $domain = 'contenido')
    {
        return self::translate($string, $domain);
    }

    /**
     * Returns translation of a specific text
     *
     * @param string $string The string to translate
     * @param string $domain [optional] The domain to look up
     * @return string Returns the translation
     * @throws cException If this is the backend mode and the $belang is not set
     */
    public static function translate(string $string, string $domain = 'contenido')
    {
        global $belang;

        $cfg = cRegistry::getConfig();

        // Auto initialization
        if (!self::$_i18nData['language']) {
            if (!isset($belang)) {
                if (cRegistry::getBackendSessionId()) {
                    throw new cException('init $belang is not set');
                }
                // Needed - otherwise this won't work
                $belang = false;
            }

            $locale = $belang ? (string) $belang : cRegistry::getBackendLanguage();

            // CON-2165
            // initialise localisation of plugins correctly in frontend
            if ($domain === 'contenido') {
                self::init($cfg['path']['contenido_locale'], $locale, $domain);
            } else {
                if (empty($belang)) {
                    $oApiLang = cRegistry::getLanguage();
                    $language = $oApiLang->getProperty('language', 'code');
                    $country = $oApiLang->getProperty('country', 'code');
                    $locale = $language . '_' . cString::toUpperCase($country);
                }
                self::init(cRegistry::getBackendPath() . $cfg['path']['plugins'] . $domain . '/locale/', $locale, $domain);
            }
        }

        // Is emulator to use?
        if (!$cfg['native_i18n']) {
            $ret = self::emulateGettext($string, $domain);
            // hopefully a proper replacement for
            // mb_convert_encoding($string, 'HTML-ENTITIES', 'utf-8');
            // see https://stackoverflow.com/q/11974008
            return htmlspecialchars_decode(
                cString::convertEncoding(conHtmlentities($ret, ENT_COMPAT, 'utf-8'), 'ISO-8859-1')
            );
        }

        // Try to use native gettext implementation
        if (extension_loaded('gettext') && function_exists('dgettext')) {
            if ($domain !== 'contenido') {
                return dgettext($domain, $string);
            } else {
                return gettext($string);
            }
        }

        // Emulator as fallback
        $ret = self::emulateGettext($string, $domain);
        if (cString::isUtf8($ret)) {
            $ret = cString::convertEncoding($ret, 'ISO-8859-1');
        }

        return $ret;
    }

    /**
     * Returns the current language (if already defined)
     *
     * @return string|false
     */
    public static function getLanguage()
    {
        return self::$_i18nData['language'] ?? false;
    }

    /**
     * Returns list of registered domains
     */
    public static function getDomains()
    {
        return self::$_i18nData['domains'];
    }

    /**
     * Returns list of cached translation files
     */
    public static function getFiles(): array
    {
        return self::$_i18nData['files'];
    }

    /**
     * Returns list of cached translations
     */
    public static function getCache(): array
    {
        return self::$_i18nData['cache'];
    }

    /**
     * Resets cached translation data (language, domains, files, and cache)
     */
    public static function reset(): void
    {
        self::$_i18nData['language'] = null;
        self::$_i18nData['domains'] = [];
        self::$_i18nData['files'] = [];
        self::$_i18nData['cache'] = [];
    }

    /**
     * Emulates GNU gettext
     *
     * @param string $string  The string to translate
     * @param string $domain [optional] The domain to look up
     * @return string Returns the translation
     * @throws cInvalidArgumentException
     */
    public static function emulateGettext(string $string, string $domain = 'contenido'): string
    {
        if ($string == '') {
            return '';
        }

        if (!isset(self::$_i18nData['cache'][$domain])) {
            self::$_i18nData['cache'][$domain] = [];
        }
        if (isset(self::$_i18nData['cache'][$domain][$string])) {
            return self::$_i18nData['cache'][$domain][$string];
        }
        if (!isset(self::$_i18nData['domains'][$domain])) {
            return $string;
        }

        $translationFile = self::$_i18nData['domains'][$domain] . self::$_i18nData['language'] . '/LC_MESSAGES/' . $domain . '.po';
        if (!cFileHandler::exists($translationFile)) {
            return $string;
        }

        if (!isset(self::$_i18nData['files'][$domain])) {
            self::$_i18nData['files'][$domain] = self::_loadTranslationFile($translationFile);
        }

        $stringStart = cString::findFirstPos(
            self::$_i18nData['files'][$domain],
            '"' . str_replace(["\n", "\r", "\t"], ['\n', '\r', '\t'], $string) . '"'
        );
        if ($stringStart === false) {
            return $string;
        }

        $matches = [];
        $quotedString = preg_quote(str_replace(["\n", "\r", "\t"], ['\n', '\r', '\t'], $string), '/');
        $result = preg_match(
            "/msgid.*\"(" . $quotedString . ")\"\s*\nmsgstr\s*\"(.*)\"/",
            self::$_i18nData['files'][$domain],
            $matches
        );
        // Old:
        // preg_match("/msgid.*\"".preg_quote($string,"/")."\".*\nmsgstr(\s*)\"(.*)\"/",
        // self::$_i18nData['files'][$domain], $matches);

        if ($result && !empty($matches[2])) {
            // Translation found, cache it
            self::$_i18nData['cache'][$domain][$string] =
                stripslashes(str_replace(['\n', '\r', '\t'], ["\n", "\r", "\t"], $matches[2]));
        } else {
            // Translation not found, cache original string
            self::$_i18nData['cache'][$domain][$string] = $string;
        }

        return self::$_i18nData['cache'][$domain][$string];
    }

    /**
     * Registers a new i18n domain.
     *
     * @param string $domain Domain to bind to
     * @param string $localePath Path to the locales
     */
    public static function registerDomain(string $domain, string $localePath): void
    {
        if (function_exists('bindtextdomain')) {
            // Bind the domain 'contenido' to our locale path
            bindtextdomain($domain, $localePath);
        }
        self::$_i18nData['domains'][$domain] = $localePath;
    }

    /**
     * Loads gettext translation and file does some operations like stripping comments on the content.
     *
     * @return string The prepared translation file content
     * @throws cInvalidArgumentException
     */
    protected static function _loadTranslationFile(string $translationFile): string
    {
        $content = cFileHandler::read($translationFile);

        // Normalize eol chars
        $content = str_replace("\n\r", "\n", $content);
        $content = str_replace("\r\n", "\n", $content);

        // Remove comment lines
        $content = preg_replace('/^#.+\n/m', '', $content);

        // Prepare for special po edit format
        /*
         * Something like: #, php-format msgid "" "Hello %s,\n" "\n" "you've got
         * a new reminder for the client '%s' at\n" "%s:\n" "\n" "%s" msgstr ""
         * "Hallo %s,\n" "\n" "du hast eine Wiedervorlage erhalten für den
         * Mandanten '%s' at\n" "%s:\n" "\n" "%s" has to be converted to: msgid
         * "Hello %s,\n\nyou've got a new reminder for the client '%s'
         * at\n%s:\n\n%s" msgstr "Hallo %s,\n\ndu hast eine Wiedervorlage
         * erhalten für den Mandanten '%s' at\n%s:\n\n%s"
         */
        // assemble broken long message lines (remove double quotes with a line
        // break in between, e.g. "\n")
        $content = preg_replace('/(""\\s+")/m', '"', $content);
        // replace line breaks followed by a whitespace character against a line
        // break
        $content = preg_replace('/\\n"\\s+"/m', '\\n', $content);
        // remove multiple line breaks
        $content = preg_replace('/("\n+")/m', '', $content);
        // remove the backslash from double quotes (\"foobar\" -> "foobar")
        $content = str_replace('\\"', '"', $content);

        return $content;
    }
}
