<?php

/**
 * This file contains the module handler class.
 *
 * @todo refactor documentation
 *
 * @package    Core
 * @subpackage Backend
 * @author     Rusmir Jusufovic
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class for new module structure.
 *
 * Saves the module-input in the file "[module_alias]_input.php"
 * and the module-output in the file "[module_alias]_output.php".
 * All modules of a client are located in [frontend]/modules/.
 *
 * @package    Core
 * @subpackage Backend
 *
 * @TODO Some properties are set, if the module could be initialized properly, e.g. the `moduleName` or `modulePath`.
 *      But some functions use them and expect them to be of a specific type, e.g. `getTemplatePath()`, `getCssPath()`.
 *      They should never return values if `modulePath` is not set.
 */
class cModuleHandler
{
    /**
     * Module item instance.
     * @since CONTENIDO 4.11.0-alpha
     */
    protected ?cApiModule $module = null;

    /** Path to the module dir where are all the modules of a client (frontendpath). */
    private string $modulesPath;

    /** Path to a module directory. */
    protected ?string $modulePath = null;

    /** Id of the module. */
    protected ?int $moduleId = null;

    /** The name of the module. */
    private ?string $moduleName = null;

    /** Description of the module. */
    protected ?string $moduleDescription = null;

    /** The type of the module. */
    protected ?string $moduleType = null;

    /** The alias name of the module. */
    protected ?string $moduleAlias = null;

    /** Name/Path mapping of the module directories. */
    protected array $directories = [
        'css' => 'css/',
        'js' => 'js/',
        'template' => 'template/',
        'image' => 'image/',
        'lang' => 'lang/',
        'php' => 'php/',
    ];

    /** CONTENIDO cfg. */
    protected array $cfg;

    /** CONTENIDO cfgClient. */
    protected array $cfgClient;

    /** Id of the client. */
    protected int $clientId;

    /** The code of the module input. */
    protected string $moduleInput = '';

    /** The code of the module output. */
    protected string $moduleOutput = '';

    /** Encoding oft the site. */
    protected string $encoding;

    /**
     * Which format of encoding should be files (input/output/translation...)
     *
     * getEffectiveSetting('encoding', 'file_encoding', 'UTF-8')
     */
    protected string $fileEncoding;

    /** The id of the lang. */
    protected int $languageId;

    /**
     * Constructor to create an instance of this class.
     *
     * With this class you can create a new module, rename a module.
     * You can save an output from modules and Input in a file.
     * The save rules are [module_alias] (is unique) the files input
     * and output will be named [module_alias]_input.php,
     * and [module_alias]_output.php respectively.
     *
     * @param cApiModule|array|int $module [optional] The module instance or the module
     *      recordset array from the database or the id of the module
     * @throws cException If the module directory cannot be created
     */
    public function __construct($module = null)
    {
        $this->cfg = cRegistry::getConfig();
        $this->clientId = cRegistry::getClientId();
        $this->cfgClient = cRegistry::getClientConfig();
        $this->languageId = cRegistry::getLanguageId();
        $this->encoding = self::getEncoding();
        $this->fileEncoding = getEffectiveSetting('encoding', 'file_encoding', 'UTF-8');
        $this->moduleId = is_numeric($module) ? cSecurity::toInteger($module) : null;
        $this->modulesPath = $this->cfgClient[$this->clientId]['module']['path'];

        if (!is_null($module)) {
            $this->initByModule($module);
        }

        if (!$this->makeModuleDirectory()) {
            throw new cException('Can not create main module directory.');
        }
    }

    /**
     * Gets the encoding for the current language.
     *
     * @param int $overrideLanguageId [optional]
     * @throws cDbException|cException
     */
    public static function getEncoding(int $overrideLanguageId = 0): string
    {
        $languageId = cRegistry::getLanguageId();
        if ($overrideLanguageId > 0) {
            $languageId = $overrideLanguageId;
        }

        if ($languageId == 0) {
            // Get clients' first language as a fallback
            $clientsLangColl = new cApiClientLanguageCollection();
            $clientLanguage = $clientsLangColl->getFirstLanguageIdByClient(cRegistry::getClientId());
            if ($clientLanguage) {
                $languageId = $clientLanguage;
            }
        }

        return cSecurity::toString(cRegistry::getEncoding($languageId));
    }

