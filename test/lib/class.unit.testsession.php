<?php

/**
 * This file contains the session class for unit tests.
 *
 * @package    Testing
 * @subpackage Helper
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

/**
 * Session class for unit tests, creates no session and no cookie.
 * Prevents running unit tests from creating `$cfg['log_file_names']['error_log']` entries like`:
 * `PHP Warning:  ini_set(): A session is active.`
 *
 * Still provides the feature to set and retrieve values, but does not
 * persist them, so the values are not available across multiple
 * "request lifecycles".
 *
 * @package    Testing
 * @subpackage Helper
 */
class cUnitTestSession extends cSession
{

    public function __construct($prefix = 'unittest')
    {
    }

    protected function _rSerialize(mixed $value, string $label, string &$str): void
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
