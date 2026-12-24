<?php

/**
 * Tests for the Smarty frontend and backend singleton wrappers.
 *
 * @package    Testing
 * @subpackage Plugin_Smarty
 * @license    https://www.contenido.org/license/LIZENZ.txt
 */
class cSmartySingletonTest extends cTestingTestCase
{
    protected function setUp(): void
    {
        $cfg = cRegistry::getConfig();
        $clientId = cRegistry::getClientId();
        $clientConfigs = cRegistry::getClientConfig();
        $clientConfig = $clientConfigs[$clientId];
        $smartyPath = cRegistry::getBackendPath() . $cfg['path']['plugins'] . 'smarty/smarty_source/';

        cAutoload::registerAutoload('Smarty\\', $smartyPath);

        require_once cRegistry::getBackendPath() . $cfg['path']['plugins'] . 'smarty/classes/class.smarty.wrapper.php';
        require_once cRegistry::getBackendPath() . $cfg['path']['plugins'] . 'smarty/classes/class.smarty.base.php';
        require_once cRegistry::getBackendPath() . $cfg['path']['plugins'] . 'smarty/classes/class.smarty.frontend.php';
        require_once cRegistry::getBackendPath() . $cfg['path']['plugins'] . 'smarty/classes/class.smarty.backend.php';

        $cfg['pi_smarty'] = [
            'cSmartyFrontend' => [
                'defaultPaths' => [
                    'template_dir' => $clientConfig['module']['path'],
                    'cache_dir' => $clientConfig['cache']['path'] . 'templates_c',
                    'compile_dir' => $clientConfig['cache']['path'] . 'templates_c',
                ],
                'smartyLegacyPlugins' => [],
            ],
            'cSmartyBackend' => [
                'defaultPaths' => [
                    'template_dir' => $cfg['path']['contenido'] . 'plugins/smarty_templates/',
                    'cache_dir' => $cfg['path']['contenido_cache'],
                    'compile_dir' => $cfg['path']['contenido_cache'] . 'templates_c/',
                ],
                'smartyLegacyPlugins' => [],
            ],
        ];
        $GLOBALS['cfg']['pi_smarty'] = $cfg['pi_smarty'];

        new cSmartyFrontend($cfg, $clientConfig);
    }

    public function testFrontendAndBackendAreSeparateConfiguredSingletons(): void
    {
        $cfg = cRegistry::getConfig();

        $frontend = cSmartyFrontend::getInstance();
        $backend = cSmartyBackend::getInstance();

        $this->assertTrue(function_exists('smarty_strtolower_ascii'));
        $this->assertSame('smarty', smarty_strtolower_ascii('SMARTY'));
        $this->assertInstanceOf(cSmartyFrontend::class, $frontend);
        $this->assertInstanceOf(cSmartyBackend::class, $backend);
        $this->assertNotSame($frontend, $backend);
        $this->assertSame($frontend, cSmartyFrontend::getInstance());
        $this->assertSame($backend, cSmartyBackend::getInstance());
        $this->assertSame($frontend, cSmartyFrontend::getInstance(true));
        $this->assertSame($backend, cSmartyBackend::getInstance(true));
        $this->assertSame(
            $cfg['pi_smarty']['cSmartyFrontend']['defaultPaths']['template_dir'],
            $frontend->getTemplateDir(0)
        );
        $this->assertSame(
            $cfg['pi_smarty']['cSmartyBackend']['defaultPaths']['template_dir'],
            $backend->getTemplateDir(0)
        );
    }
}
