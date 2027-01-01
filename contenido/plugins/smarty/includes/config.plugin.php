<?php

/**
 * Wrapper class for Integration of smarty.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 * @author     Andreas Dieter
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

global $cfg;

$pluginName = basename(dirname(__DIR__));

$cfg['plugins'][$pluginName] = cRegistry::getBackendPath() . $cfg['path']['plugins'] . "$pluginName/";

$client = cRegistry::getClientId();
$cfgClient = cRegistry::getClientConfig();

$smartyLegacyPlugins = [
    ['type' => 'modifier', 'name' => 'trim', 'callback' => 'trim'],
    ['type' => 'modifier', 'name' => 'strlen', 'callback' => 'strlen'],
    ['type' => 'modifier', 'name' => 'strpos', 'callback' => 'strpos'],
    ['type' => 'modifier', 'name' => 'htmlentities', 'callback' => 'htmlentities'],
    ['type' => 'modifier', 'name' => 'strtoupper', 'callback' => 'strtoupper'],
    ['type' => 'modifier', 'name' => 'is_array', 'callback' => 'is_array'],
    ['type' => 'modifier', 'name' => 'in_array', 'callback' => 'in_array'],
    ['type' => 'modifier', 'name' => 'array_keys', 'callback' => 'array_keys'],
];

// Plugin configuration
$cfg['pi_smarty'] = [
    'pluginName' => $pluginName,
    'smartyLegacyPlugins' => $smartyLegacyPlugins,
    'cSmartyFrontend' => [
        'defaultPaths' => [
            'template_dir' => $cfgClient[$client]['module']['path'],
            'cache_dir' => $cfgClient[$client]['cache']['path'] . 'templates_c',
            'compile_dir' => $cfgClient[$client]['cache']['path'] . 'templates_c'
        ],
        'smartyLegacyPlugins' => $smartyLegacyPlugins,
    ],
    'cSmartyBackend' => [
        'defaultPaths' => [
            'template_dir' => $cfg['path']['contenido'] . 'plugins/smarty_templates/',
            'cache_dir' => $cfg['path']['contenido_cache'],
            'compile_dir' => $cfg['path']['contenido_cache'] . 'templates_c/'
        ],
        'smartyLegacyPlugins' => $smartyLegacyPlugins,
    ],
];

$client = cRegistry::getClientId();
$cfgClient = cRegistry::getClientConfig();

try {
    new cSmartyFrontend($cfg, $cfgClient[$client], true);
} catch (Exception $e) {
    cWarning($e->getFile(), $e->getLine(), $e->getMessage());
}

unset($pluginName);
