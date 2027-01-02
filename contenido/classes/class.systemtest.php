<?php

/**
 * This file contains the system test class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     Mischa Holz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Provides functions to test the system integrity
 *
 * @package    Core
 * @subpackage Backend
 */
class cSystemtest
{

    /**
     * Messages have no influence on the result of the system integrity
     *
     * @var int
     */
    public const C_SEVERITY_NONE = 1;

    /**
     * Messages are only to inform the user about something.
     *
     * @var int
     */
    public const C_SEVERITY_INFO = 2;

    /**
     * Messages about settings which aren't correct, but CONTENIDO might work anyway
     *
     * @var int
     */
    public const C_SEVERITY_WARNING = 3;

    /**
     * Messages about settings which aren't correct.
     * CONTENIDO won't work
     *
     * @var int
     */
    public const C_SEVERITY_ERROR = 4;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions are okay
     *
     * @var int
     */
    public const CON_PREDICT_SUFFICIENT = 1;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions are not predictable (we can't figure the server UID)
     *
     * @var int
     */
    public const CON_PREDICT_NOTPREDICTABLE = 2;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions for the owner have to be changed
     *
     * @var int
     */
    public const CON_PREDICT_CHANGEPERM_SAMEOWNER = 3;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions for the group have to be changed
     *
     * @var int
     */
    public const CON_PREDICT_CHANGEPERM_SAMEGROUP = 4;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions for others should be changed
     *
     * @var int
     */
    public const CON_PREDICT_CHANGEPERM_OTHERS = 5;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The owner of the file should be changed
     *
     * @var int
     */
    public const CON_PREDICT_CHANGEUSER = 6;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The group of the file should be changed
     *
     * @var int
     */
    public const CON_PREDICT_CHANGEGROUP = 7;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * The filepermissions are unpredictable because Windows
     *
     * @var int
     */
    public const CON_PREDICT_WINDOWS = 8;

    /**
     * Possible result of @see cSystemtest::predictCorrectFilePermissions()
     * Unknown filepermissions
     *
     * @since CONTENIDO 4.10.2
     * @var int
     */
    public const CON_PREDICT_UNKNOWN = 9;

    /**
     * Possible result of cSystemtest::checkOpenBaseDir().
     * No restrictions
     *
     * @var int
     */
    public const CON_BASEDIR_NORESTRICTION = 1;

    /**
     * Possible result of cSystemtest::checkOpenBaseDir().
     * The Basedir is set to ".". CONTENIDO won't work
     *
     * @var int
     */
    public const CON_BASEDIR_DOTRESTRICTION = 2;

    /**
     * Possible result of cSystemtest::checkOpenBaseDir().
     * Open basedir is in effect but CONTENIDO works anyway
     *
     * @var int
     */
    public const CON_BASEDIR_RESTRICTIONSUFFICIENT = 3;

    /**
     * Possible result of cSystemtest::checkOpenBaseDir().
     * Open basedir is in effect and CONTENIDO doesn't work with it
     *
     * @var int
     */
    public const CON_BASEDIR_INCOMPATIBLE = 4;

    /**
     * Possible result of cSystemtest::isPHPExtensionLoaded()
     * The extension is loaded
     *
     * @var int
     */
    public const CON_EXTENSION_AVAILABLE = 1;

    /**
     * Possible result of cSystemtest::isPHPExtensionLoaded()
     * The extension is not loaded
     *
     * @var int
     */
    public const CON_EXTENSION_UNAVAILABLE = 2;

    /**
     * Possible result of cSystemtest::isPHPExtensionLoaded()
     * It was unable to check whether the extension is loaded or not
     *
     * @var int
     */
    public const CON_EXTENSION_CANTCHECK = 3;

    /**
     * Possible result of cSystemtest::checkImageResizer()
     * GD is available for image resizing
     *
     * @var int
     */
    public const CON_IMAGERESIZE_GD = 1;

    /**
     * Possible result of cSystemtest::checkImageResizer()
     * ImageMagick is available for image resizing
     *
     * @var int
     */
    public const CON_IMAGERESIZE_IMAGEMAGICK = 2;

    /**
     * Possible result of cSystemtest::checkImageResizer()
     * It was unable to check which extension is available for image resizing
     *
     * @var int
     */
    public const CON_IMAGERESIZE_CANTCHECK = 3;

    /**
     * Possible result of cSystemtest::checkImageResizer()
     * No fitting extension is available
     *
     * @var int
     */
    public const CON_IMAGERESIZE_NOTHINGAVAILABLE = 4;

    /**
     * Possible result of cSystemtest::testMySQL()
     * Everything works fine with the given settings
     *
     * @var int
     */
    public const CON_MYSQL_OK = 1;

    /**
     * Possible result of cSystemtest::testMySQL()
     * Strict mode is activated.
     * CONTENIDO won't work
     *
     * @var int
     */
    public const CON_MYSQL_STRICT_MODE = 2;

    /**
     * Possible result of cSystemtest::testMySQL()
     *
     * @var int
     */
    public const CON_MYSQL_CANT_CONNECT = 3;

    /**
     * Possible result of cSystemtest::testMySQL()
     *
     * @var int
     * @since CONTENIDO 4.10.2
     */
    const CON_MYSQL_CANT_SELECT_DB = 4;

    /**
     * The test results which are stored for display.
     * Every array element is an associative array like this:
     * $_messages[$i] = [
     *     'result' => $result, //true or false, success or no success
     *     'severity' => $severity, //one of the C_SEVERITY constants
     *     'headline' => $headline, //the headline of the message
     *     'message' => $message //the message
     * ];
     */
    protected array $_messages = [];

    /**
     * The stored config array
     */
    protected array $_config;

    /**
     * Setup type, in case the system test runs during a setup.
     */
    protected string $_setupType;

    /**
     * Constructor to create an instance of this class.
     *
     * Caches the given config array for later use.
     *
     * @param array $config A config array which should be similar to CONTENIDO's $cfg
     */
    public function __construct(array $config, string $setupType = '')
    {
        $this->_config = $config;
        $this->_setupType = $setupType;
    }

    /**
     * Runs all available tests and stores the results in the messages array
     *
     * @param bool $testFileSystem [optional] If this is true the file system checks will be performed too
     *      with standard settings.
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function runTests(bool $testFileSystem = true): void
    {
        $this->storeResult(
            $this->testPHPVersion(),
            self::C_SEVERITY_ERROR,
            sprintf(i18n("PHP Version is not between %s and %s"), CON_MIN_PHP_VERSION, CON_MAX_PHP_VERSION),
            sprintf(i18n("CONTENIDO supports PHP versions %s through %s. The functionality is guaranteed only within this version range. Please adjust your PHP version accordingly."), CON_MIN_PHP_VERSION, CON_MAX_PHP_VERSION),
            sprintf(i18n("The PHP version is between %s and %s"), CON_MIN_PHP_VERSION, CON_MAX_PHP_VERSION)
        );
        $this->storeResult($this->testFileUploadSetting(), self::C_SEVERITY_WARNING, i18n("File uploads disabled"), sprintf(i18n("Your PHP version is not configured for file uploads. You can't upload files using CONTENIDO's file manager unless you configure PHP for file uploads. See %s for more information"), '<a target="_blank" href="https://www.php.net/manual/en/ini.core.php#ini.file-uploads">https://www.php.net/manual/en/ini.core.php#ini.file-uploads</a>'), i18n("PHP file upload is enabled"));
        $this->storeResult($this->testMagicQuotesRuntimeSetting(), self::C_SEVERITY_ERROR, i18n("PHP setting 'magic_quotes_runtime' is turned on"), i18n("The PHP setting 'magic_quotes_runtime' is turned on. CONTENIDO has been developed to comply with magic_quotes_runtime=Off as this is the PHP default setting. You have to change this directive to make CONTENIDO work."), i18n("'magic_quotes_runtime' is turned off"));
        $this->storeResult($this->testMagicQuotesSybaseSetting(), self::C_SEVERITY_ERROR, i18n("PHP Setting 'magic_quotes_sybase' is turned on"), i18n("The PHP Setting 'magic_quotes_sybase' is turned on. CONTENIDO has been developed to comply with magic_quotes_sybase=Off as this is the PHP default setting. You have to change this directive to make CONTENIDO work."), i18n("'magic_quotes_sybase' is turned off"));
        $this->storeResult($this->testMaxExecutionTime(), self::C_SEVERITY_WARNING, i18n("PHP maximum execution time is less than 30 seconds"), i18n("PHP is configured for a maximum execution time of less than 30 seconds. This could cause problems with slow web servers and/or long operations in the backend. Our recommended execution time is 120 seconds on slow web servers, 60 seconds for medium ones and 30 seconds for fast web servers."), i18n("PHP allows execution times longer than 30 seconds"));
        $this->storeResult($this->testZIPArchive(), self::C_SEVERITY_WARNING, i18n("The class ZipArchive could not be found"), i18n("This could cause some problems, but CONTENIDO is able to run without it. You should check your PHP installation."), i18n("The ZipArchive class is enabled"));

        $test = $this->checkOpenBasedirCompatibility();
        switch ($test) {
            case self::CON_BASEDIR_NORESTRICTION:
                $this->storeResult(true, self::C_SEVERITY_ERROR, "", "", i18n("open_basedir directive doesn't enforce any restrictions"));
                break;
            case self::CON_BASEDIR_DOTRESTRICTION:
                $this->storeResult(false, self::C_SEVERITY_ERROR, i18n("open_basedir directive set to '.'"), i18n("The directive open_basedir is set to '.' (e.g. current directory). This means that CONTENIDO is unable to access files in a logical upper level in the filesystem. This will cause problems managing the CONTENIDO frontends. Either add the full path of this CONTENIDO installation to the open_basedir directive, or turn it off completely."));
                break;
            case self::CON_BASEDIR_RESTRICTIONSUFFICIENT:
                $this->storeResult(false, self::C_SEVERITY_INFO, i18n("open_basedir setting might be insufficient"), i18n("Setup believes that the PHP directive open_basedir is configured sufficient, however, if you encounter errors like 'open_basedir restriction in effect. File <filename> is not within the allowed path(s): <path>', you have to adjust the open_basedir directive"));
                break;
            case self::CON_BASEDIR_INCOMPATIBLE:
                $this->storeResult(false, self::C_SEVERITY_ERROR, i18n("open_basedir directive incompatible"), i18n("Setup has checked your PHP open_basedir directive and reckons that it is not sufficient. Please change the directive to include the CONTENIDO installation or turn it off completely."));
                break;
        }

        $this->storeResult($this->testMemoryLimit(), self::C_SEVERITY_WARNING, i18n("PHP memory_limit directive too small"), i18n("The memory_limit directive is set to 32 MB or lower. This might be not enough for CONTENIDO to operate correctly. We recommend to disable this setting completely, as this can cause problems with large CONTENIDO projects."), i18n("Memory limit is either high enough or deactivated"));
        $this->storeResult($this->testPHPSQLSafeMode(), self::C_SEVERITY_ERROR, i18n("PHP sql.safe_mode turned on"), i18n("The PHP directive sql.safe_mode is turned on. This causes problems with the SQL queries issued by CONTENIDO. Please turn that directive off."), i18n("sql.safe_mode is deactivated"));
        $this->storeResult($this->isPHPExtensionLoaded("gd") == self::CON_EXTENSION_AVAILABLE, self::C_SEVERITY_WARNING, i18n("PHP GD-Extension is not loaded"), i18n("The PHP GD-Extension is not loaded. Some third-party modules rely on the GD functionality. If you don't enable the GD extension, you will encounter problems with modules like galleries."), i18n("GD extension loaded"));
        if ($this->isPHPExtensionLoaded("gd") == self::CON_EXTENSION_AVAILABLE) {
            $this->storeResult($this->testGDGIFRead(), self::C_SEVERITY_INFO, i18n("GD-Library GIF read support missing"), i18n("Your GD version doesn't support reading GIF files. This might cause problems with some modules."), i18n("GD is able to read GIFs"));
            $this->storeResult($this->testGDGIFWrite(), self::C_SEVERITY_INFO, i18n("GD-Library GIF write support missing"), i18n("Your GD version doesn't support writing GIF files. This might cause problems with some modules."), i18n("GD is able to write GIFs"));
            $this->storeResult($this->testGDJPEGRead(), self::C_SEVERITY_INFO, i18n("GD-Library JPEG read support missing"), i18n("Your GD version doesn't support reading JPEG files. This might cause problems with some modules."), i18n("GD is able to read JPEGs"));
            $this->storeResult($this->testGDJPEGWrite(), self::C_SEVERITY_INFO, i18n("GD-Library JPEG write support missing"), i18n("Your GD version doesn't support writing JPEG files. This might cause problems with some modules."), i18n("GD is able to write JPEGs"));
            $this->storeResult($this->testGDPNGRead(), self::C_SEVERITY_INFO, i18n("GD-Library PNG read support missing"), i18n("Your GD version doesn't support reading PNG files. This might cause problems with some modules."), i18n("GD is able to read PNGs"));
            $this->storeResult($this->testGDPNGWrite(), self::C_SEVERITY_INFO, i18n("GD-Library PNG write support missing"), i18n("Your GD version doesn't support writing PNG files. This might cause problems with some modules."), i18n("GD is able to write PNGs"));
        }
        $this->storeResult($this->isPHPExtensionLoaded("pcre") == self::CON_EXTENSION_AVAILABLE, self::C_SEVERITY_ERROR, i18n("PHP PCRE Extension is not loaded"), i18n("The PHP PCRE Extension is not loaded. CONTENIDO uses PCRE-functions like preg_repace and preg_match and won't work without the PCRE Extension."), i18n("PCRE extension loaded"));
        $this->storeResult($this->isPHPExtensionLoaded("xml") == self::CON_EXTENSION_AVAILABLE, self::C_SEVERITY_ERROR, i18n("PHP XML Extension is not loaded"), i18n("The PHP XML Extension is not loaded. CONTENIDO won't work without the XML Extension."), i18n("XML extension loaded"));
        $this->storeResult($this->testDOMDocument(), self::C_SEVERITY_ERROR, i18n("Class 'DOMDocument' is not available"), i18n("The class DOMDocument could not be found. Please check your PHP installation and enable the XML extension if necessary. CONTENIDO won't work without it."), i18n("DOMDocument is available"));
        $this->storeResult($this->testXMLParserCreate(), self::C_SEVERITY_ERROR, i18n("Function 'xml_parser_create' is not available"), i18n("The function xml_parser_create could not be found. Please check your PHP installation and enable the XML extension if necessary. CONTENIDO won't work without it."), i18n("xml_parser_create is available"));
        $this->storeResult(class_exists("SimpleXMLElement") && function_exists("dom_import_simplexml"), self::C_SEVERITY_ERROR, i18n("The class SimpleXML is missing"), i18n("The SimpleXML class is missing. Make sure that the extension is installed and activated"), i18n("SimpleXML is available"));
        $this->storeResult($this->isPHPExtensionLoaded("mbstring") == self::CON_EXTENSION_AVAILABLE, self::C_SEVERITY_ERROR, i18n("PHP mbstring extension is not loaded"), i18n("Since version 4.9.4 CONTENIDO requires the mbstring extension to be loaded and activated! Without it CONTENIDO won't work!"), i18n("mbstring extension is loaded"));

        $result = $this->checkImageResizer();
        switch ($result) {
            case self::CON_IMAGERESIZE_CANTCHECK:
                $this->storeResult(false, self::C_SEVERITY_WARNING, i18n("Unable to check for a suitable image resizer"), i18n("Setup has tried to check for a suitable image resizer (which is, for example required for thumbnail creation), but was not able to clearly identify one. If thumbnails won't work, make sure you've got either the GD-extension or ImageMagick available."));
                break;
            case self::CON_IMAGERESIZE_NOTHINGAVAILABLE:
                $this->storeResult(false, self::C_SEVERITY_ERROR, i18n("No suitable image resizer available"), i18n("Setup checked your image resizing support, however, it was unable to find a suitable image resizer. Thumbnails won't work correctly or won't be looking good. Install the GD-Extension or ImageMagick"));
                break;
            case self::CON_IMAGERESIZE_GD:
                $this->storeResult(true, self::C_SEVERITY_WARNING, "", "", i18n("GD extension is available and usable to handle images"));
                break;
            case self::CON_IMAGERESIZE_IMAGEMAGICK:
                $this->storeResult(true, self::C_SEVERITY_WARNING, "", "", i18n("ImageMagick extension is available and usable to handle images"));
                break;
        }

        $this->storeResult($this->testIconv(), self::C_SEVERITY_ERROR, i18n("PHP iconv functions are not available."), i18n("PHP has been compiled with the --without-iconv directive. CONTENIDO won't work without the iconv functions."), i18n("iconv is available"));

        $cfgDbCon = $this->_config['db']['connection'];
        $dbConResult = $this->testMySQL(
            (string) $cfgDbCon['host'],
            (string) $cfgDbCon['user'],
            (string) $cfgDbCon['password'],
            is_array($cfgDbCon['options']) ? $cfgDbCon['options'] : []
        );
        switch ($dbConResult) {
            case self::CON_MYSQL_OK:
                $this->storeResult(true, self::C_SEVERITY_ERROR, "", "", i18n("Database connection works"));
                break;
            case self::CON_MYSQL_STRICT_MODE:
                $this->storeResult(
                    false,
                    self::C_SEVERITY_ERROR,
                    i18n('MySQL is running in strict mode'),
                    i18n('MySQL is running in strict mode, CONTENIDO will not work with this mode. Please change your sql_mode!')
                );
                break;
            case self::CON_MYSQL_CANT_CONNECT:
            default:
                $message = $dbConResult === self::CON_MYSQL_CANT_CONNECT ? i18n("Access denied") : $dbConResult;
                $this->storeResult(
                    false,
                    self::C_SEVERITY_ERROR,
                    i18n("MySQL database connect failed"),
                    sprintf(
                        i18n("Setup was unable to connect to the MySQL Server (Server %s, Username %s). Please correct the MySQL data and try again.<br><br>The error message given was: %s"),
                        $this->_config['db']['connection']['host'],
                        $this->_config['db']['connection']['user'],
                        $message
                    )
                );
        }

        $dbConResult = $this->testMySQLSelectDatabase(
            (string) $cfgDbCon['host'],
            (string) $cfgDbCon['user'],
            (string) $cfgDbCon['password'],
            (string) $cfgDbCon['database']
        );
        if ($dbConResult === self::CON_MYSQL_CANT_SELECT_DB) {
            $this->storeResult(
                false,
                self::C_SEVERITY_ERROR,
                i18n('MySQL database select failed'),
                i18n('MySQL could not select the database. Please check if the database exists and if the user has access to the database!')
            );
        } else {
            $this->storeResult(true, self::C_SEVERITY_ERROR, '', '', i18n("Database selection works"));
        }

        if ($dbConResult == self::CON_MYSQL_OK) {
            list($result, $data) = $this->testDatabaseTables(true);
            if ($result) {
                $this->storeResult(true, self::C_SEVERITY_ERROR, "", "", i18n("Database check was ok"));
            } else {
                $errorMessage = '';
                foreach ($data as $table => $entry) {
                    $primary = implode(', ', $entry['primary']);
                    $entryMsg = [];
                    if ($entry['results']['invalidPrimary']) {
                        $entryMsg[] = sprintf(i18n("Number of invalid primary key values (NULL, '', or 0) in field %s: %d"), '<code>' . $primary . '</code>', '<code>' . $entry['results']['invalidPrimary'] . '</code>');
                    }
                    if (count($entry['results']['redundantPrimary'])) {
                        $entryMsg[] = sprintf(i18n("Redundant primary key entries found in field %s."), '<code>' . implode(',', array_keys($entry['results']['redundantPrimary'])) . '</code>');
                    }
                    if (count($entryMsg)) {
                        $errorMessage .= sprintf(i18n("Errors found in table %s:"), '<code>' . $table . '</code>') . '<br><ul><li>' . implode('</li><li>', $entryMsg) . '</li></ul>';
                    }
                }

                if (empty($this->_setupType)) {
                    $errorMessage .= i18n('Please resolve these conflicts, they can negatively affect the system stability.');
                } else {
                    $errorMessage .= i18n('Please resolve these conflicts before proceeding with the setup. The setup cannot solve this for you.');
                }

                $this->storeResult(false, self::C_SEVERITY_ERROR, i18n("The database check found some issues."), $errorMessage);
            }
        }

        if ($testFileSystem) {
            $this->storeResult($this->testFilesystem(), self::C_SEVERITY_WARNING, i18n("Permission error"), i18n("CONTENIDO doesn't have the necessary permissions to write all the files it needs. Please check your filesystem permissions."), i18n("Filesystem checks"), i18n("CONTENIDO has all the necessary permissions to read and write files"));
        }
    }

    /**
     * Stores a result in the messages array for later display
     *
     * @param bool $result true for success, false otherwise
     * @param int $severity One of the C_SEVERITY constants
     * @param string $errorHeadline [optional] The headline which will be stored in the case that $result is false
     * @param string $errorMessage [optional] The message which will be stored in the case that $result is false
     * @param string $successHeadline [optional] The headline which will be stored in the case that $result is true
     * @param string $successMessage [optional] The message which will be stored in the case that $result is true
     */
    public function storeResult(
        bool $result,
        int $severity,
        string $errorHeadline = '',
        string $errorMessage = '',
        string $successHeadline = '',
        string $successMessage = ''
    ): void {
        if ($result) {
            $this->_messages[] = [
                'result' => $result,
                'severity' => $severity,
                'headline' => $successHeadline,
                'message' => $successMessage
            ];
        } else {
            $this->_messages[] = [
                'result' => $result,
                'severity' => $severity,
                'headline' => $errorHeadline,
                'message' => $errorMessage
            ];
        }
    }

    /**
     * Returns the message array
     */
    public function getResults(): array
    {
        return $this->_messages;
    }

    /**
     * Returns an array with information about the file, especially the file owner.
     * Wrapper for @param string $filename The path to the file
     * @return array|bool The file info array or false if the file can't be accessed
     * @see cFileHandler::typeOwnerInfo()
     *
     */
    protected function getFileInfo(string $filename): bool|array
    {
        return cFileHandler::typeOwnerInfo($filename);
    }

    /**
     * Returns true if the file is writeable
     *
     * @param string $filename The path to the file
     */
    protected function canWriteFile(string $filename): bool
    {
        clearstatcache();
        if (cFileHandler::exists($filename)) {
            return cFileHandler::writeable($filename);
        } else {
            return cFileHandler::writeable(dirname($filename));
        }
    }

    /**
     * Returns true if the given file is a directory and if it is writeable
     *
     * @param string $dirname The path to the directory
     */
    protected function canWriteDir(string $dirname): bool
    {
        clearstatcache();
        return cDirHandler::exists($dirname) && cFileHandler::writeable($dirname);
    }

    /**
     * Returns the current user who runs the PHP interpreter.
     *
     * @return int|bool ID or false if unable to determine the user
     * @throws cInvalidArgumentException|cException
     */
    protected function getServerUID(): bool|int
    {
        if (function_exists('posix_getuid')) {
            return posix_getuid();
        }

        $sFilename = sprintf('%s.txt', cRandomizer::getBytes());

        if (is_writeable('.')) {
            cFileHandler::create($sFilename, 'test');
            $iUserId = fileowner($sFilename);
            cFileHandler::remove($sFilename);

            return $iUserId;
        } else {
            if (is_writeable('/tmp/')) {
                cFileHandler::create('/tmp/' . $sFilename, 'w');
                $iUserId = fileowner('/tmp/' . $sFilename);
                cFileHandler::remove('/tmp/' . $sFilename);

                return $iUserId;
            }
            return false;
        }
    }

    /**
     * Returns the current group which runs the PHP interpreter
     *
     * @return int|bool ID or false if unable to determine the group
     * @throws cInvalidArgumentException|cException
     */
    protected function getServerGID(): bool|int
    {
        if (function_exists('posix_getgid')) {
            return posix_getgid();
        }

        $sFilename = sprintf('%s.txt', cRandomizer::getBytes());

        if (is_writeable('.')) {
            cFileHandler::create($sFilename, 'test');
            $iUserId = filegroup($sFilename);
            cFileHandler::remove($sFilename);

            return $iUserId;
        } else {
            return false;
        }
    }

    /**
     * Returns one of the `CON_PREDICT_*` suggestions depending on the permissions
     * of the given file
     *
     * @param string $file The path to the file
     * @return int `CON_PREDICT_*` constant.
     * @throws cInvalidArgumentException|cException
     */
    public function predictCorrectFilePermissions(string $file): int
    {
        // Check if the system is a Windows system. If yes, we can't predict anything.
        if ($this->isWindows()) {
            return self::CON_PREDICT_WINDOWS;
        }

        // Check if the file is read- and writeable. If yes, we don't need to do
        // any further checks.
        if (cFileHandler::writeable($file) && cFileHandler::readable($file)) {
            return self::CON_PREDICT_SUFFICIENT;
        }

        // If we can't find out the web server UID, we cannot predict the correct mask.
        $iServerUID = $this->getServerUID();
        if ($iServerUID === false) {
            return self::CON_PREDICT_NOTPREDICTABLE;
        }

        // If we can't find out the web server GID, we cannot predict the correct mask.
        $iServerGID = $this->getServerGID();
        if ($iServerGID === false) {
            return self::CON_PREDICT_NOTPREDICTABLE;
        }

        $aFilePermissions = $this->getFileInfo($file);
        if ($aFilePermissions === false) {
            return self::CON_PREDICT_NOTPREDICTABLE;
        }

        if ($this->getSafeModeStatus()) {
            // SAFE-Mode related checks
            if ($iServerUID == ($aFilePermissions['owner']['id'] ?? null)) {
                return self::CON_PREDICT_CHANGEPERM_SAMEOWNER;
            }

            if ($this->getSafeModeGidStatus()) {
                // SAFE-Mode GID-related checks
                if ($iServerGID == ($aFilePermissions['group']['id'] ?? null)) {
                    return self::CON_PREDICT_CHANGEPERM_SAMEGROUP;
                }

                return self::CON_PREDICT_CHANGEGROUP;
            }
        } else {
            // Regular checks
            if ($iServerUID == ($aFilePermissions['owner']['id'] ?? null)) {
                return self::CON_PREDICT_CHANGEPERM_SAMEOWNER;
            }

            if ($iServerGID == ($aFilePermissions['group']['id'] ?? null)) {
                return self::CON_PREDICT_CHANGEPERM_SAMEGROUP;
            }

            return self::CON_PREDICT_CHANGEPERM_OTHERS;
        }

        return self::CON_PREDICT_UNKNOWN;
    }

    /**
     * Gets a PHP setting with ini_get
     *
     * @param string $setting A PHP setting
     * @return false|string The value of the PHP setting or NULL if ini_get is disabled
     */
    public function getPHPIniSetting(string $setting): bool|string
    {
        // Avoid errors if ini_get is in the disable_functions directive
        return @ini_get($setting);
    }

    /**
     * Converts a string like '12M' to the correct number of bytes
     *
     * @param string $val A string in the form of '12K', '12M' or '12G'
     */
    protected function getAsBytes(string $val): int
    {
        if (cString::getStringLength($val) == 0) {
            return 0;
        }
        $val = trim($val);
        $last = $val[cString::getStringLength($val) - 1];
        return match ($last) {
            'k', 'K' => (int) $val * 1024,
            'm', 'M' => (int) $val * 1048576,
            'g', 'G' => (int) $val * 1048576 * 1024,
            default => (int) $val,
        };
    }

    /**
     * Connects to the database server with the given settings.
     *
     * @param string $host The database host
     * @param string $username The database user
     * @param string $password The database user password
     * @param string $database The database to select. If not empty the default database will be selected.
     * @return array{?cDb, bool} Array with the cDB object on the first place and a bool on the second
     */
    protected function doMySQLConnect(string $host, string $username, string $password, string $database = ''): array
    {
        $aOptions = [
            'connection' => [
                'host' => $host,
                'user' => $username,
                'password' => $password
            ]
        ];

        if (!empty($database)) {
            $aOptions['connection']['database'] = $database;
        }

        $db = null;
        try {
            $db = new cDb($aOptions);
        } catch (cDbException $e) {
            $e->log();
            return [$db, false];
        }

        $result = $db->connect();
        if (is_null($result) || is_bool($result) && !$result) {
            return [$db, false];
        } else {
            return [$db, true];
        }
    }

    /**
     * Checks if a given extension is loaded.
     *
     * @param string $extension A PHP extension
     * @return int Returns one of the CON_EXTENSION constants
     */
    public function isPHPExtensionLoaded(string $extension): int
    {
        return extension_loaded($extension) ? self::CON_EXTENSION_AVAILABLE : self::CON_EXTENSION_UNAVAILABLE;
    }

    /**
     * Returns true if the interpreter is run on Windows
     */
    public function isWindows(): bool
    {
        return cString::toLowerCase(cString::getPartOfString(PHP_OS, 0, 3)) === 'win';
    }

    /**
     * Test for minimum and maximum PHP version.
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testPHPVersion(): bool
    {
        return $this->testMinPHPVersion() && $this->testMaxPHPVersion();
    }

    /**
     * Test for minimum PHP version.
     * Returns `true` if the test passed; otherwise, `false`.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    public function testMinPHPVersion(): bool
    {
        return version_compare(PHP_VERSION, CON_MIN_PHP_VERSION, '>=') === true;
    }

    /**
     * Test for maximum PHP version.
     * Returns `true` if the test passed; otherwise, `false`.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    public function testMaxPHPVersion(): bool
    {
        // Check if $maxVersion already specifies a patch version (e.g., 8.6.2)
        // or a pre-release tag (e.g., 8.6.0-RC1, 8.6-dev)
        $hasPatchOrTag = preg_match('/^\d+\.\d+\.\d+|[-a-zA-Z]/', CON_MAX_PHP_VERSION);

        // If it's just major ('8') or major.minor ('8.6'), include all sub-releases
        $normalizedMax = $hasPatchOrTag ? CON_MAX_PHP_VERSION : CON_MAX_PHP_VERSION . '.999';

        return version_compare(PHP_VERSION, $normalizedMax, '<=') === true;
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function getSafeModeStatus(): bool
    {
        return $this->getPHPIniSetting('safe_mode') == '1';
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function getSafeModeGidStatus(): bool
    {
        return $this->getPHPIniSetting('safe_mode_gid') == '1';
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testXMLParserCreate(): bool
    {
        return function_exists('xml_parser_create');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testFileUploadSetting(): bool
    {
        return $this->getPHPIniSetting('file_uploads') == '1';
    }

    /**
     *
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testMagicQuotesRuntimeSetting(): bool
    {
        return !$this->getPHPIniSetting('magic_quotes_runtime');
    }

    /**
     *
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testMagicQuotesSybaseSetting(): bool
    {
        return !$this->getPHPIniSetting('magic_quotes_sybase');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testMaxExecutionTime(): bool
    {
        return intval($this->getPHPIniSetting('max_execution_time') == 0)
            || (intval($this->getPHPIniSetting('max_execution_time')) >= 30);
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testZIPArchive(): bool
    {
        return class_exists('ZipArchive');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testMemoryLimit(): bool
    {
        $memoryLimit = $this->getAsBytes($this->getPHPIniSetting('memory_limit'));
        return ($memoryLimit > 1024 * 1024 * 32) || ($memoryLimit == 0) || (-1 === $memoryLimit);
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testPHPSQLSafeMode(): bool
    {
        return !$this->getPHPIniSetting('sql.safe_mode');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testDOMDocument(): bool
    {
        return class_exists('DOMDocument');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testPHPExtension(string $ext): bool
    {
        return $this->isPHPExtensionLoaded($ext) === CON_EXTENSION_AVAILABLE;
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testIconv(): bool
    {
        return function_exists('iconv');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDGIFRead(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagecreatefromgif');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDGIFWrite(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagegif');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDJPEGRead(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagecreatefromjpeg');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDJPEGWrite(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagejpeg');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDPNGRead(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagecreatefrompng');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testGDPNGWrite(): bool
    {
        if (
            $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_AVAILABLE
            && $this->isPHPExtensionLoaded('gd') != self::CON_EXTENSION_CANTCHECK
        ) {
            return false;
        }
        return function_exists('imagepng');
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     */
    public function testMySQLiExtension(): bool
    {
        return $this->isPHPExtensionLoaded('mysqli') == self::CON_EXTENSION_AVAILABLE;
    }

    /**
     * Checks for database extension and returns the name of the extension (e.g. 'mysqli') if it is available.
     * @since CONTENIDO 4.11.0-alpha
     */
    public function getDatabaseExtension(): ?string
    {
        if ($this->testMySQLiExtension()) {
            return 'mysqli';
        }
        return null;
    }

    /**
     * @throws cDbException
     */
    public function testMySQLModeStrict(string $host, string $username, string $password, array $options = []): bool
    {
        // host, user, password and options
        $dbCfg = [
            'connection' => [
                'host' => $host,
                'user' => $username,
                'password' => $password,
                'options' => $options,
            ],
        ];

        // Get not supported SQL modes
        $notSupportedSqlModes = array_map('trim', explode(',', CON_DB_NOT_SUPPORTED_SQL_MODES));

        // Retrieve SQL modes set in current connection session and compare against not supported ones
        $db = new cDb($dbCfg);
        $db->query('SELECT UPPER(@@SESSION.sql_mode) AS sql_mode');
        if ($db->nextRecord()) {
            $sqlModes = array_map('trim', explode(',', $db->f('sql_mode')));
            foreach ($sqlModes as $sqlMode) {
                if (in_array($sqlMode, $notSupportedSqlModes)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * @return int|string 1 if the test passed and > 1 if not, or the connection error message.
     * @throws cDbException
     */
    public function testMySQL(string $host, string $username, string $password, array $options = []): int|string
    {
        list($db, $status) = $this->doMySQLConnect($host, $username, $password);

        $errorMessage = $db instanceof cDb ? $db->getErrorMessage() : '';
        if (!empty($errorMessage)) {
            return $errorMessage;
        }

        // No database connection or authentication failure (error 1045)
        if (!$db instanceof cDb || $db->getDriver()->getErrorNumber() === 1045) {
            return self::CON_MYSQL_CANT_CONNECT;
        }

        if (!$this->testMySQLModeStrict($host, $username, $password, $options)) {
            return self::CON_MYSQL_STRICT_MODE;
        }

        return self::CON_MYSQL_OK;
    }

    /**
     * Connects to the database server and selects the default database.
     *
     * @param string $host The database host
     * @param string $username The database user
     * @param string $password The database user password
     * @param string $database The database to select. If not empty the default database will be selected.
     * @since CONTENIDO 4.10.2
     */
   public function testMySQLSelectDatabase(
       string $host,
       string $username,
       string $password,
       string $database
   ): int {
       list($db, $status) = $this->doMySQLConnect($host, $username, $password, $database);

       if (!$db instanceof cDb) {
           // NOTE: error_get_last() contains the last occurred error, in case it is needed!
           return self::CON_MYSQL_CANT_SELECT_DB;
       }

       return self::CON_MYSQL_OK;
   }

    /**
     * Checks all tables for empty (NULL, '', or 0) or duplicate primary key values.
     * The check will be skipped, if the system test runs for a setup and the
     * setup-type is 'setup'.
     *
     * @param bool $withDbPrefix only tables with prefix from $cfg['sql']['sqlprefix]
     * @return array Result array like:
     *      [
     *          // True on success, false in case of found errors
     *          bool $success,
     *          // Assoziative table name, primary ked check results array
     *          [
     *              string $tableName => [
     *                  'primary' => list<string> $primaryKeys,
     *                  'results' => [
     *                      // Number of invalid primary keys
     *                      'invalidPrimary' => int $numInvalid
     *                      'redundantPrimary' => [
     *                           // Amount of redundant primary key value
     *                           string|int $primaryValue => int $numRedundant
     *                       ]
     *                  ],
     *              ]
     *          ],
     *      ]
     * @throws cDbException
     * @since CONTENIDO 4.10.2
     */
    public function testDatabaseTables(bool $withDbPrefix = false): array
    {
        // There is nothing to do if the setup is a new installation
        if ($this->_setupType === 'setup') {
            return [true, []];
        }

        // Get all tables from the database
        if (empty($this->_setupType)) {
            $db = new cDb();
        } else {
            $db = getSetupMySQLDBConnection();
        }
        $tableNameData = $db->getTableNames($withDbPrefix);
        if (empty($tableNameData)) {
            return [true, []];
        }

        $results = [];
        $tables = [];

        // First collect all tables and their primary key columns
        foreach ($tableNameData as $tableNameItem) {
            $tableName = $tableNameItem['table_name'];
            $result = $db->query("SHOW KEYS FROM `%s` WHERE Key_name = 'PRIMARY'", $tableName);
            $primaryFields = [];
            while ($result && $db->nextRecord()) {
                $record = $db->getRecord();
                $primaryFields[(int) $record['Seq_in_index']] = $record['Column_name'];
            }
            if ($primaryFields !== []) {
                ksort($primaryFields);
                $tables[$tableName] = array_values($primaryFields);
            }
        }

        // Loop through all tables and do the checks
        foreach ($tables as $name => $primaryFields) {
            $quotedPrimaryFields = array_map(
                static fn(string $field): string => '`' . str_replace('`', '``', $field) . '`',
                $primaryFields
            );

            // Check for invalid primary key values
            $invalidConditions = [];
            foreach ($primaryFields as $index => $field) {
                $quotedField = $quotedPrimaryFields[$index];
                $condition = $quotedField . ' = "" OR ' . $quotedField . ' IS NULL';
                if ($db->getTableFieldDataType($name, $field) === 'int') {
                    $condition .= ' OR ' . $quotedField . ' < 1';
                }
                $invalidConditions[] = '(' . $condition . ')';
            }
            $sql = 'SELECT 1 FROM `:table` WHERE ' . implode(' OR ', $invalidConditions);
            $result = $db->query($sql, ['table' => $name]);
            while ($result && $db->nextRecord()) {
                if (!isset($results[$name])) {
                    $results[$name]['primary'] = $primaryFields;
                    $results[$name]['results'] = ['invalidPrimary' => 0, 'redundantPrimary' => []];
                }
                $results[$name]['results']['invalidPrimary']++;
            }

            // Check for duplicate primary key values.
            // This should not happen, because the database doesn't allow
            // duplicate entries on tables having the key `PRIMARY`.
            $selectedFields = [];
            foreach ($quotedPrimaryFields as $index => $field) {
                $selectedFields[] = $field . ' AS `pk' . $index . '`';
            }
            $groupByFields = implode(', ', $quotedPrimaryFields);
            $sql = 'SELECT ' . implode(', ', $selectedFields) . ', COUNT(*) AS `count`'
                . ' FROM `:table` GROUP BY ' . $groupByFields . ' HAVING COUNT(*) > 1';
            $result = $db->query($sql, ['table' => $name]);
            while ($result && $db->nextRecord()) {
                $record = $db->getRecord();
                if (!isset($results[$name])) {
                    $results[$name]['primary'] = $primaryFields;
                    $results[$name]['results'] = ['invalidPrimary' => 0, 'redundantPrimary' => []];
                }
                if (count($primaryFields) === 1) {
                    $primaryValue = $record['pk0'];
                } else {
                    $primaryValues = [];
                    foreach ($primaryFields as $index => $_field) {
                        $primaryValues[] = $record['pk' . $index];
                    }
                    $primaryValue = json_encode(
                        $primaryValues,
                        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                    );
                }
                $results[$name]['results']['redundantPrimary'][$primaryValue] = $record['count'];
            }
        }

        if (!empty($results)) {
            return [false, $results];
        } else {
            return [true, []];
        }
    }

    /**
     * @param bool $testConfig [optional]
     * @param bool $testFrontend [optional]
     * Returns `true` if the test passed; otherwise, `false`.
     * @throws cInvalidArgumentException|cException
     */
    public function testFilesystem(bool $testConfig = true, bool $testFrontend = true): bool
    {
        $status = true;

        $files = [];

        // Add log files to check
        foreach ($this->_config['log_file_names'] as $fileName) {
            $files[] =             [
                'filename' => $this->_config['path']['contenido_logs'] . $fileName,
                'severity' => self::C_SEVERITY_WARNING
            ];
        }

        // Add other files
        $files = array_merge(
            $files,
            [
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'pseudo-cron.log',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'session_cleanup.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'send_reminder.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'optimize_database.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'move_old_stats.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'move_articles.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'linkchecker.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'run_newsletter_job.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'setfrontenduserstate.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cronlog'] . 'advance_workflow.php.job',
                    'severity' => self::C_SEVERITY_WARNING
                ],
                [
                    'filename' => $this->_config['path']['contenido_cache'],
                    'severity' => self::C_SEVERITY_WARNING,
                    'dir' => true
                ],
                [
                    'filename' => $this->_config['path']['contenido_temp'],
                    'severity' => self::C_SEVERITY_WARNING,
                    'dir' => true
                ],
                [
                    'filename' => $this->_config['path']['contenido_config'] . 'config.php',
                    'severity' => self::C_SEVERITY_ERROR,
                    'config' => $testConfig
                ],
            ]
        );

        $frontendFiles = [
            'cache',
            'cache/code',
            'css',
            'data',
            'data/layouts',
            'data/logs',
            'data/modules',
            'data/version',
            'data/version/css',
            'data/version/js',
            'data/version/layout',
            'data/version/module',
            'data/version/templates',
            'js',
            'templates',
            'upload'
        ];

        $ret = true;
        foreach ($files as $file) {
            $name = $file['filename'];
            $severity = $file['severity'];
            $frontend = $file['frontend'] ?? false;
            $config = $file['config'] ?? false;

            if (array_key_exists('frontend', $file) && $frontend) {
                $ret = $this->testSingleFile($name, $severity, $frontend);
            } elseif (array_key_exists('config', $file) && $config) {
                $ret = $this->testSingleFile($name, $severity);
            } elseif (!array_key_exists('frontend', $file) && !array_key_exists('config', $file)) {
                $ret = $this->testSingleFile($name, $severity, $config);
            }
            if (!$ret) {
                $status = false;
            }
        }

        if ($testFrontend) {
            $isUpgrade = $this->_setupType === 'upgrade';
            foreach (cRegistry::getClientConfig() as $oneClient) {
                if (!is_array($oneClient)) {
                    continue;
                }
                foreach ($frontendFiles as $file) {
                    // If data/layouts or data/modules not exist, do not display an error message
                    // Cause: At CONTENIDO 4.8 both folders do not exist
                    // Only for upgrade mode

                    if (
                        $isUpgrade
                        && ($file === 'data/layouts' || $file === 'data/modules')
                        && !cDirHandler::exists($oneClient['path']['frontend'] . $file)
                    ) {
                        continue;
                    } else {
                        $ret = $this->testSingleFile(
                            $oneClient['path']['frontend'] . $file,
                            self::C_SEVERITY_WARNING,
                            true
                        );
                    }

                    if (!$ret) {
                        $status = false;
                    }
                }
            }
        }

        return $status;
    }

    /**
     * Checks a single file or directory weather it is writeable or not
     *
     * @param string $filename The file
     * @param int $severity The resulting C_SEVERITY constant should the test fail
     * @param bool $isDir [optional] True if the $filename is a directory
     * @return bool Returns true if everything is fine
     * @throws cInvalidArgumentException|cException
     */
    protected function testSingleFile(string $filename, int $severity, bool $isDir = false): bool
    {
        if (cString::findFirstPos($filename, $this->_config['path']['frontend']) === 0) {
            $length = cString::getStringLength($this->_config['path']['frontend']) + 1;
            $shortFilename = cString::getPartOfString($filename, $length);
        } else { // for dirs
            $shortFilename = $filename;
        }

        if (!$isDir) {
            $status = $this->canWriteFile($filename);
        } else {
            $status = $this->canWriteDir($filename);
        }

        $title = sprintf(i18n("Can't write %s"), $shortFilename);
        $message = sprintf(i18n("Setup or CONTENIDO can't write to the file %s. Please change the file permissions to correct this problem."), $shortFilename);

        if (!$status) {
            if (cFileHandler::exists($filename)) {
                $perm = $this->predictCorrectFilePermissions($filename);

                switch ($perm) {
                    case self::CON_PREDICT_WINDOWS:
                        $predictMessage = i18n("Your Server runs Windows. Due to that, Setup can't recommend any file permissions.");
                        break;
                    case self::CON_PREDICT_NOTPREDICTABLE:
                        $predictMessage = sprintf(i18n("Due to a very restrictive environment, an advise is not possible. Ask your system administrator to enable write access to the file %s, especially in environments where ACL (Access Control Lists) are used."), $shortFilename);
                        break;
                    case self::CON_PREDICT_CHANGEPERM_SAMEOWNER:
                        $mfileperms = cString::getPartOfString(sprintf("%o", fileperms($filename)), -3);
                        $mfileperms[0] = intval($mfileperms[0]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server and the owner of your files are identical. You need to enable write access for the owner, e.g. using chmod u+rw %s, setting the file mask to %s or set the owner to allow writing the file."), $shortFilename, $mfileperms);
                        break;
                    case self::CON_PREDICT_CHANGEPERM_SAMEGROUP:
                        $mfileperms = cString::getPartOfString(sprintf("%o", fileperms($filename)), -3);
                        $mfileperms[1] = intval($mfileperms[1]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server's group and the group of your files are identical. You need to enable write access for the group, e.g. using chmod g+rw %s, setting the file mask to %s or set the group to allow writing the file."), $shortFilename, $mfileperms);
                        break;
                    case self::CON_PREDICT_CHANGEPERM_OTHERS:
                        $mfileperms = cString::getPartOfString(sprintf("%o", fileperms($filename)), -3);
                        $mfileperms[2] = intval($mfileperms[2]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server is not equal to the file owner, and is not in the webserver's group. It would be highly insecure to allow world write access to the files. If you want to install anyways, enable write access for all others, e.g. using chmod o+rw %s, setting the file mask to %s or set the others to allow writing the file."), $shortFilename, $mfileperms);
                        break;
                }
            } else {
                $target = dirname($filename);

                $perm = $this->predictCorrectFilePermissions($target);

                switch ($perm) {
                    case self::CON_PREDICT_WINDOWS:
                        $predictMessage = i18n("Your Server runs Windows. Due to that, Setup can't recommend any directory permissions.");
                        break;
                    case self::CON_PREDICT_NOTPREDICTABLE:
                        $predictMessage = sprintf(i18n("Due to a very restrictive environment, an advise is not possible. Ask your system administrator to enable write access to the file or directory %s, especially in environments where ACL (Access Control Lists) are used."), dirname($shortFilename));
                        break;
                    case self::CON_PREDICT_CHANGEPERM_SAMEOWNER:
                        $mfileperms = cString::getPartOfString(sprintf("%o", @fileperms($target)), -3);
                        $mfileperms[0] = intval($mfileperms[0]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server and the owner of your directory are identical. You need to enable write access for the owner, e.g. using chmod u+rw %s, setting the directory mask to %s or set the owner to allow writing the directory."), dirname($shortFilename), $mfileperms);
                        break;
                    case self::CON_PREDICT_CHANGEPERM_SAMEGROUP:
                        $mfileperms = cString::getPartOfString(sprintf("%o", @fileperms($target)), -3);
                        $mfileperms[1] = intval($mfileperms[1]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server's group and the group of your directory are identical. You need to enable write access for the group, e.g. using chmod g+rw %s, setting the directory mask to %s or set the group to allow writing the directory."), dirname($shortFilename), $mfileperms);
                        break;
                    case self::CON_PREDICT_CHANGEPERM_OTHERS:
                        $mfileperms = cString::getPartOfString(sprintf("%o", @fileperms($target)), -3);
                        $mfileperms[2] = intval($mfileperms[2]) | 0x6;
                        $predictMessage = sprintf(i18n("Your web server is not equal to the directory owner, and is not in the webserver's group. It would be highly insecure to allow world write access to the directory. If you want to install anyways, enable write access for all others, e.g. using chmod o+rw %s, setting the directory mask to %s or set the others to allow writing the directory."), dirname($shortFilename), $mfileperms);
                        break;
                }
            }

            $this->storeResult(false, $severity, $title, $message . "<br><br>" . ($predictMessage ?? ''));
            if ($title && $message) {
                $status = false;
            }
        }

        return $status;
    }

    /**
     * Returns `true` if the test passed; otherwise, `false`.
     * @throws cException|cInvalidArgumentException
     */
    public function testFrontendFolderCreation(): bool
    {
        $directories = [
            'cms/cache',
            'cms/cache/code',
            'cms/css',
            'cms/data',
            'cms/data/layouts',
            'cms/data/modules',
            'cms/data/version',
            'cms/data/version/css',
            'cms/data/version/js',
            'cms/data/version/layout',
            'cms/data/version/module',
            'cms/data/version/templates',
            'cms/js',
            'cms/templates',
            'cms/upload'
        ];

        $ret = true;

        foreach ($directories as $dir) {
            if (!cDirHandler::exists('../' . $dir)) {
                if (!mkdir('../' . $dir)) {
                    $ret = false;
                    $this->storeResult(
                        false,
                        self::C_SEVERITY_WARNING,
                        sprintf(i18n("Could not find or create directory %s"), $dir),
                        i18n("The frontend expects certain directories to exist and it needs to be able to write to these directories. You have to set chmod rights 755 to these directories.")
                    );
                } elseif (!cDirHandler::chmod('../' . $dir, cDirHandler::getDefaultPermissions())) {
                    $ret = false;
                    $this->storeResult(
                        false,
                        self::C_SEVERITY_WARNING,
                        sprintf(i18n("Could not find or create directory %s"), $dir),
                        i18n("The frontend expects certain directories to exist and it needs to be able to write to these directories. You have to set chmod rights 755 to these directories.")
                    );
                }
            }
        }

        return $ret;
    }

    /**
     * Checks for the open_basedir directive and returns one of the `CON_BASEDIR_*` constants.
     */
    public function checkOpenBasedirCompatibility(): int
    {
        $value = $this->getPHPIniSetting('open_basedir');

        if ($this->isWindows()) {
            $aBasedirEntries = explode(';', $value);
        } else {
            $aBasedirEntries = explode(':', $value);
        }

        if (count($aBasedirEntries) == 1 && $aBasedirEntries[0] == $value) {
            return self::CON_BASEDIR_NORESTRICTION;
        }

        if (in_array('.', $aBasedirEntries) && count($aBasedirEntries) == 1) {
            return self::CON_BASEDIR_DOTRESTRICTION;
        }

        $sCurrentDirectory = getcwd();

        foreach ($aBasedirEntries as $entry) {
            if (cString::findFirstOccurrenceCI($sCurrentDirectory, $entry)) {
                return self::CON_BASEDIR_RESTRICTIONSUFFICIENT;
            }
        }

        return self::CON_BASEDIR_INCOMPATIBLE;
    }

    /**
     * Checks the available image resizer classes and functions
     *
     * @return int Returns one of the CON_IMAGERESIZE constants
     * @throws cException|cInvalidArgumentException
     */
    public function checkImageResizer(): int
    {
        $iGDStatus = $this->isPHPExtensionLoaded('gd');

        if ($iGDStatus == self::CON_EXTENSION_AVAILABLE) {
            return self::CON_IMAGERESIZE_GD;
        }

        if (function_exists('imagecreate')) {
            return self::CON_IMAGERESIZE_GD;
        }

        if (function_exists('checkAndInclude')) {
            checkAndInclude($this->_config['path']['contenido'] . 'includes/functions.api.images.php');
        } else {
            cInclude('includes', 'functions.api.images.php');
        }
        if (cApiIsImageMagickAvailable()) {
            return self::CON_IMAGERESIZE_IMAGEMAGICK;
        }

        if ($iGDStatus === self::CON_EXTENSION_CANTCHECK) {
            return self::CON_IMAGERESIZE_CANTCHECK;
        } else {
            return self::CON_IMAGERESIZE_NOTHINGAVAILABLE;
        }
    }

    /**
     * @throws cDbException|cException
     */
    public function checkSetupMysql(
        string $setupType,
        string $databaseName,
        string $databasePrefix,
        string $charset = '',
        string $collation = '',
        string $engine = ''
    ): void {
        switch ($setupType) {
            case 'setup':

                try {
                    $db = getSetupMySQLDBConnection(false);
                } catch (cDbException $e) {
                    $this->storeResult(
                        false,
                        cSystemtest::C_SEVERITY_ERROR,
                        i18n("Could not connect to MySQL database"),
                        $e->getMessage()
                    );
                    return;
                }

                // Check if the database exists
                $status = checkMySQLDatabaseExists($db, $databaseName);

                if ($status) {
                    // Yes, database exists
                    $db = getSetupMySQLDBConnection();
                    $db->connect();

                    // Check if data already exists
                    $db->query("SHOW TABLES LIKE '%s_actions'", $databasePrefix);

                    if ($db->nextRecord()) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_ERROR, i18n("MySQL database already exists and seems to be filled"),
                            sprintf(
                                i18n("Setup checked the database %s and found the table %s. It seems that you already have a CONTENIDO installation in this database. If you want to install anyways, change the database prefix. If you want to upgrade from a previous version, choose 'upgrade' as setup type."),
                                $databaseName,
                                sprintf("%s_actions", $databasePrefix)
                            )
                        );
                        return;
                    }

                    // Check if data already exists
                    $db->query("SHOW TABLES LIKE '%s_test'", $databasePrefix);
                    if ($db->nextRecord()) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_ERROR,
                            i18n("MySQL test table already exists in the database"),
                            sprintf(
                                i18n("Setup checked the database %s and found the test table %s. Please remove it before continuing."),
                                $databaseName,
                                sprintf("%s_test", $databasePrefix)
                            )
                        );
                        return;
                    }

                    // Good, table doesn't exist. Check for database permissions
                    $status = checkMySQLTableCreation($db, $databaseName, sprintf("%s_test", $databasePrefix));
                    if (!$status) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_ERROR,
                            i18n("Unable to create tables in the selected MySQL database"),
                            sprintf(
                                i18n("Setup tried to create a test table in the database %s and failed. Please assign table creation permissions to the database user you entered, or ask an administrator to do so."),
                                $databaseName
                            )
                        );
                        return;
                    }

                    // Good, we could create a table. Now remove it again
                    $status = checkMySQLDropTable($db, $databaseName, sprintf("%s_test", $databasePrefix));
                    if (!$status) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_WARNING,
                            i18n("Unable to remove the test table"),
                            sprintf(
                                i18n("Setup tried to remove the test table %s in the database %s and failed due to insufficient permissions. Please remove the table %s manually."),
                                sprintf("%s_test", $databasePrefix),
                                $databaseName,
                                sprintf("%s_test", $databasePrefix)
                            )
                        );
                    }
                } else {
                    $db->connect();
                    // Check if database can be created
                    $status = checkMySQLDatabaseCreation($db, $databaseName, $charset, $collation);
                    if (!$status) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_ERROR,
                            i18n("Unable to create the database in the MySQL server"),
                            i18n("Setup tried to create a test database and failed. Please assign database creation permissions to the database user you entered, ask an administrator to do so, or create the database manually.")
                        );
                        return;
                    }

                    // Check for database permissions
                    $status = checkMySQLTableCreation($db, $databaseName, sprintf("%s_test", $databasePrefix));
                    if (!$status) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_ERROR,
                            i18n("Unable to create tables in the selected MySQL database"),
                            sprintf(
                                i18n("Setup tried to create a test table in the database %s and failed. Please assign table creation permissions to the database user you entered, or ask an administrator to do so."),
                                $databaseName
                            )
                        );
                        return;
                    }

