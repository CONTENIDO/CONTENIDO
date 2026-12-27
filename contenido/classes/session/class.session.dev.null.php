<?php

/**
 * This file contains the dev null session class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Session
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * A no-op session implementation that discards all session data.
 *
 * This class provides the {@see cSession} interface without reading, storing,
 * serializing, or deleting session data. Session lifecycle operations do
 * nothing, making it useful when session state should be disabled.
 *
 * Still provides the feature to set and retrieve values, but does not
 * persist them, so the values are not available across multiple
 * "request lifecycles".
 *
 * Usable for unit tests, or CLI scripts running within the CONTENIDO framework.
 *
 * @package    Core
 * @subpackage Session
 */
class cSessionDevNull extends cSession
{
    public function __construct(string $prefix = 'dev_null')
    {
        parent::__construct($prefix);
        $this->id = cRandomizer::getBytes(16);
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    protected function _rSerialize($value, string $label, string &$str): void
    {
    }

    public function freeze(): void
    {
    }

    public function thaw(): void
    {
    }

    public function delete(): void
    {
    }
}