    /**
     * Exist the modulname in directory.
     */
    public function modulePathExistsInDirectory(string $name): bool
    {
        return is_dir($this->cfgClient[$this->clientId]['module']['path'] . $name . '/');
    }

    /**
     * Save the content in the file, use for css/js.
     *
     * @param string $templateName
     * @param string $fileType
     * @param mixed $content The data to write. Can be either a string, an array or a stream resource.
     * @param string $saveDirectory [optional]
     * @return string|bool URL on success or false on failure
     * @throws cInvalidArgumentException
     */
    public function saveContentToFile(
        string $templateName,
        string $fileType,
        mixed $content,
        string $saveDirectory = 'cache'
    ): bool|string {
        $sSaveDirectory = $this->cfgClient[$this->clientId]['path']['frontend'] . $saveDirectory . '/';
        if (!is_dir($sSaveDirectory)) {
            return false;
        }

        $templateName = str_replace(' ', '_', $templateName);
        $templateName = cString::toLowerCase($templateName);
        $fileOperation = cFileHandler::write($sSaveDirectory . $templateName . '.' . $fileType, $content);
        if ($fileOperation === false) {
            return false;
        }
        $path = cAsset::frontend($saveDirectory . '/' . $templateName . '.' . $fileType, $this->clientId);
        $url = $this->cfgClient[$this->clientId]['path']['htmlpath'] . $path;

        // Remove protocol so CSS & JS can be displayed for HTTPS too!
        return str_replace('http://', '//', $url);
    }

    /**
     * Get the cleaned name.
     *
     * @param string $name Module name
     * @param string $defaultChar Default character
     */
    public static function getCleanName(string $name, string $defaultChar = '_'): string
    {
        // the first character of the module/layout name should be [a-zA-Z0-9]|_|-
        $name = cString::cleanURLCharacters($name);
        // get the first character
        $firstChar = cString::getPartOfString($name, 0, 1);
        if (!preg_match('/^[a-zA-Z0-9]|_|-$/', $firstChar)) {
            // replace the first character
            $name = $defaultChar . cString::getPartOfString($name, 1);
        }

        return $name;
    }

    /**
     * Initialize the variables of the class.
     */
    public function initWithDatabaseRow(?cDb $db = null): void
    {
        if (is_object($db)) {
            $this->initByModule($db->toArray());
        }
    }

