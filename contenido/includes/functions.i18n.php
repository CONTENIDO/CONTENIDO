<?php

/**
 * Defines the I18N CONTENIDO functions
 *
 * @package    Core
 * @subpackage I18N
 * @author     Timo Hummel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * @deprecated [2015-05-21] This method is no longer supported (no replacement)
 */
function trans($string)
{
    return cI18n::__($string);
}

/**
 * @see cI18n::__() for more details.
 * @throws cException
 */
function i18n(string $string, string $domain = 'contenido'): string
{
    return cI18n::__($string, $domain);
}

/**
 * @see cI18n::emulateGettext() for more details.
 * @throws cInvalidArgumentException
 */
function i18nEmulateGettext(string $string, string $domain = 'contenido'): string
{
    return cI18n::emulateGettext($string, $domain);
}

/**
 * @see cI18n::init() for more details.
 */
function i18nInit(string $localePath, string $locale, string $domain = 'contenido')
{
    cI18n::init($localePath, $locale, $domain);
}

/**
 * @see cI18n::registerDomain() for more details.
 */
function i18nRegisterDomain(string $domain, string $localePath): void
{
    cI18n::registerDomain($domain, $localePath);
}

/**
 * @see cI18nHelper::stripAcceptLanguages() for more details.
 */
function i18nStripAcceptLanguages(string $accept): array
{
    return cI18nHelper::stripAcceptLanguages($accept);
}

/**
 * @see cI18nHelper::matchBrowserAccept() for more details.
 */
function i18nMatchBrowserAccept(string $accept): ?string
{
    return cI18nHelper::matchBrowserAccept($accept);
}

/**
 * @see cI18nHelper::getAvailableLanguages() for more details.
 */
function i18nGetAvailableLanguages(): array
{
    return cI18nHelper::getAvailableLanguages();
}

/**
 * @see cModuleI18n::translate() for more details.
 */
function mi18n(string $key, ...$params): string
{
    return cModuleI18n::getInstance()->translate($key, ...$params);
}
