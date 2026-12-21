<?php

/**
 * This file contains the registry class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     Dominik Ziegler
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class contains functions for global interaction in CONTENIDO.
 *
 * @package    Core
 * @subpackage Backend
 */
class cRegistry
{
    /**
     * Container for application variables.
     * Meant to set and get application wide variables as an alternative to
     * store them in global scope.
     */
    protected static array $appVars = [];

    /**
     * Container for ok messages.
     * @author frederic.schneider
     */
    protected static array $okMessages = [];

    /**
     * Container for information messages.
     * @author konstantinos.katikakis
     */
    protected static array $infoMessages = [];

    /**
     * Container for error messages.
     * @author konstantinos.katikakis
     */
    protected static array $errorMessages = [];

    /**
     * Container for warning messages.
     * @author konstantinos.katikakis
     */
    protected static array $warningMessages = [];

    private static ?cApiLanguage $language = null;

    private static ?cApiClient $client = null;

    private static ?cApiArticle $article = null;

    private static ?cApiArticleLanguage $articleLanguage = null;

    private static ?cApiCategory $category = null;

    private static ?cApiCategoryLanguage $categoryLanguage = null;

    private static ?cApiCategoryArticle $categoryArticle = null;

    /**
     * Function which returns path after the last possible place changing via
     * configuration file.
     *
     * @param bool $relativeToRoot Flag to return relative path from project root.
     *         Since CONTENIDO 4.10.2
     * @author konstantinos.katikakis
     */
    public static function getBackendPath(bool $relativeToRoot = false): string
    {
        $cfg = self::getConfig();
        if (!$relativeToRoot) {
            return $cfg['path']['contenido'];
        } else {
            return str_replace($cfg['path']['frontend'] . '/', '', $cfg['path']['contenido']);
        }
    }

    /**
     * Function which returns the backend URL after the last possible place
     * changing via configuration file.
     * @author konstantinos.katikakis
     */
    public static function getBackendUrl(): string
    {
        $cfg = self::getConfig();
        return $cfg['path']['contenido_fullhtml'];
    }

    /**
     * Function which returns path after the last possible place changing via configuration file.
     * The path point to the current client.
     * @author konstantinos.katikakis
     */
    public static function getFrontendPath(): string
    {
        $cfgClient = self::getClientConfig();
        $client = self::getClientId();
        return $cfgClient[$client]['path']['frontend'];
    }

    /**
     * Function which returns URL after the last possible place changing via configuration file.
     * The path point to the current client.
     * @author konstantinos.katikakis
     */
    public static function getFrontendUrl(): string
    {
        $cfgClient = self::getClientConfig();
        $client = self::getClientId();
        return $cfgClient[$client]['path']['htmlpath'];
    }

    /**
     * Returns the CONTENIDO Session ID stored in the global variable "contenido".
     */
    public static function getBackendSessionId(): string
    {
        return (string) self::fetchGlobalVariable('contenido');
    }

    /**
     * Returns the CONTENIDO backend language stored in the global variable "belang" (e.g. 'de_DE', 'en_US', etc.).
     */
    public static function getBackendLanguage(): string
    {
        return (string) self::fetchGlobalVariable('belang');
    }

    /**
     * Returns the two-letter language code (e.g. 'de', 'en', etc.) of the CONTENIDO backend language.
     * @since CONTENIDO 4.11.0-alpha
     */
    public static function getBackendLanguageCode(): string
    {
        // NOTE: No need to use the `cString` functions here, the backend language string contains ASCII characters
        return substr(strtolower(self::getBackendLanguage()), 0, 2);
    }

    /**
     * Checks if the edit mode in backend is active or not stored in the global variable "edit".
     */
    public static function isBackendEditMode(): bool
    {
        return self::fetchGlobalVariable('edit', false);
    }

    /**
     * Checks if the visual edit mode in backend is active (contenido session and global variable "tpl_visual").
     * @since CONTENIDO 4.10.2
     */
    public static function isBackendVisualEditMode(): bool
    {
        return self::getBackendSessionId() && self::getArea() === 'tpl_visual';
    }