    /**
     * Initialize the variables of the class.
     *
     * @param cApiModule|array|int $module [optional] The module instance or the module recordset
     *      array from the database or the id of the module
     * @throws cDbException|cException
     */
    protected function initByModule($module = null): void
    {
        if (is_numeric($module) && cSecurity::toInteger($module) <= 0) {
            return;
        } elseif (is_array($module) && empty($module)) {
            return;
        } elseif (is_object($module) && !$module instanceof cApiModule) {
            return;
        }

        if (is_numeric($module)) {
            $cApiModule = new cApiModule($module);
        } elseif (is_array($module)) {
            $cApiModule = new cApiModule();
            $cApiModule->loadByRecordSet($module);
        } else {
            $cApiModule = $module;
        }

        $this->module = $cApiModule;

        if ($cApiModule->isLoaded()) {
            $this->moduleId = cSecurity::toInteger($cApiModule->get('idmod'));
            $this->clientId = cSecurity::toInteger($cApiModule->get('idclient'));
            $this->moduleDescription = $cApiModule->get('description') ?? '';
            $this->moduleType = $cApiModule->get('type');
            $this->moduleInput = '';
            $this->moduleOutput = '';
            $this->moduleAlias = $cApiModule->get('alias');
            $this->moduleName = $cApiModule->get('name');
            $this->modulePath = $this->modulesPath . $this->moduleAlias . '/';
        }
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    public function isModuleLoaded(): bool
    {
        return $this->module instanceof cApiModule && $this->module->isLoaded();
    }

    /**
     * Get the name of the module.
     */
    public function getModuleName(): ?string
    {
        return $this->moduleName;
    }

    /**
     * Get the module Path also cms path + module + module name.
     */
    public function getModulePath(): ?string
    {
        return $this->modulePath;
    }

    /**
     * Get the template path.
     *
     * If a file is set, it will return the complete path + file.
     */
    public function getTemplatePath(string $file = ''): string
    {
        return $this->modulePath . $this->directories['template'] . $file;
    }

    /**
     * Get the css path of the module.
     */
    public function getCssPath(): string
    {
        return $this->modulePath . $this->directories['css'];
    }

    /**
     * Get the php path of the module.
     */
    public function getPhpPath(): string
    {
        return $this->modulePath . $this->directories['php'];
    }

    /**
     * Get the js path of the module.
     */
    public function getJsPath(): string
    {
        return $this->modulePath . $this->directories['js'];
    }

    /**
     * Get the main css file [module_alias].css.
     */
    public function getCssFileName(): string
    {
        return $this->moduleAlias . '.css';
    }

    /**
     * Returns random characters.
     *
     * @param int $count Number of characters
     */
    protected function getRandomCharacters(int $count): string
    {
        $micro1 = microtime();
        $rand1 = rand(0, time());
        $rand2 = rand(0, time());

        return cString::getPartOfString(md5($micro1 . $rand1 . $rand2), 0, $count);
    }

    /**
     * Check if exist a file.
     *
     * @param string $type js | template | css the directory of the file
     * @param string $fileName file name
     */
    public function existFile(string $type, string $fileName): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }
        if (!$this->directoryTypeExists($type)) {
            return false;
        }

