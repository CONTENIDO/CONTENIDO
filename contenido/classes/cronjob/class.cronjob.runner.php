<?php

/**
 * This file contains the cronjob runner class
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Cronjob
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

class cCronjobRunner
{
    private const CRONJOB_PLUGIN_AREA = 'cronjobs';
    private const CRONJOB_PLUGIN_ACTION = 'cronjob_execute';

    /** @var string Short options -c (optional) Client ID, -l (optional) Language ID */
    private const SHORT_OPTIONS = 'c::l::';
    /** @var string[] Long options --client (optional) Client ID, --language (optional) Language ID */
    private const LONG_OPTIONS = [
        'client::',
        'language::',
    ];
    private ?cPermission $permission;
    private ?cLog $logger = null;
    private array $cfg;
    private string $backendPath;
    private string $area;
    private ?int $clientId = null;
    private ?int $languageId = null;
    private string $backendSessionId;
    private bool $isCommandLineInterface;
    private bool $isLoggingEnabled;

    public function __construct()
    {
        // Swt some CONTENIDO vars
        $this->backendPath = cRegistry::getBackendPath();
        $this->permission = cRegistry::getPerm();
        $this->area = cRegistry::getArea();
        $this->cfg = cRegistry::getConfig();
        $this->backendSessionId = cRegistry::getBackendSessionId();
        $this->isCommandLineInterface = cIsCommandLineInterface();
        $this->isLoggingEnabled =  ($this->cfg['debug']['log_cronjob_runner_actions'] ?? null) === true;

        if ($this->isCommandLineInterface()) {
            $this->parseCommandLineArguments();
        } else {
            $this->parseGlobalVariables();
        }
    }

    public function getPermission(): ?cPermission
    {
        return $this->permission;
    }

    public function getBackendPath(): string
    {
        return $this->backendPath;
    }

    public function getArea(): string
    {
        return $this->area;
    }

    public function getClientId(): ?int
    {
        return $this->clientId;
    }

    public function getLanguageId(): ?int
    {
        return $this->languageId;
    }

    public function getBackendSessionId(): string
    {
        return $this->backendSessionId;
    }

    public function isCommandLineInterface(): bool
    {
        return $this->isCommandLineInterface;
    }

    public function isRunningFromBackend(): bool
    {
        return (
            // Cronjob is running in backend
            (
                $this->getBackendSessionId()
                && $this->getArea() !== self::CRONJOB_PLUGIN_AREA
                && $this->cfg['use_pseudocron']
                && cRegistry::getFrame() === '1'
            )
            // Cronjob is running by the cronjob plugin
            || (
                $this->getBackendSessionId()
                && $this->area === self::CRONJOB_PLUGIN_AREA
                && $this->permission instanceof cPermission
                && $this->permission->have_perm_area_action($this->area, self::CRONJOB_PLUGIN_ACTION)
            )
        );
    }

    public function isLoggingEnabled(): bool
    {
        return $this->isLoggingEnabled;
    }

    public function getLogger(): ?cLog
    {
        if ($this->isLoggingEnabled() && $this->logger === null) {
            try {
                $this->logger = new cLog(cLogWriter::factory('file', [
                    'destination' => $this->cfg['path']['contenido_logs'] . $this->cfg['log_file_names']['cronjob_runner_log']
                ]));
            } catch (cInvalidArgumentException $e) {
                // Ignore exception
            }
        }

        return $this->logger;
    }

    public function run(Closure $closure): void
    {
        if (!$this->validateMandatoryRequirements()) {
            http_response_code(400);
            $this->handleException(new Exception('Missing requirements!'));
            echo 'Bad Request';
            exit();
        }

        $this->setClientIdForCronjob($this->getClientId());
        $this->setLanguageIdForCronjob($this->getLanguageId());

        cRegistry::bootstrap([
            'sess' => 'cSessionDevNull',
            'auth' => 'cAuthHandlerFrontend',
            'perm' => 'cPermission'
        ]);

        require_once $this->getBackendPath() . $this->cfg['path']['includes'] . 'functions.includePluginConf.php';

        $callerInfo = $this->getRunnerCallerInfo();

        try {
            $closure();
            $this->logInfo(sprintf('Cronjob runner finished "%s" successfully', $callerInfo));
        } catch (Throwable $exception) {
            $this->handleException(new Exception(sprintf(
                'Cronjob runner failed "%s". Message: %s',
                $callerInfo,
                $exception->getMessage()
            )));
        }
    }

    public function logInfo(string $message): void
    {
        try {
            $builder = new cLogEntryBuilder($message, 'Info');
            $msg = $builder->setAddSapiDetails((bool) $this->cfg['debug']['log_sapi_details'])
                ->setAddFrontendDetails((bool) $this->cfg['debug']['log_frontend_details'])
                ->build();
            $this->getLogger()?->info($msg);
        } catch (Throwable $exception) {
            // Ignore exception
        }
    }

    public function logError(string $message): void
    {
        try {
            $this->getLogger()?->err($this->buildDetailedTrace($message, 'Error'));
        } catch (Throwable $exception) {
            // Ignore exception
        }
    }

    public function handleException(Throwable $exception): void
    {
        try {
            $this->getLogger()?->err($this->buildDetailedTrace($exception->getMessage(), 'Exception'));
        } catch (Throwable $exception) {
            // Ignore exception
        }
    }

    private function buildDetailedTrace(string $message, string $type): string
    {
        $builder = new cLogEntryBuilder($message, $type);
        return $builder->setTrace((new Exception())->getTrace(), 1)
            ->setAddStackTrace((bool) $this->cfg['debug']['log_stacktraces'])
            ->setAddSapiDetails((bool) $this->cfg['debug']['log_sapi_details'])
            ->setAddFrontendDetails((bool) $this->cfg['debug']['log_frontend_details'])
            ->build();
    }

    private function validateMandatoryRequirements(): bool
    {
        return (
            // Mandatory properties are set
            $this->getClientId()
            && $this->getLanguageId()
            && (
                // Script is running from frontend
                (!$this->isCommandLineInterface() && !$this->isRunningFromBackend())
                || (
                    // Script is running from cli or backend
                    $this->isCommandLineInterface()
                    || ($this->isRunningFromBackend() && $this->getPermission() instanceof cPermission)
                )
            )
        );
    }

    private function parseCommandLineArguments(): void
    {
        $options = getopt(self::SHORT_OPTIONS, self::LONG_OPTIONS);

        $clientId = $options['c'] ?? $options['client'] ?? null;
        if (is_numeric($clientId) && $clientId > 0) {
            $this->clientId = (int) $clientId;
        } else {
            $clientConfig = cRegistry::getClientConfig();
            if (!empty($clientConfig)) {
                $clientId = array_key_first($clientConfig);
                if (is_numeric($clientId) && $clientId > 0) {
                    $this->clientId = (int) $clientId;
                }
            }
        }

        $languageId = $options['l'] ?? $options['language'] ?? null;
        if (is_numeric($languageId) && $languageId > 0) {
            $this->languageId = (int) $languageId;
        } elseif ($this->getClientId()) {
            try {
                $clientLangColl = new cApiClientLanguageCollection();
                $languageId = $clientLangColl->getFirstLanguageIdByClient($this->getClientId());
            } catch (cDbException $exception) {
                $exception->log();
                $languageId = null;
            }
            if (is_numeric($languageId) && $languageId > 0) {
                $this->languageId = (int) $languageId;
            }
        }
    }

    private function parseGlobalVariables(): void
    {
        $clientId = cRegistry::getClientId();
        if ($clientId > 0) {
            $this->clientId = $clientId;
        }

        $languageId = cRegistry::getLanguageId();
        if ($languageId > 0) {
            $this->languageId = $languageId;
        }
    }

    private function setClientIdForCronjob(int $clientId): void
    {
        if (!isset($GLOBALS['client']) || $GLOBALS['client'] !== $clientId) {
            $GLOBALS['client'] = $clientId;
        }
    }

    private function setLanguageIdForCronjob(int $languageId): void
    {
        if (!isset($GLOBALS['lang']) || $GLOBALS['lang'] !== $languageId) {
            $GLOBALS['lang'] = $languageId;
        }
    }

    private function getRunnerCallerInfo(): string
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);

        return $trace[1]['file'] ?? 'Unknown caller';
    }
}