    /**
     * Returns the current language ID stored in the global variable "lang".
     */
    public static function getLanguageId(): int
    {
        return (int) self::fetchGlobalVariable(
            'lang',
            self::fetchGlobalVariable('load_lang', 0)
        );
    }

    /**
     * Returns the configured language ID to load stored in the global variable "load_lang",
     * set in __FRONTEND_PATH__/data/config/config.php.
     * @since CONTENIDO 4.10.2
     */
    public static function getLoadLanguageId(): int
    {
        return (int) self::fetchGlobalVariable('load_lang', 0);
    }

    /**
     * Returns the loaded cApiLanguage object for the current language.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getLanguage(bool $forceRefresh = false): cApiLanguage
    {
        $id = self::getLanguageId();
        if (
            $forceRefresh
            || !self::$language instanceof cApiLanguage
            || (int) self::$language->getId() !== $id
        ) {
            self::$language = self::fetchItemObject('cApiLanguage', $id);
        }

        return self::$language;
    }

    /**
     * Returns the current client ID stored in the global variable "client".
     */
    public static function getClientId(): int
    {
        return (int) self::fetchGlobalVariable(
            'client',
            self::fetchGlobalVariable('load_client', 0)
        );
    }

    /**
     * Returns the configured client ID to load stored in the global variable "load_client".
     * @since CONTENIDO 4.10.2
     */
    public static function getLoadClientId(): int
    {
        return (int) self::fetchGlobalVariable('load_client', 0);
    }

    /**
     * Returns the ID of the client to switch to.
     * This is used for multi-client sites and can be defined by the get parameter in the url, e.g. 'changeclient=2'.
     * Value is stored in the global variable "changelang".
     * @since CONTENIDO 4.10.2
     */
    public static function getChangeClientId(): int
    {
        return (int) self::fetchGlobalVariable('changeclient', 0);
    }

    /**
     * Returns the loaded cApiClient object for the current client.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getClient(bool $forceRefresh = false): cApiClient
    {
        $id = self::getClientId();
        if (
            $forceRefresh
            || !self::$client instanceof cApiClient
            || (int) self::$client->getId() !== $id
        ) {
            self::$client = self::fetchItemObject('cApiClient', $id);
        }

        return self::$client;
    }

    /**
     * Returns the article id stored in the global variable "idart".
     *
     * @param bool $autoDetect [optional, default: false]
     *         If true, the value is tried to be detected automatically.
     */
    public static function getArticleId(bool $autoDetect = false): int
    {
        // TODO: autoDetect from front_content.php
        return (int) self::fetchGlobalVariable('idart', 0);
    }

    /**
     * Returns the loaded cApiArticle object for the current article.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getArticle(bool $forceRefresh = false): cApiArticle
    {
        $id = self::getArticleId();
        if (
            $forceRefresh
            || !self::$article instanceof cApiArticle
            || (int) self::$article->getId() !== $id
        ) {
            self::$article = self::fetchItemObject('cApiArticle', $id);
        }

        return self::$article;
    }

    /**
     * Returns the article language id stored in the global variable "idartlang".
     *
     * @param bool $autoDetect [optional, default: false]
     *         If true, the value is tried to be detected automatically.
     */
    public static function getArticleLanguageId(bool $autoDetect = false): int
    {
        // TODO: autoDetect from front_content.php
        return (int) self::fetchGlobalVariable('idartlang', 0);
    }

    /**
     * Returns the loaded cApiArticleLanguage object for the current article.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getArticleLanguage(bool $forceRefresh = false): cApiArticleLanguage
    {
        $id = self::getArticleLanguageId();
        if (
            $forceRefresh
            || !self::$articleLanguage instanceof cApiArticleLanguage
            || (int) self::$articleLanguage->getId() !== $id
        ) {
            self::$articleLanguage = self::fetchItemObject('cApiArticleLanguage', $id);
        }

        return self::$articleLanguage;
    }

    /**
     * Returns the category id stored in the global variable "idcat".
     *
     * @param bool $autoDetect [optional, default: false]
     *         If true, the value is tried to be detected automatically.
     */
    public static function getCategoryId(bool $autoDetect = false): int
    {
        // TODO: autoDetect from front_content.php
        return (int) self::fetchGlobalVariable('idcat', 0);
    }