        return cFileHandler::exists($this->modulePath . $this->directories[$type] . $fileName);
    }

    /**
     * Delete file.
     *
     * @param string $type js |template | css directory of the file
     * @param string $fileName file name
     */
    public function deleteFile(string $type, string $fileName): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        if (!$this->directoryTypeExists($type)) {
            return false;
        }

        if ($this->existFile($type, $fileName)) {
            return unlink($this->modulePath . $this->directories[$type] . $fileName);
        } else {
            return false;
        }
    }

    /**
     * Create and save a new file.
     *
     * @param string $type css | js | template directory of the file
     * @param ?string $fileName [optional] File name
     * @param string $content [optional] Content of the file
     * @return bool true on success or false on failure
     * @throws cInvalidArgumentException|cException
     */
    public function createModuleFile(string $type, ?string $fileName = null, string $content = ''): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }
        if (!$this->directoryTypeExists($type)) {
            return false;
        }

        // create a directory if not exist
        if (!$this->createModuleDirectory($type)) {
            return false;
        }

        // if not set use default filename
        if ($fileName == null || $fileName == '') {
            $fileName = $this->moduleAlias;
            $fileName = $type === 'template' ? $fileName . '.html' : $fileName . '.' . $type;
        } else {
            $fileName = cString::replaceDiacritics($fileName);
        }

        // create and save file contents
        if ($type == 'css' || $type == 'js' || $type == 'template') {
            $content = cString::recodeString($content, $this->encoding, $this->fileEncoding);
            if (!$this->isWritable($this->modulePath . $this->directories[$type] . $fileName, $this->modulePath . $this->directories[$type])) {
                return false;
            }
            if (cFileHandler::write($this->modulePath . $this->directories[$type] . $fileName, $content) === false) {
                $notification = new cGuiNotification();
                $notification->displayNotification('error', i18n("Can't make file: ") . $fileName);
                return false;
            }
        } else {
            return false;
        }

        return true;
    }

    /**
     * Rename a file.
     *
     * @param string $type css | js | template directory of the file
     * @param string $oldFileName The old name of the file
     * @param string $newFileName The new name of the file
     * @return bool true on success or false on failure
     */
    public function renameModuleFile(string $type, string $oldFileName, string $newFileName): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }
        if (!$this->directoryTypeExists($type)) {
            return false;
        }

        $newFileName = cString::replaceDiacritics($newFileName);

        if ($this->existFile($type, $newFileName)) {
            return false;
        }

        if (!$this->existFile($type, $oldFileName)) {
            return false;
        }

        return rename(
            $this->modulePath . $this->directories[$type] . $oldFileName,
            $this->modulePath . $this->directories[$type] . $newFileName
        );
    }

    /**
     * Get the name of the main js file (modulname.js).
     *
     * @return string The name of the js file
     */
    public function getJsFileName(): string
    {
        return $this->moduleAlias . '.js';
    }

    /**
     * Get the content of a file, module js or css or template or php.
     *
     * @param string $directory Where in module should we look
     * @param string $ext css or js, the file extension without the dot
     * @param ?string $fileName [optional]
     * @return string|bool
     * @throws cInvalidArgumentException
     */
    public function getFilesContent(string $directory, string $ext, ?string $fileName = null): bool|string
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }
        if ($fileName == null) {
            $fileName = $this->moduleAlias . '.' . $ext;
        }

        if ($this->existFile($directory, $fileName)) {
            $content = cFileHandler::read($this->modulePath . $this->directories[$directory] . $fileName);
            return iconv($this->fileEncoding, $this->encoding . '//IGNORE', $content);
        }

        return false;
    }

    /**
     * Make the main module directory.
     *
     * @throws cInvalidArgumentException
     */
    protected function makeModuleDirectory(): bool
    {
        // Do not display error on login page
        if (cSecurity::toInteger($this->clientId) == 0) {
            return true;
        }

        $mainModuleDirectory = $this->cfgClient[$this->clientId]['module']['path'];

        if (!is_dir($mainModuleDirectory) && $mainModuleDirectory != null) {
            if (!mkdir($mainModuleDirectory, cDirHandler::getDefaultPermissions(), true)) {
                return false;
            } else {
                cDirHandler::setDefaultPermissions($mainModuleDirectory);
            }
        }

        return true;
    }

    /**
     * Get all files from a module directory.
     *
     * @param string $moduleDirectory Template, css or js...
     */
    public function getAllFilesFromDirectory(string $moduleDirectory): array
    {
        if (!$this->isModuleLoaded()) {
            return [];
        }
        return (array) cDirHandler::read($this->modulePath . $this->directories[$moduleDirectory]);
    }

    /**
     * Set the new module name.
     *
     * @param string $name
     */
    public function changeModuleName(string $name): void
    {
        $this->moduleAlias = $name;
        $this->modulePath = $this->modulesPath . $this->moduleAlias . '/';
    }

    /**
     * Removes this module from the filesystem.
     * Also deletes the version files.
     *
     * @return bool true on success or false on failure
     * @throws cInvalidArgumentException
     */
    public function eraseModule(): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        // Delete modules only if we find info.xml in the module path
        if (isset($this->modulePath) && cFileHandler::exists($this->modulePath . 'info.xml')) {
            return cDirHandler::recursiveRmdir($this->modulePath);
        } else {
            return false;
        }
    }

    /**
     * Read the input of the file _input.php.
     *
     * @param bool $isSource [optional]
     * @return string|bool Content of a module input file or false on failure
     * @throws cInvalidArgumentException
     */
    public function readInput(bool $isSource = false): bool|string
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        $inputFilePath = $this->modulePath . $this->directories['php'] . $this->moduleAlias . '_input.php';
        if (!cFileHandler::exists($inputFilePath)) {
            return false;
        }

        $content = cFileHandler::read($inputFilePath);
        if ($isSource) {
            $content = conHtmlentities($content);
        }

        return iconv($this->fileEncoding, $this->encoding . '//IGNORE', $content);
    }

    /**
     * Read the output of the file _output.php.
     *
     * @param bool $isSource [optional]
     * @return bool|string Content of a module output file or false on failure
     * @throws cInvalidArgumentException
     */
    public function readOutput(bool $isSource = false): bool|string
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        $inputFilePath = $this->modulePath . $this->directories['php'] . $this->moduleAlias . '_output.php';
        if (!cFileHandler::exists($inputFilePath)) {
            return false;
        }

        $content = cFileHandler::read($inputFilePath);
        if ($isSource) {
            $content = conHtmlentities($content);
        }

        return iconv($this->fileEncoding, $this->encoding . '//IGNORE', $content);
    }

    /**
     * Make a directory template/css/image/js/php if not exist.
     *
     * @param string $type
     * @return bool true on success or false on failure
     * @throws cInvalidArgumentException
     */
    protected function createModuleDirectory(string $type): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        if ($this->directoryTypeExists($type)) {
            if (!is_dir($this->modulePath . $this->directories[$type])) {
                if (!cDirHandler::create($this->modulePath . $this->directories[$type])) {
                    return false;
                } else {
                    cDirHandler::setDefaultPermissions($this->modulePath . $this->directories[$type]);
                }
            }
        }

        return true;
    }

    /**
     * Can write/create a file.
     *
     * @param string $fileName File name
     * @param string $directory Directory where is the file
     */
    public function isWritable(string $fileName, string $directory): bool
    {
        if (cFileHandler::exists($fileName)) {
            if (!cFileHandler::writeable($fileName)) {
                return false;
            }
        } else {
            if (!cFileHandler::writeable($directory)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check write permissions for this module.
     *
     * @param string $type php oder template
     */
    public function moduleWriteable(string $type): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }
        if (!$this->directoryTypeExists($type)) {
            return false;
        }

        // check if type directory inside module folder exists and has write permissions
        if (cFileHandler::exists($this->modulePath . $this->directories[$type])) {
            return cFileHandler::writeable($this->modulePath . $this->directories[$type]);
        }

        // check if the module folder exists and has write permissions
        if (cFileHandler::exists($this->modulePath)) {
            return cFileHandler::writeable($this->modulePath);
        }

        return false;
    }

    /**
     * Save a string into the file (_output.php).
     *
     * @param ?string $output If not set, it uses the current modules output.
     * @return bool true on success or false on failure
     * @throws cInvalidArgumentException
     */
    public function saveOutput(?string $output = null): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        $fileName = $this->modulePath . $this->directories['php'] . $this->moduleAlias . '_output.php';

        if (!$this->createModuleDirectory('php')
            || !$this->isWritable($fileName, $this->modulePath . $this->directories['php'])) {
            return false;
        }

        if ($output == null) {
            $output = $this->moduleOutput;
        }

        $output = cString::recodeString($output, $this->encoding, $this->fileEncoding);

        $fileOperation = cFileHandler::write($fileName, $output);

        if ($fileOperation === false) {
            return false; // return false if file_put_contents dont work
        } else {
            cFileHandler::setDefaultPermissions($fileName);
            return true; // return true if file_put_contents working
        }
    }

    /**
     * Save a string into the file (_input.php).
     *
     * @param ?string $input If not set, it uses the current modules input.
     * @return bool true on success or false on failure
     * @throws cInvalidArgumentException
     */
    public function saveInput(?string $input = null): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        $fileName = $this->modulePath . $this->directories['php'] . $this->moduleAlias . '_input.php';

        if (!$this->createModuleDirectory('php')
            || !$this->isWritable($fileName, $this->modulePath . $this->directories['php'])) {
            return false;
        }

        if ($input == null) {
            $input = $this->moduleInput;
        }

        $input = cString::recodeString($input, $this->encoding, $this->fileEncoding);

        $fileOperation = cFileHandler::write($fileName, $input);

        if ($fileOperation === false) {
            return false; // return false if file_put_contents dont work
        } else {
            cFileHandler::setDefaultPermissions($fileName);
            return true; // return true if file_put_contents working
        }
    }

    /**
     * This method saves an XML file with module information.
     * If the params are not set, they will be set by current loaded modules' properties.
     *
     * @param ?string $moduleName Name of the module
     * @param ?string $description Description of the module
     * @param ?string $type Type of the module
     * @param ?string $alias The module alias
     * @return bool true if success else false
     * @throws cException|DOMException
     */
    public function saveInfoXML(
        ?string $moduleName = null,
        ?string $description = null,
        ?string $type = null,
        ?string $alias = null
    ): bool {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        if ($moduleName === null) {
            $moduleName = $this->moduleName;
        }

        if ($description === null) {
            $description = $this->moduleDescription;
        }

        if ($type === null) {
            $type = $this->moduleType;
        }

        if ($alias === null) {
            $alias = $this->moduleAlias;
        }

        $oWriter = new cXmlWriter();
        $oWriter->getDomDocument()->formatOutput = true;
        $oRootElement = $oWriter->addElement('module', '', null);

        $oWriter->addElement('name', conHtmlSpecialChars($moduleName), $oRootElement);
        $oWriter->addElement('description', conHtmlSpecialChars($description), $oRootElement);
        $oWriter->addElement('type', conHtmlSpecialChars($type), $oRootElement);
        $oWriter->addElement('alias', conHtmlSpecialChars($alias), $oRootElement);

        return $oWriter->saveToFile($this->modulePath, 'info.xml');
    }

    /**
     * Create a new module in the module dir.
     *
     * The module name will be [ModuleName] example Contact_Form or GoogleMaps2.
     *
     * @param string $input [optional]
     * @param string $output [optional]
     * @return bool If module exist or mkdir and saveInput and saveOutput success return true.
     *      Else if the mkdir or saveInput or saveOutput not success return false.
     * @throws cException|cInvalidArgumentException|DOMException
     */
    public function createModule(string $input = '', string $output = ''): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        if ($input != '') {
            $this->moduleInput = $input;
        }

        if ($output != '') {
            $this->moduleOutput = $output;
        }

        if ($this->modulePathExists()) {
            return true;
        }

        if (!mkdir($this->modulePath)) {
            return false;
        } else {
            cDirHandler::setDefaultPermissions($this->modulePath);
        }

        // create other directories
        foreach ($this->directories as $directory) {
            if (!is_dir($this->modulePath . $directory)) {
                if (!mkdir($this->modulePath . $directory)) {
                    return false;
                } else {
                    cDirHandler::setDefaultPermissions($this->modulePath . $directory);
                }
            }
        }

        // could not save the info XML
        if (!$this->saveInfoXML()) {
            return false;
        }

        // Save empty strings into the module files, if someone trying to
        // read contents before save into the files
        $retInput = $this->saveInput();
        $retOutput = $this->saveOutput();

        return $retInput && $retOutput;
    }

    /**
     * @deprecated Since [2023-02-08] 4.10.2, use {@see cModuleHandler::renameModule} instead
     */
    public function renameModul($oldAlias, $newAlias)
    {
        return $this->renameModule($oldAlias, $newAlias);
    }

    /**
     * Rename a module and the input and output files.
     *
     * @param string $oldAlias Old alias of the module
     * @param string $newAlias New alias of the module
     * @return bool true on success or false on failure
     */
    public function renameModule(string $oldAlias, string $newAlias): bool
    {
        if (!$this->isModuleLoaded()) {
            return false;
        }

        $newPath = $this->modulesPath . $newAlias;

        // try to rename the dir
        if (!rename($this->modulesPath . $oldAlias, $newPath)) {
            return false;
        }

        $retInput = true;
        $retOutput = true;

        // if the file input exist rename it
        if (cFileHandler::exists($newPath . '/' . $this->directories['php'] . $oldAlias . '_input.php')) {
            $retInput = rename(
                $newPath . '/' . $this->directories['php'] . $oldAlias . '_input.php',
                $newPath . '/' . $this->directories['php'] . $newAlias . '_input.php'
            );
        }

        // if the file output exist rename it
        if (cFileHandler::exists($newPath . '/' . $this->directories['php'] . $oldAlias . '_output.php')) {
            $retOutput = rename(
                $newPath . '/' . $this->directories['php'] . $oldAlias . '_output.php',
                $newPath . '/' . $this->directories['php'] . $newAlias . '_output.php'
            );
        }

        // rename the CSS, JavaScript, and HTML files
        foreach (['css', 'js', 'html'] as $type) {
            $ext = '.' . $type;
            if (cFileHandler::exists($newPath . '/' . $this->directories[$type] . $oldAlias . $ext)) {
                rename(
                    $newPath . '/' . $this->directories[$type] . $oldAlias . $ext,
                    $newPath . '/' . $this->directories[$type] . $newAlias . $ext
                );
            }
        }

        return $retInput && $retOutput;
    }

    /**
     * Show if the module with the module name exists in the module directory.
     *
     * @return bool If the module exists return true, else false
     */
    public function modulePathExists(): bool
    {
        return is_string($this->modulePath) && is_dir($this->modulePath);
    }

    /**
     * Test input code.
     *
     * @return array{state: bool, errorMessage: string}} bool state, string errorMessage
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function testInput(): array
    {
        return $this->testCode('input');
    }

    /**
     * Test output code.
     *
     * @return array{state: bool, errorMessage: string}} bool state, string errorMessage
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function testOutput(): array
    {
        return $this->testCode('output');
    }

    /**
     * Test module code.
     *
     * @param string $inputType code field type, 'input' or 'output'
     * @return array{state: bool, errorMessage: string}} bool state, string errorMessage
     * @throws cDbException|cInvalidArgumentException|cException
     */
    protected function testCode(string $inputType): array
    {
        $result = [
            'state' => false,
            'errorMessage' => '',
        ];

        if (!$this->isModuleLoaded()) {
            $result['errorMessage'] = 'Module is not loaded';
            return $result;
        }
        if (!$this->modulePathExists()) {
            $result['errorMessage'] = 'Module path not exist';
            return $result;
        }

        $isError = 'none';
        $toCheck = '';

        // Set code as error before checking, if fatal exist
        switch ($this->module->get('error')) {
            case 'none':
                $toCheck = $inputType;
                break;
            case 'input':
                if ($inputType == 'output') {
                    $toCheck = 'both';
                }
                break;
            case 'output':
                if ($inputType == 'input') {
                    $toCheck = 'both';
                }
                break;
            case 'both':
                break;
        }

        if ($toCheck !== $this->module->get('error')) {
            $this->module->set('error', $toCheck);
            // Do not rewrite cache on validation it is rewritten when saving module
            $this->module->store(true);
        }

        // Check code
        switch ($inputType) {
            case 'input':
                $code = $this->readInput();
                if ($code === false) {
                    $result = [
                        'state' => false,
                        'errorMessage' => i18n("Could not read module input file"),
                    ];
                } else {
                    $result = $this->verifyCode($code, $this->moduleId . 'i');
                }
                if ($result['state'] !== true) {
                    $isError = 'input';
                }
                break;
            case 'output':
                $code = $this->readOutput();
                if ($code === false) {
                    $result = [
                        'state' => false,
                        'errorMessage' => i18n("Could not read module output file"),
                    ];
                } else {
                    $result = $this->verifyCode($code, $this->moduleId . 'o', true);
                }
                if ($result['state'] !== true) {
                    $isError = 'output';
                }
                break;
        }

        // Update error value for input and output
        switch ($this->module->get('error')) {
            case 'none':
                break;
            case 'input':
                if ($isError == 'none' && $inputType == 'output') {
                    $isError = 'input';
                }
                if ($isError == 'output') {
                    $isError = 'both';
                }
                break;
            case 'output':
                if ($isError == 'none' && $inputType == 'input') {
                    $isError = 'output';
                }
                if ($isError == 'input') {
                    $isError = 'both';
                }
                break;
            case 'both':
                if ($isError == 'none' && $inputType == 'input') {
                    $isError = 'output';
                }
                if ($isError == 'none' && $inputType == 'output') {
                    $isError = 'input';
                }
                break;
        }

        // Store error information in the database (to avoid re-eval for module
        // overview/menu)
        if ($isError !== $this->module->get('error')) {
            $this->module->set('error', $isError);

            // Do not rewrite cache on validation
            // it is rewritten when saving module
            $this->module->store(true);
        }

        return $result;
    }

    /**
     * Check module php code.
     *
     * @param string $code Code to evaluate
     * @param string $id Unique ID for the test function
     * @param bool $output [optional] true if start in php mode, otherwise false
     * @return array{state: bool, errorMessage: string}} bool state, string errorMessage
     * @throws cDbException|cException
     */
    protected function verifyCode(string $code, string $id, bool $output = false): array
    {
        $isError = false;
        $result = [
            'errorMessage' => null,
        ];

        // Put a $ in front of all CMS variables to prevent PHP error messages
        $typeCollection = new cApiTypeCollection();
        $typeCollection->addResultField('type');
        $typeCollection->query();
        $types = $typeCollection->fetchTable(['type' => 'type']);
        foreach ($types as $entry) {
            $code = str_replace($entry['type'] . '[', '$' . $entry['type'] . '[', $code);
        }

        $code = preg_replace(',\[(\d+)?CMS_VALUE\[(\d+)](\d+)?],i', '[\1\2\3]', $code);
        $code = str_replace('CMS_VALUE', '$CMS_VALUE', $code);
        $code = str_replace('CMS_VAR', '$CMS_VAR', $code);

        // If the module is an output module, escape PHP since all output modules
        // enter php mode
        if ($output === true) {
            $code = "?>\n" . $code . "\n<?php";
        }

        // Looks ugly: Paste a function declarator in front of the code
        $code = 'function foo' . $id . ' () {' . $code;
        $code .= "\n}\n";

        $html_errors = ini_get('html_errors');

        // To parse the error message, we prepend and append a phperror tag in front
        // of the output
        $sErs = ini_get('error_prepend_string'); // Save current setting (see below)
        $sEas = ini_get('error_append_string'); // Save current setting (see below)
        @ini_set('error_prepend_string', '<phperror>');
        @ini_set('error_append_string', '</phperror>');

        // Turn off output buffering and error reporting, eval the code
        ob_start();
        $display_errors = ini_get('display_errors');
        @ini_set('html_errors', false);
        @ini_set('display_errors', true);
        $output = eval($code);
        @ini_set('display_errors', $display_errors);

        // Get the buffer contents and turn it on again
        $output = ob_get_contents();
        ob_end_clean();

        // Restore html_errors
        @ini_set('html_errors', $html_errors);

        // Remove the prepend and append settings
        @ini_set('error_prepend_string', $sErs); // Restoring settings (see above)
        @ini_set('error_append_string', $sEas); // Restoring settings (see above)

        // Strip out the error message
        if ($isError === false) {
            $isError = cString::findFirstPos($output, '<phperror>');
        }

        // More stripping: Users shouldn't see where the file is located,
        // but they should see the error line
        if ($isError !== false) {
            if (!isset($modErrorMessage)) {
                $pattern = '/(<phperror>|<\/phperror>|<b>|<\/b>|<br>|<br />)/im';
                $modErrorMessage = trim(preg_replace($pattern, '', $output));
                $errorPart1 = cString::getPartOfString($modErrorMessage, 0, cString::findFirstPos($modErrorMessage, ' in '));
                $errorPart2 = cString::getPartOfString($modErrorMessage, cString::findFirstPos($modErrorMessage, ' on line '));
                $modErrorMessage = $errorPart1 . $errorPart2;
            }
            $result['errorMessage'] = sprintf(i18n("Error in module. Error location: %s"), $modErrorMessage);
        }

        // Check if there are any php short tags in code and display the error
        $bHasShortTags = false;
        if (preg_match('/<\?\s+/', $code)) {
            $bHasShortTags = true;
            $result['errorMessage'] = i18n('Please do not use short open tags. (Use <?php instead of <?).');
        }

        // Now, check if the magic value is 941. If not, the function didn't compile
        if ($bHasShortTags || $isError !== false) {
            $result['state'] = false;
        } else {
            $result['state'] = true;
        }

        return $result;
    }

    /**
     * Check if a specific directory type exists in the {@see cModuleHandler::$directories} array.
     *
     * @param string $type The type to check for existence.
     * @since CONTENIDO 4.10.2
     */
    protected function directoryTypeExists(string $type): bool
    {
        return isset($this->directories[$type]);
    }

}
