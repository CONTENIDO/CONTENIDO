<?php

/**
 * This file contains the upgrade job 2.
 *
 * @package    Setup
 * @subpackage UpgradeJob
 * @author     Murat Purc <murat@purc>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

$cfg = cRegistry::getConfig();
checkAndInclude($cfg['path']['contenido'] . 'includes/functions.api.string.php');

/**
 * Upgrade job 2.
 * Runs the upgrade job to takeover new module concept.
 *
 * @package    Setup
 * @subpackage UpgradeJob
 */
class cUpgradeJob_0002 extends cUpgradeJobAbstract
{

    public $maxVersion = '4.9.0-alpha1';

    private cDb $jobDb;
    /** @var int[] */
    private array $languageIds;

    public function __construct(cDb $db, $cfg, $cfgClient, $version)
    {
        parent::__construct($db, $cfg, $cfgClient, $version);

        $languageCollection = new cApiLanguageCollection();
        $this->languageIds = array_map('intval', $languageCollection->getAllIds());
        $this->jobDb = cRegistry::getDb();
    }

    /**
     * This method will transfer the moduls from cDb::getTableName('mod') to the file system.
     */
    private function convertModulesToFile(int $clientId): void
    {
        $moduleHandler = new cModuleHandler();

        $db = getSetupMySQLDBConnection();
        $modulesTable = cDb::getTableName('mod');
        $db->query("SELECT * FROM `%s` WHERE `idclient` = %d ORDER BY `idmod`", $modulesTable, $clientId);

        while ($db->nextRecord()) {
            // init the ModulHandler with all data of the module, inclusive client
            $moduleHandler->initWithDatabaseRow($db);

            // make new module only if modul not exist in directory
            if (!$moduleHandler->modulePathExists()) {
                // we need no error handling here because module could still exist from previous version
                if ($moduleHandler->createModule($db->f('input'), $db->f('output'))) {
                    // save module translation
                    $this->saveTranslations($clientId, (int) $db->f('idmod'));
                }
            }
        }

        // update input and output fields
        $sql = sprintf("UPDATE `%s` SET input = '', output = '' WHERE idclient = %d", $modulesTable, $clientId);
        $db->query($sql);
    }

    public function _execute()
    {
        // NOTE: Use globals here!
        global $cfg, $client, $lang, $cfgClient;

        if ($this->_setupType != 'upgrade') {
            return;
        }

        $clientsTable = cDb::getTableName('clients');

        $this->_oDb->query("SHOW COLUMNS FROM `%s` LIKE 'frontendpath'", $clientsTable);
        if ($this->_oDb->numRows() != 0) {
            $this->_oDb->query("SELECT * FROM `%s`", $clientsTable);

            while ($this->_oDb->nextRecord()) {
                updateClientCache($this->_oDb->f('idclient'), $this->_oDb->f('htmlpath'), $this->_oDb->f('frontendpath'));
            }

            $this->_oDb->query(
                "ALTER TABLE `%s` DROP COLUMN `htmlpath`, DROP COLUMN `frontendpath`", $clientsTable
            );
        }

        $cfgClient = updateClientCache();

        $clientBackup = $client;
        $langBackup = $lang;

        $db2 = getSetupMySQLDBConnection();

        // Update module aliases
        $modulesTable = cDb::getTableName('mod');
        $this->_oDb->query("SELECT * FROM `%s`", $modulesTable);
        while ($this->_oDb->nextRecord()) {
            $newName = cString::toLowerCase(cModuleHandler::getCleanName($this->_oDb->f('name')));
            $sql = $db2->prepare("UPDATE `%s` SET `alias` = '%s' WHERE `idmod` = %d", $modulesTable, $newName, $this->_oDb->f('idmod'));
            $db2->query($sql);
        }

        // Update layout aliases
        $layoutsTable = cDb::getTableName('lay');
        $this->_oDb->query("SELECT * FROM `%s`", $layoutsTable);
        while ($this->_oDb->nextRecord()) {
            $newName = cModuleHandler::getCleanName(cString::toLowerCase($this->_oDb->f('name')));
            $sql = $db2->prepare("UPDATE `%s` SET `alias` = '%s' WHERE `idlay` = %d", $layoutsTable, $newName, $this->_oDb->f('idlay'));
            $db2->query($sql);
        }

        // Makes the new concept of modules (save the modules to the file) save the translation
        foreach (array_keys($cfgClient) as $_clientId) {
            $_clientId = (int) $_clientId;
            if ($_clientId === 0) {
                continue;
            }

            $client = $_clientId; // this should work for all clients now

            // Save all modules from db-table to the filesystem if exists
            $this->_oDb->query("SHOW COLUMNS FROM `%s` LIKE 'output'", $modulesTable);
            if ($this->_oDb->numRows() > 0) {
                $this->convertModulesToFile($client);
            }

            // Save all layouts from db-table to the filesystem if exists
            $this->_oDb->query("SHOW COLUMNS FROM `%s` LIKE 'code'", $layoutsTable);
            if ($this->_oDb->numRows() > 0) {
                cLayoutHandler::upgrade($this->_oDb, $cfg, $client);
            }
        }

        $client = $clientBackup;
        $lang = $langBackup;
    }

    /**
     * Save the hole translations for an idmod and lang.
     * Function extracted from {@see cModuleFileTranslation}.
     *
     * @throws cDbException|cException
     */
    private function saveTranslations(int $clientId, int $moduleId): void
    {
        $moduleFileTranslation = new cModuleFileTranslation($moduleId);

        foreach ($this->languageIds as $languageId) {
            $sql = $this->jobDb->prepare(
                'SELECT * FROM `%s` WHERE `idlang` = %d AND `idmod` = %d',
                cDb::getTableName('mod_translations'),
                $languageId,
                $moduleId
            );
            $this->jobDb->query($sql);

            $moduleFileTranslation::$fileName = $moduleFileTranslation->composeTranslationFileName($clientId, $languageId);

            $translations = [];
            while ($this->jobDb->nextRecord()) {
                $original = $this->convertTranslation($this->jobDb->f('original'));
                $translation = $this->convertTranslation($this->jobDb->f('translation'));
                $translations[$original] = $translation;
            }

            $text = $moduleFileTranslation->readInput() . $moduleFileTranslation->readOutput();

            if (preg_match_all('/mi18n\((["\'])(.*?)\1\)/s', $text, $matches)) {
                foreach ($matches[2] as $translation) {
                    if (!isset($translations[$translation])) {
                        $translations[$translation] = $translation;
                    }
                }
            }

            if (count($translations) != 0) {
                if (!$moduleFileTranslation->saveTranslationArray($translations)) {
                    cWarning(__FILE__, __LINE__, 'Could not save translate idmod=' . $moduleId . ' !');
                }
            }
        }
    }

    private function convertTranslation(mixed $value): string
    {
        return mb_convert_encoding(urldecode(cSecurity::unFilter($value)), 'UTF-8');
    }
}
