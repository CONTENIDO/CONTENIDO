<?php

/**
 * This file contains the uri builder custom path class.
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

cInclude('includes', 'functions.pathresolver.php');

/**
 * Custom path uri builder class.
 *
 * Implementation to build URL in style index-a-1.html
 * with category path (/category/subcategory/index-a-1.html).
 *
 * @package    Core
 * @subpackage Frontend_URI
 */
class cUriBuilderCustomPath extends cUriBuilder
{

    /** Self instance */
    static private ?cUriBuilderCustomPath $instance = null;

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
     * Index keys of $params will be used as "a", corresponding values as "1" in this sample.
     *
     * For creating the location string $params needs to have keys
     * idcat, level, lang and at least one custom key.
     *
     * If level is not set, level 0 will be used as default.
     *
     * @inheritDoc
     * @param array $params Required keys are: idcat, level, lang and at least one custom key.
     * @param array $config [optional] If not set, will use UriBuilderConfig::getConfig()
     * @throws cException|cInvalidArgumentException
     * @todo Somehow get around using prCreateURLNameLocationString()
     */
    public function buildUrl(array $params, bool $useAbsolutePath = false, array $config = []): void
    {
        if (!isset($params['idcat'])) {
            throw new cInvalidArgumentException('$params[idcat] must be set!');
        }
        if (!isset($params['level'])) {
            //throw new cInvalidArgumentException('$params[level] must be set! Setting it to 0 will create complete path.');
            $params['level'] = '1';
        }
        if (!isset($params['lang'])) {
            throw new cInvalidArgumentException('$params[lang] must be set!');
        }
        if (count($params) <= 3) {
            throw new cInvalidArgumentException('$params must have at least one custom entry!');
        }
        // if no config passed or not all parameters available, use default config
        if (count($config) == 0 || !isset($config['prefix']) || !isset($config['suffix']) || !isset($config['separator'])) {
            include_once('class.uribuilder.config.php');
            $config = cUriBuilderConfig::getConfig();
        }
        $this->config = $config;

        $sCategoryString = '';
        prCreateURLNameLocationString(
            intval($params['idcat']),
            '/',
            $sCategoryString,
            false,
            '',
            $params['level'],
            $params['lang']
        );
        if (
            cString::getStringLength($sCategoryString) > 0
            && cString::getPartOfString($sCategoryString, -1) != '/'
        ) {
            $sCategoryString .= '/';
        }
        $this->url = $useAbsolutePath ? $this->httpBasePath : '';
        $this->url .= $sCategoryString;
        $this->url .= $this->config['prefix'];
        foreach ($params as $sKey => $mVal) {
            if ($sKey != 'idcat' && $sKey != 'lang' && $sKey != 'level') {
                $sVal = $mVal; // assuming mVal is a string and thus a single value
                if (is_array($mVal)) { // mVal has more than one value, e.g. index-b-1-2.html
                    $sVal = implode($this->config['separator'], $mVal);
                }
                $this->url .= $this->config['separator'] . strval($sKey) . $this->config['separator'] . strval($sVal);
            }
        }
        $this->url .= $this->config['suffix'];
    }

}
