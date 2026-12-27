<?php

/**
 * This file contains the layout synchronizer class.
 *
 * @package    Core
 * @subpackage LayoutHandler
 * @author     Rusmir Jusufovic
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class synchronizes layouts from filesystem to database table.
 *
 * @package    Core
 * @subpackage LayoutHandler
 */
class cLayoutSynchronizer
{
    protected array $cfg;

    protected array $cfgClient;

    protected int $languageId;

    protected int $clientId;

    private array $_outputMessage = [];

    /**
     * Constructor to create an instance of this class.
     *
     * @param array $cfg The CONTENIDO configuration array
     */
    public function __construct(array $cfg, array $cfgClient, int $languageId, int $clientId)
    {
        $this->cfg = $cfg;
        $this->cfgClient = $cfgClient;
        $this->languageId = $languageId;
        $this->clientId = $clientId;
    }

    /**
     * Add a Layout to table or update a layout
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    private function addOrUpdateLayout(string $dir, string $oldLayoutName, string $newLayoutName): void
    {
        // if layout don't exist in the $cfg['tab']['lay'] table.
        if (!$this->existsInTable($oldLayoutName)) {
            // add new Layout in db-table
            $layoutCollection = new cApiLayoutCollection();
            $layoutCollection->create($newLayoutName, $this->clientId, $newLayoutName);

            // make a layout file if not exist
            if (!cFileHandler::exists($dir . $newLayoutName . '/' . $newLayoutName . '.html')) {
                cFileHandler::write($dir . $newLayoutName . '/' . $newLayoutName . '.html', '');
            }

            // set output message
            $this->_outputMessage['info'][] = sprintf(i18n("Layout synchronization successful: %s"), $newLayoutName);
        } elseif ($oldLayoutName != $newLayoutName) {
            // update the name of the layout
            $this->updateModulnameInDb($oldLayoutName, $newLayoutName);
        }
    }

    /**
     * Update the name of layout (if the name not allows)
     *
     * @param string $oldName Old name
     * @param string $newName New module name
     * @throws cDbException|cException
     */
    private function updateModulnameInDb(string $oldName, string $newName): void
    {
        $oLayColl = new cApiLayoutCollection();
        $oLayColl->select("`alias` = '" . $oLayColl->escape($oldName) . "' AND `idclient` = " . $this->clientId);
        if (($oLay = $oLayColl->next()) !== false) {
            $oLay->set('alias', $newName);
            $oLay->store();
        }
    }

    /**
     * Rename the directory and files
     */
    private function renameFileAndDir(string $dir, string $dirNameOld, string $dirNameNew): bool
    {
        if (!rename($dir . $dirNameOld, $dir . $dirNameNew)) {
            return false;
        }

        $this->renameFiles($dir, $dirNameOld, $dirNameNew);

        return true;
    }

    /**
     * Exist the layout in db-table
     *
     * @param string $alias layout name
     * @throws cDbException
     */
    private function existsInTable(string $alias): bool
    {
        // Select all modules with the same name by client id
        $oLayColl = new cApiLayoutCollection();
        $ids = $oLayColl->getIdsByWhereClause("`alias` = '" . $oLayColl->escape($alias) . "' AND `idclient` = " . $this->clientId);
        return count($ids) > 0;
    }

    /**
     * Rename the Layout
     *
     * @param string $dir Path to client layout-directory $dir
     * @param string $oldLayoutName Layout name in file directory
     * @param string $newLayoutName Clear layout name
     */
    private function renameFiles(string $dir, string $oldLayoutName, string $newLayoutName): void
    {
        if (cFileHandler::exists($dir . $newLayoutName . '/' . $oldLayoutName . '.html')) {
            rename($dir . $newLayoutName . '/' . $oldLayoutName . '.html', $dir . $newLayoutName . '/' . $newLayoutName . '.html');
        }
    }

