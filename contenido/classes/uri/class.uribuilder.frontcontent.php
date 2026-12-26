<?php

/**
 * This file contains the uri builder front content class.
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
 * Implementation to build front_content.php URL.
 *
 * @package    Core
 * @subpackage Frontend_URI
 */
class cUriBuilderFrontcontent extends cUriBuilder
{

    /** Self instance */
    private static ?cUriBuilderFrontcontent $instance = null;

    /** XHTML compliant parameter composition delimiter */
    private string $_sAmp = '&';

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
     * Builds a URL in front_content.php style.
     *
     * Depending on which array keys of $params are set, the URL is
     * built differently.
     *
     * Valid array keys are: idcat, idart and idcatart.
     *
     * Additional array keys will also be added to the generated url.
     *
     * Internally, the method first tries to create URLs in this order:
     * - front_content.php?idcat=1&idart=1
     * - front_content.php?idcat=1
     * - front_content.php?idart=1
     * - front_content.php?idcatart=1
     *
     * @inheritDoc
     * @param array $aConfig [optional] Is not used at the moment
     * @throws cInvalidArgumentException|cException
     */
    public function buildUrl(array $params, bool $useAbsolutePath = false, array $aConfig = []): void
    {
        $hasCategoryId = isset($params['idcat']);
        $hasArticleId = isset($params['idart']);
        $hasCategoryArticleId = isset($params['idcatart']);

        if (!$hasCategoryId && !$hasArticleId && !$hasCategoryArticleId) {
            throw new cInvalidArgumentException(
                '$params must have at least one of the following values set: $params[idcat], $params[idart] or $params[idcatart]!'
            );
        }

        $httpBasePath = $useAbsolutePath ? $this->httpBasePath : '';

        if ($hasCategoryId) {
            $query = 'idcat=' . $params['idcat'];

            if ($hasArticleId) {
                $query .= $this->_sAmp . 'idart=' . $params['idart'];
            }
        } elseif ($hasArticleId) {
            $query = 'idart=' . $params['idart'];
        } else {
            $query = 'idcatart=' . $params['idcatart'];
        }

        $this->url = $httpBasePath . 'front_content.php?' . $query;

        // now add additional params
        foreach ($params as $param => $value) {
            if ($param == 'idcat' || $param == 'idart' || $param == 'idcatart') {
                continue;
            }
            $this->url .= $this->_sAmp . $param . '=' . urlencode(urldecode((string)$value));
        }
    }
}