    /**
     * Returns the loaded cApiCategory object for the current category.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getCategory(bool $forceRefresh = false): cApiCategory
    {
        $id = self::getCategoryId();
        if (
            $forceRefresh
            || !self::$category instanceof cApiCategory
            || (int) self::$category->getId() !== $id
        ) {
            self::$category = self::fetchItemObject('cApiCategory', $id);
        }

        return self::$category;
    }

    /**
     * Returns the category language id stored in the global variable "idcatlang".
     *
     * @param bool $autoDetect [optional, default: false]
     *         If true, the value is tried to be detected automatically.
     */
    public static function getCategoryLanguageId(bool $autoDetect = false): int
    {
        // TODO: autoDetect from front_content.php
        return (int) self::fetchGlobalVariable('idcatlang', 0);
    }

    /**
     * Returns the loaded cApiCategoryLanguage object for the current category.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getCategoryLanguage(bool $forceRefresh = false): cApiCategoryLanguage
    {
        $id = self::getCategoryLanguageId();
        if (
            $forceRefresh
            || !self::$categoryLanguage instanceof cApiCategoryLanguage
            || (int) self::$categoryLanguage->getId() !== $id
        ) {
            self::$categoryLanguage = self::fetchItemObject('cApiCategoryLanguage', $id);
        }

        return self::$categoryLanguage;
    }

    /**
     * Returns the category/article relation id stored in the global variable "idcatart".
     *
     * @param bool $autoDetect [optional; default: false]
     *         If true, the value is tried to be detected automatically.
     */
    public static function getCategoryArticleId(bool $autoDetect = false): int
    {
        // TODO: autoDetect from front_content.php
        return (int) self::fetchGlobalVariable('idcatart', 0);
    }

    /**
     * Returns the loaded cApiCategoryArticle object for the current category/article relation.
     *
     * @param bool $forceRefresh Flag to re-instantiate an existing object.
     * @throws cInvalidArgumentException
     */
    public static function getCategoryArticle(bool $forceRefresh = false): cApiCategoryArticle
    {
        $id = self::getCategoryArticleId();
        if (
            $forceRefresh
            || !self::$categoryArticle instanceof cApiCategoryArticle
            || (int) self::$categoryArticle->getId() !== $id
        ) {
            self::$categoryArticle = self::fetchItemObject('cApiCategoryArticle', $id);
        }

        return self::$categoryArticle;
    }

    /**
     * Returns the current module ID.
     * Note: This function will work only within module code.
     */
    public static function getCurrentModuleId(): int
    {
        return (int) self::fetchGlobalVariable('cCurrentModule', 0);
    }

    /**
     * Returns the current container ID.
     * Note: This function will work only within module code.
     */
    public static function getCurrentContainerId(): int
    {
        return (int) self::fetchGlobalVariable('cCurrentContainer', 0);
    }

    /**
     * Returns the current frame id stored in the global variable "frame".
     * @author thomas.stauer
     */
    public static function getFrame(): string
    {
        return (string) self::fetchGlobalVariable('frame', '');
    }

    /**
     * Return the session object stored in the global variable "sess".
     */
    public static function getSession(): ?cSession
    {
        $value = self::fetchGlobalVariable('sess');

        return $value instanceof cSession ? $value : null;
    }

    /**
     * Returns the auth object stored in the global variable "auth".
     */
    public static function getAuth(): ?cAuth
    {
        $value = self::fetchGlobalVariable('auth');

        return $value instanceof cAuth ? $value : null;
    }

    /**
     * Returns the area stored in the global variable "area".
     *
     * @author thomas.stauer
     */
    public static function getArea(): string
    {
        return (string) self::fetchGlobalVariable('area');
    }

    /**
     * Returns the action stored in the global variable "action".
     *
     * @author jann.diekmann
     */
    public static function getAction(): string
    {
        return (string) self::fetchGlobalVariable('action');
    }

    /**
     * Returns the language when switching languages. Must be set for URL-Build.
     * Stored in the global variable "changelang".
     *
     * @author jann.diekmann
     */
    public static function getChangeLang(): int
    {
        return (int) self::fetchGlobalVariable('changelang');
    }

