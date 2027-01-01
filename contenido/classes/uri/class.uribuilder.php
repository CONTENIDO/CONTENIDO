<?php

/**
 * This file contains the abstract uri builder class.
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
 * URI builder class.
 *
 * @package    Core
 * @subpackage Frontend_URI
 */
abstract class cUriBuilder
{

    /** Holds final value of built URL. */
    protected string $url = '';

    /**
     * Holds URL that is used as base for an absolute path
     * E.g. https://contenido.org/
     */
    protected string $httpBasePath = '';

    /**
     * Implementation of Singleton.
     *
     * It is meant to be an abstract function but not declared as abstract,
     * because PHP Strict Standards are against abstract static functions.
     *
     * @throws cBadMethodCallException If child class has not implemented this function
     */
    public static function getInstance()
    {
        throw new cBadMethodCallException("Child class has to implement this function");
    }

    /**
     * Set http base path.
     * E.g. https://contenido.org/
     */
    public function setHttpBasePath(string $httpBasePath): static
    {
        $this->httpBasePath = $httpBasePath;

        return $this;
    }

    /**
     * Return http base path.
     * E.g. https://contenido.org/
     */
    public function getHttpBasePath(): string
    {
        return $this->httpBasePath;
    }

    /**
     * Builds a URL in index-a-1.html style.
     *
     * Index keys of $aParams will be used as "a", corresponding values
     * as "1" in this sample.
     *
     * @param array $params The parameter array to append to the url.
     * @param bool $useAbsolutePath Flag to use the absolute path.
     * @throws cInvalidArgumentException
     */
    abstract public function buildUrl(array $params, bool $useAbsolutePath = false): void;

    /**
     * Return built URL.
     */
    public function getUrl(): string
    {
        return $this->url;
    }

}
