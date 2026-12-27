<?php
/**
 * This file contains the log entry builder class.
 *
 * @since      CONTENIDO 4.10.2
 * @package    Core
 * @author     Murat Purc <murat@purc.de>
 * @author     Dominik Ziegler
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

class cLogEntryBuilder
{
    private string $message;

    private string $type;

    private array $trace = [];

    private int $startLevel = 0;

    private bool $addSapiDetails = false;

    private bool $addStackTrace  = false;

    private bool $addFrontendDetails = false;

    private ?array $errorDetails = null;

    /**
     * @param string $message The message to log
     * @param string $type Log type, e.g. 'Error', 'Warning', 'Deprecated', etc.
     */
    public function __construct(string $message, string $type = '')
    {
        $this->setMessage($message);
        $this->setType($type);
    }

    /**
     * Setter for the message to log.
     *
     * @param string $message The message to log
     */
    public function setMessage(string $message): self
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Setter for the log type.
     *
     * @param string $type Log type, e.g. 'Error', 'Warning', 'Deprecated', etc.
     */
    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Setter for trace.
     */
    public function setTrace(array $trace, int $startLevel): self
    {
        $this->trace = $trace;
        $this->startLevel = $startLevel;

        return $this;
    }

    private function getTrace(): array
    {
        if (!isset($trace)) {
            $this->setTrace((new Exception())->getTrace(), 1);
        }

        return $this->trace;
    }

    /**
     * Setter for whether add SAPI details to the log entry.
     */
    public function setAddSapiDetails(bool $addSapiDetails): self
    {
        $this->addSapiDetails = $addSapiDetails;

        return $this;
    }

    /**
     * Setter for whether add trace details to the log entry.
     */
    public function setAddStackTrace(bool $addStackTrace): self
    {
        $this->addStackTrace = $addStackTrace;
        return $this;
    }

    /**
     * Setter for whether add frontend details to the log entry.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    public function setAddFrontendDetails(bool $addFrontendDetails): self
    {
        $this->addFrontendDetails = $addFrontendDetails;

        return $this;
    }

    /**
     * Setter for error details to include in the log entry.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    public function setErrorDetails(array $errorDetails): self
    {
        $this->errorDetails = $errorDetails;

        return $this;
    }

    /**
     * Build and return the log entry.
     */
    public function build(): string
    {
        $trace = $this->getTrace();
        $type = $this->type;
        $caller = self::getCallerDetails($trace[$this->startLevel + 2] ?? []);
        if ($this->errorDetails !== null) {
            $type = self::getErrorTypeLabel($this->errorDetails['type'] ?? 0);
            $caller = self::getErrorLocation($this->errorDetails);
        }
        $data[] = '[' . date('Y-m-d H:i:s') . '] ' . $type . ': "' . $this->message . '" at ' . $caller;

        if ($this->addSapiDetails) {
            $data = array_merge($data, self::buildSapiDetails());
        }

        if ($this->addStackTrace) {
            $data = array_merge($data, self::buildTraceDetails($trace, $this->startLevel + 2));
        }

        if ($this->addFrontendDetails) {
            $data = array_merge($data, self::buildFrontendDetails($this->errorDetails));
        }

        return implode("\n", $data) . "\n";
    }

    /**
     * Return the log entry.
     */
    public function __toString(): string
    {
        return $this->build();
    }

    /**
     * Returns caller details, e.g. `function()`, `class->function()` or `class::function()`.
     *
     * @param array $traceEntry The trace entry.
     */
    public static function getCallerDetails(array $traceEntry): string
    {
        $entry = $traceEntry['class'] ?? '';
        $entry .= $traceEntry['type'] ?? '';
        $entry .= isset($traceEntry['function']) ? $traceEntry['function'] . '()' : '';
        return $entry;
    }

    /**
     * Builds and returns SAPI details.
     *
     * @return string[]
     */
    public static function buildSapiDetails(): array
    {
        $data = ["\tSAPI: " . PHP_SAPI];
        if (isRunningFromWeb()) {
            $isHttps = cIsHttpsRequest();
            $data[] = "\tRequest: " . $_SERVER['REQUEST_METHOD'] . ' '
                . ($isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        } else {
            $_argv = $_SERVER['argv'];
            $data[] = "\tScript: " . array_shift($_argv);
            $data[] = "\tArguments: " . json_encode($_argv);
        }

        return $data;
    }

    /**
     * Builds and returns trace details.
     *
     * @param array $trace Trace array
     */
    public static function buildTraceDetails(array $trace, int $startLevel = 2): array
    {
        $msg = [];

        $msg[] = "\tStack trace:";
        $pos = 0;
        for ($i = $startLevel; $i < count($trace); $i++) {
            $caller = self::getCallerDetails($trace[$i]);

            $entry = "\t#" . $pos++ . ' ' . $caller;
            if (isset($trace[$i]['file'])) {
                $entry .= " called in file " . basename($trace[$i]['file']);
            }
            if (isset($trace[$i]['line'])) {
                $entry .= ":" . $trace[$i]['line'];
            }

            $msg[] = $entry;
        }

        return $msg;
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    private static function getErrorTypeLabel(int $type): string
    {
        return match ($type) {
            E_WARNING => 'PHP warning',
            E_USER_WARNING => 'PHP user warning',
            default => 'PHP error',
        };
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    private static function getErrorSeverityName(int $type): string
    {
        return match ($type) {
            E_WARNING => 'E_WARNING',
            E_USER_WARNING => 'E_USER_WARNING',
            default => 'unknown',
        };
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    private static function getErrorLocation(array $error): string
    {
        if (isset($error['file'], $error['line'])) {
            return $error['file'] . ':' . $error['line'];
        }

        return 'unknown location';
    }

    /**
     * Build detailed entries about occurred frontend errors.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    public static function buildFrontendDetails(?array $error = null): array
    {
        $error ??= error_get_last();

        if (!$error || $error['type'] === E_PARSE) {
            return [];
        }

        $message = [];

        $errorType = $error['type'] ?? 0;
        $message[] = "\tSeverity: " . self::getErrorSeverityName($errorType) . " ($errorType)";

        if (isset($error['file'])
            && str_contains($error['file'], 'front_content.php')
            && str_contains($error['file'], 'eval()')
        ) {
            $message[] = "\tFrontend context:";
            $message[] = sprintf(
                "\t\tArticle: client=%d, language=%d, article=%d, category=%d",
                cRegistry::getClientId(),
                cRegistry::getLanguageId(),
                cRegistry::getArticleId(),
                cRegistry::getCategoryId()
            );
            $message[] = sprintf(
                "\t\tModule/container: %d/%d",
                cRegistry::getCurrentModuleId(),
                cRegistry::getCurrentContainerId()
            );

            if (isset($error['line'])) {
                $errorLine = $error['line'];
                $cfgClient = cRegistry::getClientConfig();
                $codePath = $cfgClient[cRegistry::getClientId()]['code']['path'];
                $filename = sprintf(
                    '%s.%s.%s.php',
                    $codePath . cRegistry::getClientId(),
                    cRegistry::getLanguageId(),
                    cRegistry::getCategoryArticleId()
                );

                if (is_file($filename)) {
                    // Code details
                    $contents = file_get_contents($filename);
                    $lines = explode("\n", str_replace("\r\n", "\n", $contents));

                    // Define the range (e.g., 5 lines before and after)
                    $start = max(0, $errorLine - 9);  // 0-based index, so -6 for 5 lines before
                    $end = min(count($lines) - 1, $errorLine + 4);  // +4 for 5 lines after

                    // Extract the range
                    $errorRange = array_slice($lines, $start, $end - $start + 1);

                    $lineNumber = $start;
                    foreach ($errorRange as $pos => $line) {
                        $errorRange[$pos] = ++$lineNumber . ': ' . $line;
                    }

                    $message[] = sprintf(
                        "\tSource excerpt (evaluated code, lines %d-%d; cached file: %s):",
                        $start + 1,
                        $end + 1,
                        $filename
                    );
                    foreach ($errorRange as $line) {
                        $message[] = "\t\t" . $line;
                    }
                }
            }
        }

        return $message;
    }
}