    /**
     * Returns the global "idcat" and "idart" of the Error-Site stored in the client configuration.
     *
     * @return array{idcat: int, idart: int}
     * @author jann.diekmann
     */
    public static function getErrSite(): array
    {
        $idcat = self::fetchGlobalVariable('errsite_idcat');
        $idart = self::fetchGlobalVariable('errsite_idart');

        return [
            'idcat' => $idcat[1],
            'idart' => $idart[1]
        ];
    }

    /**
     * Returns the permission object stored in the global variable "perm".
     */
    public static function getPerm(): ?cPermission
    {
        $value = self::fetchGlobalVariable('perm');

        return $value instanceof cPermission ? $value : null;
    }

    /**
     * Returns the configuration array stored in the global variable "cfg".
     */
    public static function getConfig(): array
    {
        return self::fetchGlobalVariable('cfg', []);
    }

    /**
     * This function returns either a full configuration section or the value
     * for a certain configuration option if a $optionName is given.
     * In this case a $default value can be given which will be returned if this
     * option is not defined.
     */
    public static function getConfigValue(
        ?string $sectionName = null,
        ?string $optionName = null,
        mixed $defaultValue = null
    ): mixed {
        // get general configuration array
        $cfg = self::getConfig();

        // determine configuration section
        $section = [];
        if (isset($cfg[$sectionName])) {
            $section = $cfg[$sectionName];
        }
        if ($optionName === null) {
            return $section;
        }

        // determine configuration value for certain option name of
        // configuration section
        if (is_array($section) && isset($section[$optionName])) {
            return $section[$optionName];
        } else {
            return $defaultValue;
        }
    }

    /**
     * Returns the client configuration array stored in the global variable "cfgClient".
     * If no client ID is specified or is 0 the complete array is returned.
     *
     * @param int|string $clientId Client ID
     * @todo Client id should be of type int!
     */
    public static function getClientConfig(int|string $clientId = 0): array
    {
        $clientConfig = self::fetchGlobalVariable('cfgClient', []);

        if ($clientId == 0) {
            return $clientConfig;
        }

        return $clientConfig[$clientId] ?? [];
    }

    /**
     * Returns a new CONTENIDO database object.
     *
     * @return cDb
     * @todo perhaps its better to instantiate only one object and reset it on call
     */
    public static function getDb(): cDb
    {
        try {
            $db = new cDb();
        } catch (Exception $e) {
            die($e->getMessage());
        }

        return $db;
    }

    /**
     * Fetches the database table name with its prefix.
     *
     * @param string $index Name of the index
     */
    public static function getDbTableName(string $index): string
    {
        $cfg = self::getConfig();

        if (!is_array($cfg['tab']) || !isset($cfg['tab'][$index])) {
            return '';
        }

        return $cfg['tab'][$index];
    }

    /**
     * Return the global CONTENIDO Execution Chain Registry.
     * @deprecated [2026-01-01] Since CONTENIDO 4.10.2, use {@see cApiCecRegistry::getInstance()} instead!
     */
    public static function getCecRegistry(): cApiCecRegistry
    {
        return self::fetchGlobalVariable('_cecRegistry');
    }

    /**
     * Setter for an application variable.
     *
     * @param string $key
     * @param mixed $value
     */
    public static function setAppVar(string $key, mixed $value): void
    {
        self::$appVars[$key] = $value;
    }

    /**
     * Getter for an application variable.
     *
     * @param mixed $default Default value to return, if the application variable doesn't exist
     */
    public static function getAppVar(string $key, mixed $default = null): mixed
    {
        return self::$appVars[$key] ?? $default;
    }

    /**
     * Unsets an existing application variable.
     */
    public static function unsetAppVar(string $key): void
    {
        if (isset(self::$appVars[$key])) {
            unset(self::$appVars[$key]);
        }
    }

    /**
     * Fetches the global variable requested.
     * If variable is not set, the default value is returned.
     *
     * @param string $variableName Name of the global variable
     * @param mixed|null $defaultValue Default value
     */
    final protected static function fetchGlobalVariable(string $variableName, mixed $defaultValue = null): mixed
    {
        return $GLOBALS[$variableName] ?? $defaultValue;
    }

