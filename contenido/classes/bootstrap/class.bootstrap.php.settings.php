<?php

/**
 * This file contains the PHP settings bootstrap class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Bootstrap
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */
class cBootstrapPhpSettings
{
    public static function initialize(array $cfg): void
    {
        $phpSettings = $cfg['php_settings'] ?? [];

        // Takeover configured PHP settings
        foreach ($phpSettings ?? [] as $option => $value) {
            // date.timezone is handled separately
            if ($option !== 'date.timezone') {
                @ini_set($option, $value);
            }
        }

        error_reporting($cfg['php_error_reporting'] ?? null);

        // force date.timezone setting
        $timezoneCfg = $phpSettings['date.timezone'];
        if (!empty($timezoneCfg) && ini_get('date.timezone') !== $timezoneCfg) {
            // if the timezone setting from the cfg differs from the php.ini setting, set timezone from CFG
            date_default_timezone_set($timezoneCfg);
        } elseif (
            empty($timezoneCfg)
            && (ini_get('date.timezone') === '' || ini_get('date.timezone') === false)
        ) {
            // if there are no timezone settings, set UTC timezone
            date_default_timezone_set('UTC');
        }
    }
}
