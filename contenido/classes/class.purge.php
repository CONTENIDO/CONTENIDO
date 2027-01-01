<?php

/**
 * This file contains the system purge class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     Munkh-Ulzii Balidar
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * CONTENIDO cSystemPurge class to reset some data and files
 *
 * @package    Core
 * @subpackage Backend
 */
class cSystemPurge
{
    private cPermission $permission;

    private array $cfg;

    private array $cfgClient;

    /**
     * @var string[] These directories should not be deleted.
     */
    private array $dirsExcluded = [
        'code',
        'templates_c'
    ];

    /**
     * @var string[] These directories and the included files should not be cleared.
     */
    private array $dirsExcludedWithFiles = [
        '.',
        '..',
        '.svn',
        '.cvs',
        '.htaccess',
        '.git',
        '.gitignore',
        '.keep',
    ];

    /**
     * @var string[]
     */
    private array $logFileTypes = [
        'txt'
    ];

    /**
     * @var string[]
     */
    private array $cronjobFileTypes = [
        'job'
    ];

    /**
     * Constructor to create an instance of this class.
     */
    public function __construct()
    {
        $this->permission = cRegistry::getPerm();
        $this->cfg = cRegistry::getConfig();
        $this->cfgClient = cRegistry::getClientConfig();

        // check and set the system directories to exclude from purge
        $dirsToExcludeWithFiles = getSystemProperty('system', 'purge-dirstoexclude-withfiles');
        $aDirsToExcludeWithFiles = array_map('trim', explode(',', $dirsToExcludeWithFiles));
        if (count($aDirsToExcludeWithFiles) < 1 || empty($aDirsToExcludeWithFiles[0])) {
            $aDirsToExcludeWithFiles = $this->dirsExcludedWithFiles;
            setSystemProperty(
                'system',
                'purge-dirstoexclude-withfiles',
                implode(',', $aDirsToExcludeWithFiles)
            );
        }

        $this->dirsExcludedWithFiles = $aDirsToExcludeWithFiles;
    }

