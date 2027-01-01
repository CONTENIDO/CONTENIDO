<?php

/**
 * This file contains the cErrorException class.
 *
 * @package    Core
 * @subpackage Exception
 * @author     Simon Sprankel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * An Error Exception.
 * You should use this CONTENIDO exception instead of the standard PHP
 * {@link ErrorException}.
 * This exception type is logged to data/logs/$cfg['log_file_names']['exception_log'].
 */
class cErrorException extends cException
{
    /**
     * Constructor to create an instance of this class.
     *
     * @inheritDoc
     */
    public function __construct(string $message, int $code = 0, ?Exception $previous = null)
    {
        $cfg = cRegistry::getConfig();

        // determine if exception should be logged
        if (!isset($cfg['debug']['log_error_exceptions'])) {
            $this->_log_exception = true;
        }

        if (!$this->_log_exception) {
            $this->_log_exception = (bool) $cfg['debug']['log_error_exceptions'];
        }

        parent::__construct($message, $code, $previous);
    }

}