    /**
     * Fetches the corresponding Item object for the specific class name and its primary key value.
     *
     * @template T of Item
     * @param class-string<T> $apiClassName
     * @return T
     * @throws cInvalidArgumentException
     *         if the given objectId is not greater than 0 or the given class does not exist
     */
    final protected static function fetchItemObject(string $apiClassName, int $objectId)
    {
        if ($objectId <= 0) {
            throw new cInvalidArgumentException('Object ID must be greater than 0.');
        }

        if (!class_exists($apiClassName)) {
            throw new cInvalidArgumentException(
                'Requested API object was not found: \'' . $apiClassName . '\''
            );
        }

        return new $apiClassName($objectId);
    }

    /**
     * Bootstraps the CONTENIDO framework and initializes the global variables sess, auth and perm.
     *
     * @param array $features Array with class name definitions
     */
    final public static function bootstrap(array $features): void
    {
        $cfg = self::getConfig();

        $featureClasses = [
            'sess' => null,
            'auth' => null,
            'perm' => null,
        ];

        foreach (array_keys($featureClasses) as $feature) {
            if (isset($cfg['bootstrap'][$feature]) && class_exists($cfg['bootstrap'][$feature])) {
                $featureClasses[$feature] = $cfg['bootstrap'][$feature];
            } elseif (isset($features[$feature]) && class_exists($features[$feature])) {
                $featureClasses[$feature] = $features[$feature];
            }
        }

        $sessClass = $featureClasses['sess'];
        $authClass = $featureClasses['auth'];
        $permClass = $featureClasses['perm'];

        if (isset($sessClass)) {
            global $sess;
            if (!$sess instanceof cSession) {
                /** @var cSession $sess */
                $sess = new $sessClass();
                $sess->start();
            }
        }

        if (isset($authClass)) {
            global $auth;
            if (!$auth instanceof cAuth) {
                /** @var cAuth $auth */
                $auth = new $authClass();
            }
            $auth->start();
        }

        if (isset($permClass)) {
            global $perm;
            if (!$perm instanceof cPermission) {
                /** @var cPermission $perm */
                $perm = new $permClass();
            }
        }

        self::bootstrapEncodings();
    }

    /**
     * Initializes the encoding array if it has been not initialized yet.
     *
     * @since CONTENIDO 4.10.2
     */
    final public static function bootstrapEncodings(bool $forceRefresh = false): void
    {
        // NOTE: The global variable is needed, since some parts still rely on it!
        global $encoding;

        $sess = self::getSession();
        $sess->register('encoding');

        $languageEncodings = self::getAppVar('languageEncodings', []);

        if ($forceRefresh || $languageEncodings === []) {
            try {
                $languageCollection = new cApiLanguageCollection();
                $languageEncodings = $languageCollection->getLanguageIdEncodingMap();
            } catch (cDbException|cException $e) {
                cError($e->getMessage());
                $languageEncodings = [];
            }

            self::setAppVar('languageEncodings', $languageEncodings);
        }

        $encoding = $languageEncodings;
    }

    /**
     * Shutdowns the CONTENIDO framework on page close.
     *
     * @throws cInvalidArgumentException
     * @author frederic.schneider
     */
    final public static function shutdown(bool $debugShowAll = true): void
    {
        static $shutdownInvoked;

        if (isset($shutdownInvoked)) {
            return;
        }
        $shutdownInvoked = true;

        if ($debugShowAll) {
            cDebug::showAll();
        }

        $sess = self::getSession();
        $sess?->freeze();
    }

    /**
     * Stores an ok message in the cRegistry.
     *
     * @author frederic.schneider
     */
    public static function addOkMessage(string $message): void
    {
        self::$okMessages[] = $message;
    }

    /**
     * Stores an information massage in the cRegistry.
     *
     * @author konstantinos.katikakis
     */
    public static function addInfoMessage(string $message): void
    {
        self::$infoMessages[] = $message;
    }

    /**
     * Stores an error message in the cRegistry.
     *
     * @author konstantinos.katikakis
     */
    public static function addErrorMessage(string $message): void
    {
        self::$errorMessages[] = $message;
    }

