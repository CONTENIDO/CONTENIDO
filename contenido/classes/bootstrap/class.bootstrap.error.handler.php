<?php

/**
 * This file contains the Error-handler registration class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Bootstrap
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */
class cBootstrapErrorHandler
{
    /**
     * Registers a global error handler and or a shutdown handler, if they are configured.
     *
     * @param array $cfg CONTENIDO configuration array
     */
    public static function register(array $cfg): void
    {
        if (
            array_key_exists('register_global_error_handler', $cfg)
            && $cfg['register_global_error_handler'] === true
        ) {
            self::registerGlobalErrorHandler();
        }

        if (
            array_key_exists('register_shutdown_handler', $cfg)
            && $cfg['register_shutdown_handler'] === true
        ) {
            self::registerShutdownErrorHandler();
        }
    }

    /**
     * Registers the CONTENIDO global PHP warning handler.
     */
    private static function registerGlobalErrorHandler(): void
    {
        set_error_handler(
            static function (int $severity, string $message, string $file, int $line): bool {
                static $loggedWarnings = [];

                if (!(error_reporting() & $severity)) {
                    return false;
                }

                if ($severity !== E_WARNING && $severity !== E_USER_WARNING) {
                    return false;
                }

                if ($severity === E_USER_WARNING) {
                    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
                    if (($trace[2]['function'] ?? null) === 'cWarning') {
                        return true;
                    }
                }

                $warningKey = hash('sha256', serialize([$severity, $message, $file, $line]));
                if (isset($loggedWarnings[$warningKey])) {
                    return true;
                }
                $loggedWarnings[$warningKey] = true;

                cLogError(
                    $message,
                    [
                        'type' => $severity,
                        'message' => $message,
                        'file' => $file,
                        'line' => $line,
                    ]
                );

                return true;
            }
        );
    }

    private static function registerShutdownErrorHandler(): void
    {
        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null || !in_array($error['type'], [
                E_ERROR,
                E_PARSE,
                E_CORE_ERROR,
                E_COMPILE_ERROR,
                E_RECOVERABLE_ERROR,
            ], true)) {
                return;
            }

            cLogError($error['message'], $error);
        });
    }
}
