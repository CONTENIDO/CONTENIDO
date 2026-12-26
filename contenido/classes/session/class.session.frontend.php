<?php

/**
 * This file contains the frontend session class.
 * Content taken over from contenido/classes/class.session.php.
 *
 * @package    Core
 * @subpackage Session
 * @author     Frederic Schneider
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Session class for the frontend.
 * It uses a different prefix and session url will be created without the contenido=1 parameter.
 * The rest is the same.
 *
 * @package    Core
 * @subpackage Session
 */
class cFrontendSession extends cSession
{
    /**
     * cFrontendSession constructor. Starts a session if it does not yet exist.
     *
     * Session cookies will be created with these parameters:
     *
     * The session cookie will have a lifetime of 0 which means "until the browser is closed".
     *
     * It will be valid for the host name of the server which generated the cookie
     * and the path as in the configured frontend URL.
     *
     * @param string $prefix The prefix for the session variables
     * @since CON-2423 Via $cfg['secure'] you can define if the cookie should only be sent over secure connections.
     *        Configure in data/config/<ENV>/config.misc.php
     *
     * The session cookie is accessible only through the HTTP protocol.
     *
     * @since CON-2785 the cookie path can be configured as $cfg['cookie']['path'].
     *        Configure in <CLIENT>/data/config/<ENV>/config.local.php
     */
    public function __construct(string $prefix = 'frontend')
    {
        $client = cRegistry::getClientId();

        parent::__construct($client . ':' . $prefix);
    }

    /**
     * This function overrides {@see cSession::url()} so that the contenido=1 isn't
     * attached to the URL for the frontend
     */
    public function url(string $url): string
    {
        // Return url without session parameter
        return $this->_url($url, false);
    }
}
