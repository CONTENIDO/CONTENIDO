<?php

/**
 * This file contains the main class for the plugin content allocation.
 *
 * @package    Plugin
 * @subpackage CronjobOverview
 * @author     Rusmir Jusufovic
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

plugin_include('repository', 'custom/FrontendNavigation.php');

/**
 * Main class for cronjob overview
 *
 * @package    Plugin
 * @subpackage CronjobOverview
 */
class Cronjobs
{
    public const CRONTAB_FILE = 'crontab.txt';

    public const JOB_FILE_EXT = '.job';

    public const LOG_FILE_EXT = '.log';

    /**
     * @var string[]
     * @since CONTENIDO 4.11.0-alpha
     */
    private const NON_CRONJOB_FILES = [
        'index.php',
    ];
    protected string $phpFile = '';

    /** Path to the cronjob Directory */
    protected string $cronjobDirectory = '';

    /** Path to the cronlog Directory */
    protected mixed $cronlogDirectory = '';

    /**
     * Cronjobs constructor.
     */
    public function __construct(string $phpFile = '')
    {
        $this->phpFile = $phpFile;
        $cfg = cRegistry::getConfig();
        $this->cronjobDirectory = cRegistry::getBackendPath() . $cfg['path']['cronjobs'];
        $this->cronlogDirectory = (string) $cfg['path']['contenido_cronlog'];
    }

    /**
     * Return the name of file
     */
    public function getFile(): string
    {
        return $this->phpFile;
    }

    /**
     * Get the directory path of cronjobs
     */
    public function getCronjobDirectory(): string
    {
        return $this->cronjobDirectory;
    }

    /**
     * Get the directory path of cronlog
     */
    public function getCronlogDirectory(): string
    {
        return $this->cronlogDirectory;
    }

    /**
     * Get date of last execution of cronjob
     *
     * @return string Date formatted as ''d.m.Y H:i:s'' or empty string
     * @throws cInvalidArgumentException
     */
    public function getDateLastExecute(): string
    {
        $timestamp = '';
        $filename = $this->cronlogDirectory . $this->phpFile . self::JOB_FILE_EXT;
        if (cFileHandler::exists($filename)) {
            if (($timestamp = cFileHandler::read($filename))) {
                return date('d.m.Y H:i:s', $timestamp);
            }
        }

        return $timestamp;
    }

    /**
     * Get the contents of the crontab.txt file
     *
     * @return string Content of the file or empty string
     * @throws cInvalidArgumentException
     */
    public function getContentsCrontabFile(): string
    {
        $filename = $this->cronlogDirectory . self::CRONTAB_FILE;
        if (cFileHandler::exists($filename)) {
            return (string) cFileHandler::read($filename);
        } else {
            return '';
        }
    }

    /**
     * Save the data to crontab.txt file
     *
     * @throws cInvalidArgumentException
     */
    public function saveCrontabFile(string $data): bool
    {
        return cFileHandler::write($this->cronlogDirectory . self::CRONTAB_FILE, $data);
    }

    /**
     * Set the execute-time to $this->_phpFile.job file.
     *
     * @throws cInvalidArgumentException
     */
    public function setRunTime(int $timestamp): void
    {
        cFileHandler::write($this->cronlogDirectory . $this->phpFile . self::JOB_FILE_EXT, $timestamp);
    }

    /**
     * Get the last lines of log file
     *
     * @throws cInvalidArgumentException
     */
    public function getLastLines(int $lines = 25): string
    {
        $filename = $this->cronlogDirectory . $this->phpFile . self::LOG_FILE_EXT;
        if (cFileHandler::exists($filename)) {
            $content = cFileHandler::readAsArray($filename);
            $number = count($content);
            $pos = $number - $lines;
            if ($pos < 0) {
                $lines += $pos;
                $pos = 0;
            }

            return implode('<br>', array_slice($content, $pos, $lines));
        }

        return '';
    }

    /**
     * Exist the file and is it a php file
     */
    public function existFile(): bool
    {
        $filename = $this->cronjobDirectory . $this->phpFile;
        if (!cFileHandler::exists($filename) && !is_dir($filename)) {
            return false;
        } elseif ($this->isPhpFile($filename)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get all Cronjobs in directory cronjobs from contenido
     */
    public function getAllCronjobs(): array
    {
        $retArray = [];

        if (is_dir($this->cronjobDirectory)) {
            // get only files
            if (false !== ($handle = cDirHandler::read($this->cronjobDirectory, false, false, true))) {
                foreach ($handle as $file) {
                    if (cFileHandler::fileNameIsDot($file) === false
                        && $this->isPhpFile($file) && $this->isCronjobFile($file)) {
                        $retArray[] = $file;
                    }
                }
            }
        }

        asort($retArray);

        return $retArray;
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    private function isPhpFile(string $filename): bool
    {
        return cString::getPartOfString($filename, -4) === '.php';
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    private function isCronjobFile(string $filename): bool
    {
        return !in_array($filename, self::NON_CRONJOB_FILES, true);
    }

}