                    // Good, we could create a table. Now remove it again
                    $status = checkMySQLDropTable($db, $databaseName, sprintf("%s_test", $databasePrefix));
                    if (!$status) {
                        $this->storeResult(
                            false,
                            cSystemtest::C_SEVERITY_WARNING,
                            i18n("Unable to remove the test table"),
                            sprintf(
                                i18n("Setup tried to remove the test table %s in the database %s and failed due to insufficient permissions. Please remove the table %s manually."),
                                sprintf("%s_test", $databasePrefix),
                                $databaseName,
                                sprintf("%s_test", $databasePrefix)
                            )
                        );
                    }
                }
                break;
            case 'upgrade':
                $db = getSetupMySQLDBConnection(false);

                // Check if the database exists
                $status = checkMySQLDatabaseExists($db, $databaseName);
                if (!$status) {
                    $this->storeResult(
                        false,
                        cSystemtest::C_SEVERITY_ERROR,
                        i18n("No data found for the upgrade"),
                        sprintf(
                            i18n("Setup tried to locate the data for the upgrade, however, the database %s doesn't exist. You need to copy your database first before running setup."),
                            $databaseName
                        )
                    );
                    return;
                }

                $db = getSetupMySQLDBConnection();

                // Check if data already exists
                $sql = "SHOW TABLES LIKE '%s_actions'";
                $db->query(sprintf($sql, $databasePrefix));
                if (!$db->nextRecord()) {
                    $this->storeResult(
                        false,
                        cSystemtest::C_SEVERITY_ERROR,
                        i18n("No data found for the upgrade"),
                        sprintf(
                            i18n("Setup tried to locate the data for the upgrade, however, the database %s contains no tables. You need to copy your database first before running setup."),
                            $databaseName
                        )
                    );
                    return;
                }

                break;
        }
    }

}
