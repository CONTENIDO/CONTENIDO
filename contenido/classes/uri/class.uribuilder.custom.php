<?php

/**
 * This file contains the uri builder custom class.
 *
 * @package    Core
 * @subpackage Frontend_URI
 * @author     Rudi Bieller
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Custom uri builder class.
 *
 * @package    Core
 * @subpackage Frontend_URI
 */
class cUriBuilderCustom extends cUriBuilder
{

    /** Self instance */
    private static ?cUriBuilderCustom $instance = null;

    /** Configuration */
    private array $config = [];

    /**
     * Constructor to create an instance of this class.
     */
    private function __construct()
    {
        $this->httpBasePath = '';
    }

    /**
     * Get instance of self.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Builds a URL in index-a-1.html style.
     *
     * Index keys of $aParams will be used as "a", corresponding values as "1" in this sample.
     *
     * @inheritDoc
     * @param array $config [optional] If not set, will use cUriBuilderConfig::getConfig()
     * @throws cException|cInvalidArgumentException
     */
    public function buildUrl(array $params, bool $useAbsolutePath = false, array $config = []): void
    {
        if (count($params) == 0) {
            throw new cInvalidArgumentException('$params must have at least one entry!');
        }

        // if no config passed or not all parameters available, use default config
        if (count($config) == 0 || !isset($config['prefix']) || !isset($config['suffix']) || !isset($config['separator'])) {
            include_once('class.uribuilder.config.php');
            $config = cUriBuilderConfig::getConfig();
        }
        $this->config = $config;

        $this->url = $useAbsolutePath ? $this->httpBasePath : '';
        $this->url .= $this->config['prefix'];
        foreach ($params as $key => $value) {
            $sVal = $value; // assuming mVal is a string and thus a single value
            if (is_array($value)) { // mVal has more than one value, e.g.
                // index-b-1-2.html
                $sVal = implode($this->config['separator'], $value);
            }
            $this->url .= $this->config['separator'] . $key . $this->config['separator'] . $sVal;
        }
        $this->url .= $this->config['suffix'];
    }
}