    /**
     * Deletes the PHP files in cms/cache/code.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function resetClientConCode(int $clientId): bool
    {
        $clientCfg = cRegistry::getClientConfig($clientId);
        $codePath = $clientCfg['code']['path'];

        if (cFileHandler::exists($codePath) === false) {
            return false;
        }

        if (!$this->permission->isClientAdmin($clientId) && !$this->permission->isSysadmin()) {
            return false;
        }

        /* @var $file SplFileInfo */
        foreach (new DirectoryIterator($codePath) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                if (!cFileHandler::remove($file->getPathname())) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Reset the table con_cat_art for a client.
     *
     * @param int $clientId
     * @return bool
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function resetClientConCatArt(int $clientId): bool
    {
        $db = cRegistry::getDb();

        if ($this->permission->isClientAdmin($clientId) || $this->permission->isSysadmin()) {
            $db->query(
                'UPDATE
                    ' . cDb::getTableName('cat_art') . ' cca,
                    ' . cDb::getTableName('cat') . ' cc,
                    ' . cDb::getTableName('art') . ' ca
                SET
                    cca.createcode=1
                WHERE
                    cc.idcat = cca.idcat
                    AND ca.idart = cca.idart
                    AND cc.idclient = ' . $clientId . '
                    AND ca.idclient = ' . $clientId
            );

            return $db->getErrorMessage() == '';
        } else {
            return false;
        }
    }

    /**
     * Reset the table con_inuse.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function resetConInuse(): bool
    {
        $db = cRegistry::getDb();

        if ($this->permission->isSysadmin()) {
            $db->query('DELETE FROM `%s`', cDb::getTableName('inuse'));

            return $db->getErrorMessage() == '';
        } else {
            return false;
        }
    }

    /**
     * Clear the cache directory for a client.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearClientCache(int $clientId): bool
    {
        if ($this->permission->isClientAdmin($clientId) || $this->permission->isSysadmin()) {
            $cacheDir = $this->cfgClient[$clientId]['cache']['path'];
            if (cDirHandler::exists($cacheDir)) {
                return $this->clearDir($cacheDir, $cacheDir);
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clear the cache directory for a client.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearClientHistory(int $clientId, bool $keep, int $fileNumber): bool
    {
        if ($this->permission->isClientAdmin($clientId) || $this->permission->isSysadmin()) {
            $versionDir = $this->cfgClient[$clientId]['version']['path'];
            if (cDirHandler::exists($versionDir)) {
                $tmpFile = [];
                $this->clearDir($versionDir, $versionDir, $keep, $tmpFile);
                if (count($tmpFile) > 0) {
                    foreach ($tmpFile as $sKey => $aFiles) {
                        // sort the history files with filename
                        array_multisort($tmpFile[$sKey]);

                        $count = count($tmpFile[$sKey]);
                        // find the total number to delete
                        $countDelete = ($count <= $fileNumber) ? 0 : ($count - $fileNumber);
                        // delete the files
                        for ($i = 0; $i < $countDelete; $i++) {
                            if (
                                cFileHandler::exists($tmpFile[$sKey][$i])
                                && cFileHandler::writeable($tmpFile[$sKey][$i])
                            ) {
                                unlink($tmpFile[$sKey][$i]);
                            }
                        }
                    }
                }

                return true;
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clear the clients content versioning.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearClientContentVersioning(int $clientId): bool
    {
        if ($this->permission->isClientAdmin($clientId) || $this->permission->isSysadmin()) {
            $artLangVersionColl = new cApiArticleLanguageVersionCollection();
            $artLangVersionColl->deleteByWhereClause('idartlangversion != 0');

            $contentVersionColl = new cApiContentVersionCollection();
            $contentVersionColl->deleteByWhereClause('idcontentversion != 0');

            $metaTagVersionColl = new cApiMetaTagVersionCollection();
            $metaTagVersionColl->deleteByWhereClause('idmetatagversion != 0');

            return true;
        } else {
            return false;
        }
    }

    /**
     * Clear client log file.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearClientLog(int $clientId): bool
    {
        if ($this->permission->isClientAdmin($clientId) || $this->permission->isSysadmin()) {
            $logDir = $this->cfgClient[$clientId]['log']['path'];
            if (cDirHandler::exists($logDir)) {
                return $this->emptyFile($logDir, $this->logFileTypes);
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clear CONTENIDO log files.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearConLog(): bool
    {
        $logDir = $this->cfg['path']['contenido_logs'];
        if ($this->permission->isSysadmin()) {
            if (cDirHandler::exists($logDir)) {
                return $this->emptyFile($logDir, $this->logFileTypes);
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clear the cronjob directory.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearConCronjob(): bool
    {
        $cronjobDir = $this->cfg['path']['contenido_cronlog'];
        if ($this->permission->isSysadmin()) {
            if (cDirHandler::exists($cronjobDir)) {
                return $this->emptyFile($cronjobDir, $this->cronjobFileTypes);
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clear the cache directory for a client.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearConCache(): bool
    {
        $cacheDir = $this->cfg['path']['contenido_cache'];
        if ($this->permission->isSysadmin()) {
            if (cDirHandler::exists($cacheDir)) {
                return $this->clearDir($cacheDir, $cacheDir);
            }
            return false;
        } else {
            return false;
        }
    }

    /**
     * Clears the article cache of the article which is defined by the given parameters.
     *
     * @param int $articleLanguageId The idartlang of the article
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function clearArticleCache(int $articleLanguageId)
    {
        $client = cRegistry::getClientId();

        $artLang = new cApiArticleLanguage($articleLanguageId);
        $idlang = $artLang->get('idlang');
        $idart = $artLang->get('idart');
        $art = new cApiArticle($idart);
        $clientId = $art->get('idclient');

        $catArtColl = new cApiCategoryArticleCollection();
        $catArtColl->select('idart=' . $idart);
        while ($item = $catArtColl->next()) {
            $codeFile = sprintf(
                '%s.%s.%s.php',
                $this->cfgClient[$client]['code']['path'] . $clientId,
                $idlang,
                $item->get('idcatart')
            );
            if (cFileHandler::exists($codeFile)) {
                cFileHandler::remove($codeFile);
            }
        }
    }

    /**
     * Delete all files and subdirectories in a directory.
     *
     * @param string $tmpDirPath Root directory not deleted
     * @param bool $keep [optional]
     * @param array $tmpFileList [optional] Files are temporarily saved
     * @throws cInvalidArgumentException
     */
    public function clearDir(string $dirPath, string $tmpDirPath, bool $keep = false, array &$tmpFileList = []): bool
    {
        if (cDirHandler::exists($dirPath) && false !== ($handle = cDirHandler::read($dirPath))) {
            $bCanDelete = false;
            $tmp = str_replace(['/', '..'], '', $dirPath);
            foreach ($handle as $file) {
                if (!in_array($file, $this->dirsExcludedWithFiles)) {
                    $filePath = $dirPath . '/' . $file;
                    $filePath = str_replace('//', '/', $filePath);
                    if (cDirHandler::exists($filePath)) {
                        $this->clearDir($filePath, $tmpDirPath, $keep, $tmpFileList);
                    } else {
                        if ($keep === false) {
                            cFileHandler::remove($filePath);
                        } else {
                            $tmpFileList[$tmp][] = $filePath;
                        }
                    }
                }
            }

            $dirs = explode('/', $dirPath);
            if (end($dirs) == '') {
                array_pop($dirs);
            }
            $dirName = end($dirs);

            if (
                str_replace(['/', '..'], '', $dirPath) != str_replace(['/', '..'], '', $tmpDirPath)
                && $keep === false
            ) {
                // check if directory contains reserved files folders
                $bCanDelete = true;
                $dirContent = cDirHandler::read($dirPath);
                foreach ($dirContent as $sContent) {
                    if (
                        in_array($sContent, $this->dirsExcludedWithFiles)
                        || in_array($dirContent, $this->dirsExcluded)
                    ) {
                        $bCanDelete = false;
                        break;
                    }
                }
                if (
                    $bCanDelete
                    && in_array($dirName, $this->dirsExcluded)
                ) {
                    $bCanDelete = false;
                }
            }
            // reserved files or folders, do not delete
            if ($bCanDelete) {
                cDirHandler::remove($dirPath);
            }

            return true;
        } else {
            return false;
        }
    }

    /**
     * Empty a file content.
     *
     * @throws cInvalidArgumentException
     */
    public function emptyFile(string $dirPath, array $types): bool
    {
        $count = 0;
        $countCleared = 0;

        if (cDirHandler::exists($dirPath) && false !== ($handle = cDirHandler::read($dirPath))) {
            foreach ($handle as $file) {
                $fileParts = explode('.', $file);
                $fileExt = trim(end($fileParts));

                if ($file != '.' && $file != '..' && in_array($fileExt, $types)) {
                    $filePath = $dirPath . '/' . $file;

                    if (cFileHandler::exists($filePath) && cFileHandler::writeable($filePath)) {
                        $count++;

                        if (cFileHandler::truncate($filePath)) {
                            $countCleared++;
                        }
                    }
                }
            }

            // true if all files are cleaned
            return $count == $countCleared;
        }

        return false;
    }

    /**
     * Get frontend directory name for a client.
     */
    public function getClientDir(int $clientId): string
    {
        return $this->cfgClient[$clientId]['path']['frontend'];
    }

    /**
     * Set log file types.
     */
    public function setLogFileTypes(array $types)
    {
        foreach ($types as $type) {
            $this->logFileTypes[] = $type;
        }
    }

    /**
     * Set cronjob file types.
     */
    public function setCronjobFileTypes(array $types)
    {
        foreach ($types as $type) {
            $this->cronjobFileTypes[] = $type;
        }
    }
}
