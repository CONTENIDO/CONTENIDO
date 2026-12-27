<?php

/**
 * This file contains the Extractor for plugin archive files
 *
 * @package    Plugin
 * @subpackage PluginManager
 * @author     Frederic Schneider
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Extractor for plugin archive files
 *
 * @package    Plugin
 * @subpackage PluginManager
 * @author     Frederic Schneider
 */
class PimPluginArchiveExtractor
{
    /**
     * The extractor instance.
     */
    protected ZipArchive $extractor;

    /**
     * The temp dir
     */
    protected string $tempDir = '';

    /**
     * The archive file
     */
    protected string $source = '';

    /**
     * The destination path
     */
    protected string $destination = '';

    /**
     * The absolute path
     */
    protected string $absolutePath = '';

    /**
     * Constructor of ArchiveExtractor, load the file list
     *
     * @param string $source path to the temp directory
     * @param string $filename name of zip archive
     * @throws cException if the source file does not exist or zip archive
     *      could not be opened
     */
    public function __construct(string $source, string $filename)
    {
        // initializing ziparchive
        $this->extractor = new ZipArchive();

        // path to temp directory
        $this->tempDir = $source;

        // temp directory with zip archive
        $this->source = $source . $filename;

        if (cFileHandler::exists($source)) {
            // Set the absolute path to the plugin manager directory
            $this->absolutePath = PimPluginHelper::getPluginFolderPath('pim');

            // open the zip archive
            $result = $this->extractor->open($this->source);
            if ($result !== true) {
                $message = ['Could not open zip archive `' . $filename . '`.'];
                $resultMsg = $this->openErrorToMessage($result);
                if (!empty($resultMsg)) {
                    $message[] = 'Reason: ' . $resultMsg;
                }
                throw new cException(implode(' ', $message));
            }
            $this->validateArchive($filename);
        } else {
            throw new cException('Source file does not exists');
        }
    }

    public function closeArchive(): void
    {
        $this->extractor->close();
    }

    /**
     * Sets the path where the extractor extracts the archive files
     *
     * @param string $destination string
     * @throws cException if the destination path cannot set (directory is not writable)
     * @throws cException if the defined destination already exists
     */
    public function setDestinationPath(string $destination): void
    {
        if (!cDirHandler::exists($destination)) {
            $makeDirectory = mkdir($destination, cDirHandler::getDefaultPermissions());
            if (!$makeDirectory) {
                throw new cException('Can not set destination path: directory is not writable');
            }
            $this->destination = $destination;
        } else {
            throw new cException('Destination already exists');
        }
    }

    /**
     * Extracts the whole archive
     *
     * @throws cException if the extraction failed
     */
    public function extractArchive(): void
    {
        if ($this->destination != '') {
            $this->extractor->extractTo($this->destination);
        } else {
            throw new cException('Extraction failed: no destination path set');
        }
    }

    /**
     * Extracts a specific file from the archive and return its content to use it in a variable
     *
     * @param string $filename
     * @param bool $content [optional] whether to return the content or just the
     *      dir and filename of the extracted file
     * @return string content of the extracted file or dir and filename of extracted File
     */
    public function extractArchiveFileToVariable(string $filename, bool $content = true): string
    {
        $this->extractor->extractTo($this->tempDir, $filename);
        if ($content) {
            return file_get_contents($this->tempDir . $filename);
        } else {
            return $this->tempDir . $filename;
        }
    }

    /**
     * Destroy temporary plugin files (plugin.xml, plugin_install.sql and files at CONTENIDO temp dir)
     *
     * @throws cInvalidArgumentException
     */
    public function destroyTempFiles(): void
    {
        // remove plugin.xml if exists
        if (cFileHandler::exists($this->tempDir . PimPluginHelper::PLUGIN_CONFIG_FILENAME)) {
            cFileHandler::remove($this->tempDir . PimPluginHelper::PLUGIN_CONFIG_FILENAME);
        }

        // remove plugin_install.sql if exists
        if (cFileHandler::exists($this->tempDir . PimPluginHelper::PLUGIN_INSTALL_FILENAME)) {
            cFileHandler::remove($this->tempDir . PimPluginHelper::PLUGIN_INSTALL_FILENAME);
        }

        // remove temporary plugin dir if exists
        if (cFileHandler::exists($this->source)) {
            cFileHandler::remove($this->source);
        }
    }

    /**
     * Validates the archive, following cases will lead to an error.
     * - Archive is empty
     * - Archive does not contain the plugin.xml
     * - Archive contains the plugin folder, e.g. plugin_name.zip contains `plugin_name`
     *
     * @throws cException
     */
    private function validateArchive(string $filename): void
    {
        $filenameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);

        if ($this->extractor->numFiles === 0) {
            throw new cException(
                sprintf('Archive validation failed: Empty archive `%s`.', $filename)
            );
        } elseif ($this->extractor->locateName(PimPluginHelper::PLUGIN_CONFIG_FILENAME) === false) {
            throw new cException(
                sprintf('Archive validation failed: No plugin.xml found in archive `%s`.', $filename)
            );
        } elseif ($this->extractor->getNameIndex(0) === $filenameWithoutExt) {
            throw new cException(
                sprintf(
                    'Archive validation failed: Archive `%s` contains plugin folder `%s`.',
                    $filename, $filenameWithoutExt
                )
            );
        }
    }

    /**
     * Returns the error message for a ZipArchive::open() result.
     *
     * @param bool|int $result The result from a ZipArchive::open() call
     * @return string The error message or empty string.
     */
    private function openErrorToMessage(bool|int $result): string
    {
        // We may not need all the error codes, they are here for the sake of completeness.
        return match ($result) {
            ZipArchive::ER_EXISTS => 'File already exists.',
            ZipArchive::ER_INCONS => 'Zip archive inconsistent.',
            ZipArchive::ER_INVAL => 'Invalid argument.',
            ZipArchive::ER_MEMORY => 'Malloc failure.',
            ZipArchive::ER_NOENT => 'No such file.',
            ZipArchive::ER_NOZIP => 'Not a zip archive.',
            ZipArchive::ER_OPEN => 'Can\'t open file.',
            ZipArchive::ER_READ => 'Read error.',
            ZipArchive::ER_SEEK => 'Seek error.',
            default => '',
        };
    }
}