    /**
     * Stores a warning massage in the cRegistry.
     *
     * @author konstantinos.katikakis
     */
    public static function addWarningMessage(string $message): void
    {
        self::$warningMessages[] = $message;
    }

    /**
     * Appends the last ok message that will be outputted
     *
     * @author frederic.schneider
     */
    public static function appendLastOkMessage(string $message): void
    {
        $key = cArray::getLastKey(self::$okMessages);
        if (is_null($key)) {
            self::$okMessages[] = $message;
        } else {
            self::$okMessages[$key] .= '<br>' . $message;
        }
    }

    /**
     * Appends the last info message that will be outputted
     *
     * @author mischa.holz
     */
    public static function appendLastInfoMessage(string $message): void
    {
        $key = cArray::getLastKey(self::$infoMessages);
        if (is_null($key)) {
            self::$infoMessages[] = $message;
        } else {
            self::$infoMessages[$key] .= '<br>' . $message;
        }
    }

    /**
     * Appends the last error message that will be outputted
     *
     * @author mischa.holz
     */
    public static function appendLastErrorMessage(string $message): void
    {
        $key = cArray::getLastKey(self::$errorMessages);
        if (is_null($key)) {
            self::$errorMessages[] = $message;
        } else {
            self::$errorMessages[$key] .= '<br>' . $message;
        }
    }

    /**
     * Appends the last warning that will be outputted
     *
     * @author mischa.holz
     */
    public static function appendLastWarningMessage(string $message): void
    {
        $key = cArray::getLastKey(self::$warningMessages);
        if (is_null($key)) {
            self::$warningMessages[] = $message;
        } else {
            self::$warningMessages[$key] .= '<br>' . $message;
        }
    }

    /**
     * Return an array with ok message
     *
     * @author frederic.schneider
     */
    public static function getOkMessages(): array
    {
        return self::$okMessages;
    }

    /**
     * Returns an array with information messages.
     *
     * @author konstantinos.katikakis
     */
    public static function getInfoMessages(): array
    {
        return self::$infoMessages;
    }

    /**
     * Returns an array with error messages.
     *
     * @author konstantinos.katikakis
     */
    public static function getErrorMessages(): array
    {
        return self::$errorMessages;
    }

    /**
     * Returns an array with warning messages.
     *
     * @author konstantinos.katikakis
     */
    public static function getWarningMessages(): array
    {
        return self::$warningMessages;
    }

    /**
     * Returns true if the DNT header is not set or not equal to 1.
     * Returns false if the DNT header is equal to 1.
     *
     * @return bool Whether tracking is allowed by the DNT header
     */
    public static function isTrackingAllowed(): bool
    {
        return cSecurity::toInteger($_SERVER['HTTP_DNT'] ?? '0') != 1;
    }

    /**
     * Returns the actual encoding (standard: utf-8)
     *
     * @param ?int $languageId The id of the language to to get the encoding for.
     *      Default language id is the curren used language in the system.
     *      Since CONTENIDO 4.10.2.
     * @return string|bool Name of encoding or false if no language found
     * TODO The return value should be `string|null` or the default value 'utf-8'
     */
    public static function getEncoding(?int $languageId = null): bool|string
    {
        $languageEncodings = self::getAppVar('languageEncodings', []);
        $id = $languageId ?: self::getLanguageId();

        if (!isset($languageEncodings[$id])) {
            try {
                $apiLanguage = new cApiLanguage($id);
            } catch (cDbException|cException $e) {
                cError($e->getMessage());
                return false;
            }
            if ($apiLanguage->isLoaded()) {
                $languageEncodings[$id] = trim($apiLanguage->get('encoding'));
                self::setAppVar('languageEncodings', $languageEncodings);
            }
        }

        return $languageEncodings[$id] ?? false;
    }

    /**
     * Returns the list of all language ids and their related encodings.
     *
     * @return array<int, string> Key is the language and ans the value the encoding.
     */
    public static function getEncodings(bool $forceRefresh = false): array
    {
        self::bootstrapEncodings($forceRefresh);

        return self::getAppVar('languageEncodings', []);
    }
}
