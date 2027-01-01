<?php

/**
 * This file contains the cException class.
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
 * cException is the base class for all exceptions.
 * You should use this CONTENIDO exception instead of the standard PHP
 * {@link Exception}.
 * This exception type is logged to data/logs/$cfg['log_file_names']['exception_log'].
 * If there is a more specific and more appropriate subclass, use the subclass!
 */
class cException extends Exception
{

    /**
     * Defines if an exception if this type should be logged.
     * May be defined by any exception individually.
     */
    protected bool $_log_exception = false;

    /**
     * Saves an instance of the logger class for logging exceptions in the corresponding log.
     */
    protected static ?cLog $_logger = null;

    /**
     * Constructor to create an instance of this class.
     *
     * @param string $message The Exception message to throw.
     * @param int $code The Exception code.
     * @param ?Exception $previous The previous exception used for the exception chaining.
     * @throws cInvalidArgumentException
     */
    public function __construct(string $message, int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);

        // determine if exception should be logged
        if (!$this->_log_exception && isset($cfg['debug']['log_exceptions'])) {
            $this->_log_exception = (bool) $cfg['debug']['log_exceptions'];
        }

        // log the exception if it should be logged
        if ($this->_log_exception) {
            $this->log();
        }
    }

    /**
     * Logs this exception no matter if the log flag is set or not.
     *
     * @param ?string $message Custom message to log, instead of the exception message.
     *      Since CONTENIDO 4.11.0-alpha.
     * @throws cInvalidArgumentException
     */
    public function log(?string $message = null): void
    {
        // TODO Don't use `$this->getLoggerInstance()->error()` at the moment,
        //      invoke the `cLogError()` it uses more detailed logging depending on set configuration.
        //$this->getLoggerInstance()->error($message ?: $this->getMessage())
        cLogError($message ?: $this->getMessage());
    }

    /**
     * @throws cInvalidArgumentException
     * @since CONTENIDO 4.11.0-alpha
     */
    private function getLoggerInstance(): cLog
    {
        if (!self::$_logger instanceof cLog) {
            // create a logger class and save it for all logging purposes
            $cfg = cRegistry::getConfig();
            $writer = cLogWriter::factory(
                'file',
                [
                    'destination' => $cfg['path']['contenido_logs'] . $cfg['log_file_names']['exception_log'],
                ]
            );

            self::$_logger = new cLog($writer);
        }

        return self::$_logger;
    }
}