    /**
     * Update the con_mod, the field lastmodified
     *
     * @param int $timestamp Timestamp of last modification
     * @param int $layoutId Id of layout
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function setLastModified(int $timestamp, int $layoutId): void
    {
        $oLay = new cApiLayout($layoutId);
        if ($oLay->isLoaded()) {
            $oLay->set('lastmodified', date('Y-m-d H:i:s', $timestamp > 0 ? $timestamp : null));
            $oLay->store();
        }
    }

    /**
     * Compare file change timestamp and the timestamp in ['tab']['lay'].
     * If file had changed make new code :conGenerateCodeForAllArtsUsingMod
     *
     * @throws cDbException|cInvalidArgumentException|cException
     */
    private function compareFileAndLayoutTimestamp(): void
    {
        // get all layouts from client
        $sql = sprintf(
            "SELECT UNIX_TIMESTAMP(lastmodified) AS lastmodified, alias, name, description, idlay FROM `%s` WHERE idclient = %d",
            cDb::getTableName('lay'),
            $this->clientId
        );
        $dir = $this->cfgClient[$this->clientId]['layout']['path'];

        $db = cRegistry::getDb();
        $db->query($sql);
        while ($db->nextRecord()) {
            $lastmodified = $db->f('lastmodified');

            // exist layout directory
            if (cDirHandler::exists($dir . $db->f('alias') . '/')) {
                if (cFileHandler::exists($dir . $db->f('alias') . '/' . $db->f('alias') . '.html')) {
                    $lastmodifiedLayout = filemtime($dir . $db->f('alias') . '/' . $db->f('alias') . '.html');

                    // update layout data
                    if ($lastmodified < $lastmodifiedLayout) {
                        // update field lastmodified in table lay
                        $this->setLastModified((int) $lastmodifiedLayout, (int) $db->f('idlay'));
                        $layoutHandler = new cLayoutHandler($db->f('idlay'), ' ', $this->cfg, $this->languageId);
                        // Update CODE table
                        conGenerateCodeForAllartsUsingLayout($db->f('idlay'));
                        $this->_outputMessage['info'][] = i18n("Layout synchronization successful: ") . $db->f('name');
                    }
                }
            } else {
                $oLayout = new cApiLayout($db->f('idlay'));

                // is layout in use
                $layoutHandler = new cLayoutHandler($db->f('idlay'), '', $this->cfg, $this->languageId);
                if ($oLayout->isInUse()) {
                    // make layout file
                    $layoutHandler->saveLayout('');
                    $this->_outputMessage['info'][] = i18n("Layout synchronization successful, created: ") . $db->f('name');
                } elseif ($layoutHandler->eraseLayout()) {
                    // if not in use delete layout
                    layDeleteLayout($db->f('idlay'));
                    $this->_outputMessage['info'][] = i18n("Layout synchronization successful, deleted: ") . $db->f('name');
                } else {
                    $this->_outputMessage['error'][] = i18n("Synchronization failed could not delete layout: ") . $db->f('name');
                }
            }
        }
    }

    /**
     */
    private function showOutputMessage(): void
    {
        $emptyMessage = true;
        $notification = new cGuiNotification();
        foreach ($this->_outputMessage as $typ) {
            foreach ($typ as $message) {
                $emptyMessage = false;
                // show display massage
                $notification->displayNotification($typ, $message);
            }
        }
        if ($emptyMessage) {
            $notification->displayNotification('info', i18n("Synchronization successful!"));
        }
    }

    /**
     * Synchronize the Layout directory with the lay-table und the lay-table with directory.
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function synchronize(): bool
    {
        // update file and layout
        $this->compareFileAndLayoutTimestamp();

        // get the path to clients layouts
        $dir = $this->cfgClient[$this->clientId]['layout']['path'];

        // is/exist directory
        if (!cDirHandler::exists($dir)) {
            return false;
        }

        $files = cDirHandler::read($dir);
        if ($files === false) {
            return false;
        }

        foreach ($files as $file) {
            // skip dirs to exclude
            // @todo should use setting for dirs to exclude
            if (cFileHandler::fileNameBeginsWithDot($file)) {
                continue;
            }

            // skip entries that are no directories
            if (!cDirHandler::exists($dir . $file . '/')) {
                continue;
            }

            $newFile = cString::toLowerCase(cString::cleanURLCharacters($file));

            if ($newFile == $file) {
                // dir is ok
                $this->addOrUpdateLayout($dir, $file, $newFile);
                continue;
            }

            // dir not ok (with not allowed characters)
            if (cDirHandler::exists($dir . $newFile) && cString::toLowerCase($file) != $newFile) {
                // exist the new dir name after clean?
                // make new dirname
                $newDirName = $newFile . cString::getPartOfString(md5(time() . rand(0, time())), 0, 4);
                // rename
                if ($this->renameFileAndDir($dir, $file, $newDirName)) {
                    $this->addOrUpdateLayout($dir, $file, $newDirName);
                }

                continue;
            }

            // $newFile (dir) not exist
            // rename dir old
            if ($this->renameFileAndDir($dir, $file, $newFile)) {
                $this->addOrUpdateLayout($dir, $file, $newFile);
            }
        }

        $this->showOutputMessage();

        return true;
    }
}
