<?php

/**
 * This file contains the update notifier class.
 *
 * @package    Core
 * @subpackage Security
 * @author     Dominik Ziegler
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class contains the function for the update notifier.
 *
 * @package    Core
 * @subpackage Security
 */
class cUpdateNotifier
{
    /**
     * Minor release for the simplexml xpath() method
     */
    protected string $minorRelease = '';

    /**
     * Host for vendor XML
     */
    protected string $vendorHost = "https://www.contenido.org";

    /**
     * Path to files
     */
    protected string $vendorHostPath = "con_version_check_feeds/";

    /**
     * Vendor XML file
     */
    protected string $vendorXmlFile = "vendor.xml";

    /**
     * German Vendor RSS file
     */
    protected string $vendorRssDeFile = "rss_de.xml";

    /**
     * English Vendor RSS file
     */
    protected string $vendorRssEnFile = "rss_en.xml";

    /**
     * Language specific RSS file
     */
    protected string $rssFile = "";

    /**
     * Timestamp cache file
     */
    protected string $timestampCacheFile = "update.txt";

    /**
     * Content of the XML file
     */
    protected string $xmlContent = '';

    /**
     * Content of the language specific RSS file
     */
    protected string $rssContent = "";

    /**
     * Current available vendor version
     */
    protected string $vendorVersion = "";

    /**
     * Download URL
     */
    protected string $vendorURL = "https://www.contenido.org/de/redir";

    /**
     * Current backend language
     */
    protected string $backendLanguage = "";

    /**
     * Contains the cache path.
     */
    protected string $cacheDirectory = "";

    /**
     * SimpleXML object
     */
    protected ?SimpleXMLElement $xmlObj = null;

    /**
     * Properties object
     */
    protected cApiPropertyCollection $propertiesColl;

    /**
     * Session object
     */
    protected ?cSession $session = null;

    /**
     * Timeout for the fsockopen connection
     */
    protected int $connectTimeout = 3;

    /**
     * Cache duration in minutes
     */
    protected int $cacheDuration = 60;

    /**
     * Check for system setting
     */
    protected bool $isEnableCheck = false;

    /**
     * Check for system setting Rss
     */
    protected bool $isEnableCheckRss = false;

    /**
     * If true CONTENIDO displays a special error message due to missing write permissions.
     */
    protected bool $hasNoWritePermissions = false;

    /**
     * Display update notification based on user rights (sysadmin only)
     */
    protected bool $isEnableView = false;

    /**
     * Update necessity
     */
    protected bool $isUpdateNecessity = false;

    protected string $errorOutput;

    /**
     * Vendor host reachability.
     */
    private bool $isVendorHostReachable = true;

    /**
     * Property configuration array
     */
    protected array $propConf = [
        "itemType" => "update",
        "itemID" => 1,
        "type" => "file_check",
        "name" => "xml",
    ];

    /**
     * System property configuration array for update notification
     */
    protected array $sysPropConf = [
        "type" => "update",
        "name" => "check",
    ];

    /**
     * System property configuration array for rss notification
     */
    protected array $sysPropConfRss = [
        "type" => "update",
        "name" => "news_feed",
    ];

    /**
     * System property configuration array for update period
     */
    protected array $sysPropConfPeriod = [
        "type" => "update",
        "name" => "check_period",
    ];

    /**
     * CONTENIDO configuration array
     */
    protected array $cfg = [];

    /**
     * Constructor to create an instance of this class.
     *
     * @throws cInvalidArgumentException|cException
     */
    public function __construct(
        array $cfg,
        cApiUser $oUser,
        cPermission $oPerm,
        cSession $session,
        string $backendLanguage
    ) {
        $this->propertiesColl = new cApiPropertyCollection();
        $this->session = $session;
        $this->cfg = $cfg;
        $this->backendLanguage = $backendLanguage;

        if ($oPerm->isSysadmin($oUser) != 1) {
            $this->isEnableView = false;
        } else {
            $this->isEnableView = true;

            $action = !empty($_GET['do']) ? $_GET['do'] : '';
            if ($action != '') {
                $this->updateSystemProperty($action);
            }

            $sPropUpdate = getSystemProperty($this->sysPropConf['type'], $this->sysPropConf['name']);
            $sPropRSS = getSystemProperty($this->sysPropConfRss['type'], $this->sysPropConfRss['name']);
            $sPeriod = getSystemProperty($this->sysPropConfPeriod['type'], $this->sysPropConfPeriod['name']);
            $iPeriod = cSecurity::toInteger($sPeriod);

            if ($sPropUpdate === 'true' || $sPropRSS === 'true') {
                if ($sPropUpdate === 'true') {
                    $this->isEnableCheck = true;
                }

                if ($sPropRSS === 'true') {
                    $this->isEnableCheckRss = true;
                }

                // default cache duration of 60 minutes
                if ($iPeriod >= 60) {
                    $this->cacheDuration = $iPeriod;
                } else {
                    $this->cacheDuration = 60;
                }

                $this->setCachePath();
                if ($this->cacheDirectory != '') {
                    $this->setRSSFile();
                    $this->detectMinorRelease();
                    $this->checkUpdateNecessity();
                    $this->readVendorContent();
                }
            }
        }
    }

    /**
     * Sets the actual RSS file for the reader
     */
    protected function setRSSFile(): void
    {
        if ($this->backendLanguage === "de_DE") {
            $this->rssFile = $this->vendorRssDeFile;
        } else {
            $this->rssFile = $this->vendorRssEnFile;
        }
    }

    /**
     * Updates the system property for activation/deactivation requests
     */
    protected function updateSystemProperty(string $action): void
    {
        if ($action === "activate") {
            setSystemProperty($this->sysPropConf['type'], $this->sysPropConf['name'], 'true');
        } elseif ($action === "deactivate") {
            setSystemProperty($this->sysPropConf['type'], $this->sysPropConf['name'], 'false');
        } elseif ($action === "activate_rss") {
            setSystemProperty($this->sysPropConfRss['type'], $this->sysPropConfRss['name'], 'true');
        } elseif ($action === "deactivate_rss") {
            setSystemProperty($this->sysPropConfRss['type'], $this->sysPropConfRss['name'], 'false');
        }
    }

    /**
     * Sets the cache path
     */
    protected function setCachePath(): void
    {
        $cachePath = $this->cfg['path']['contenido_cache'];
        if (!is_dir($cachePath)) {
            mkdir($cachePath, cDirHandler::getDefaultPermissions());
        }

        if (!cFileHandler::writeable($cachePath)) {
            // setting special flag for error message
            $this->hasNoWritePermissions = true;
        } else {
            $this->cacheDirectory = $cachePath;
        }
    }

    /**
     * Checks if the xml files must be loaded from the vendor host or local cache
     *
     * @throws cInvalidArgumentException
     */
    protected function checkUpdateNecessity(): void
    {
        $isUpdateNecessity = false;

        $aCheckFiles = [
            $this->vendorXmlFile,
            $this->vendorRssDeFile,
            $this->vendorRssEnFile,
            $this->timestampCacheFile,
        ];
        foreach ($aCheckFiles as $sFilename) {
            if (!cFileHandler::exists($this->cacheDirectory . $sFilename)) {
                $isUpdateNecessity = true;
                break;
            }
        }

        if (!$isUpdateNecessity) {
            $iLastUpdate = (int) cFileHandler::read($this->cacheDirectory . $this->timestampCacheFile);

            $iCheckTimestamp = $iLastUpdate + ($this->cacheDuration * 60);
            $iCurrentTime = time();

            if ($iCheckTimestamp > $iCurrentTime) {
                $isUpdateNecessity = false;
            } else {
                $isUpdateNecessity = true;
            }
        }

        $this->isUpdateNecessity = $isUpdateNecessity;
    }

    /**
     * Detects and converts the minor release of the system version
     */
    protected function detectMinorRelease(): void
    {
        $sVersion = CON_VERSION;
        $aExplode = explode('.', $sVersion);
        $minorRelease = 'con' . $aExplode[0] . $aExplode[1];
        $this->minorRelease = $minorRelease;
    }

    /**
     * Reads the xml files from vendor host or cache and checks for file manipulations
     *
     * @throws cException
     */
    protected function readVendorContent(): void
    {
        $this->xmlContent = "";

        if ($this->isUpdateNecessity) {
            $aXmlContent = $this->getVendorHostFiles();

            if (
                isset($aXmlContent[$this->vendorXmlFile])
                && isset($aXmlContent[$this->vendorRssDeFile])
                && isset($aXmlContent[$this->vendorRssEnFile])
            ) {
                $this->handleVendorUpdate($aXmlContent);
            }
        } else {
            $xmlContent = (string) cFileHandler::read($this->cacheDirectory . $this->vendorXmlFile);
            $aRSSContent[$this->vendorRssDeFile] = cFileHandler::read($this->cacheDirectory . $this->vendorRssDeFile);
            $aRSSContent[$this->vendorRssEnFile] = cFileHandler::read($this->cacheDirectory . $this->vendorRssEnFile);

            $sXMLHash = md5($xmlContent . $aRSSContent[$this->vendorRssDeFile] . $aRSSContent[$this->vendorRssEnFile]);
            $sPropertyHash = $this->getHashProperty();
            if ($sXMLHash == $sPropertyHash) {
                $this->xmlContent = $xmlContent;
                $this->rssContent = $aRSSContent[$this->rssFile];
            } else {
                $aXmlContent = $this->getVendorHostFiles();
                if (
                    isset($aXmlContent[$this->vendorXmlFile])
                    && isset($aXmlContent[$this->vendorRssDeFile])
                    && isset($aXmlContent[$this->vendorRssEnFile])
                ) {
                    $this->handleVendorUpdate($aXmlContent);
                }
            }
        }

        if ($this->xmlContent != '') {
            $xmlObj = simplexml_load_string($this->xmlContent);
            $this->xmlObj = $xmlObj instanceof SimpleXMLElement ? $xmlObj : null;
            if (!is_object($this->xmlObj)) {
                $sErrorMessage = i18n('Unable to check for new updates!')
                    . " " . i18n('Could not handle server response!');
                $this->errorOutput = $this->renderOutput($sErrorMessage);
            } else {
                $oVersion = $this->xmlObj->xpath(
                    "/fourforbusiness/contenido/releases/" . $this->minorRelease
                );
                if (!isset($oVersion[0])) {
                    $sErrorMessage = i18n('Unable to check for new updates!')
                        . " " . i18n('Could not determine vendor version!');
                    $this->errorOutput = $this->renderOutput($sErrorMessage);
                } else {
                    $this->vendorVersion = $oVersion[0];
                }
            }
        }
    }

    /**
     * Handles the update of files coming per vendor host
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    protected function handleVendorUpdate(array $aXMLContent): void
    {
        $bValidXMLFile = true;
        $bValidDeRSSFile = true;
        $bValidEnRSSFile = true;

        $sCheckXML = cString::findFirstOccurrenceCI($aXMLContent[$this->vendorXmlFile], "<fourforbusiness>");
        if (!$sCheckXML) {
            $bValidXMLFile = false;
        }

        $sCheckDeRSS = cString::findFirstOccurrenceCI($aXMLContent[$this->vendorRssDeFile], "<channel>");
        if (!$sCheckDeRSS) {
            $bValidDeRSSFile = false;
        }

        $sCheckEnRSS = cString::findFirstOccurrenceCI($aXMLContent[$this->vendorRssEnFile], "<channel>");
        if (!$sCheckEnRSS) {
            $bValidEnRSSFile = false;
        }

        // To prevent simplexml and rss reader parser errors by loading an error page from the vendor host
        // the content will be replaced with the cached file (if existing) or a string
        if (!$bValidXMLFile) {
            if (cFileHandler::exists($this->cacheDirectory . $this->vendorXmlFile)) {
                $sXMLReplace = cFileHandler::read($this->cacheDirectory . $this->vendorXmlFile);
            } else {
                $sXMLReplace = "<error>The vendor host file at " . $this->vendorHost . " is not availiable!</error>";
            }
            $aXMLContent[$this->vendorXmlFile] = $sXMLReplace;
        }

        if (!$bValidDeRSSFile) {
            if (cFileHandler::exists($this->cacheDirectory . $this->vendorRssDeFile)) {
                $sDeRSSReplace = cFileHandler::read($this->cacheDirectory . $this->vendorRssDeFile);
            } else {
                $sDeRSSReplace = "<rss></rss>";
            }
            $aXMLContent[$this->vendorRssDeFile] = $sDeRSSReplace;
        }

        if (!$bValidEnRSSFile) {
            if (cFileHandler::exists($this->cacheDirectory . $this->vendorRssEnFile)) {
                $sEnRSSReplace = cFileHandler::read($this->cacheDirectory . $this->vendorRssEnFile);
            } else {
                $sEnRSSReplace = "<rss></rss>";
            }
            $aXMLContent[$this->vendorRssEnFile] = $sEnRSSReplace;
        }

        $this->xmlContent = (string) $aXMLContent[$this->vendorXmlFile];
        $this->rssContent = $aXMLContent[$this->rssFile];
        $this->updateCacheFiles($aXMLContent);
        $this->updateHashProperty($aXMLContent);
    }

    /**
     * Connects with vendor host and gets the xml files
     *
     * @throws cException
     */
    protected function getVendorHostFiles(): array
    {
        // get update file
        $sXMLUpdate = $this->fetchUrl($this->vendorHostPath . $this->vendorXmlFile);

        // get german rss file
        $sDeRSSContent = $this->fetchUrl($this->vendorHostPath . $this->vendorRssDeFile);

        // get English rss file
        $sEnRSSContent = $this->fetchUrl($this->vendorHostPath . $this->vendorRssEnFile);

        $aXMLContent = [];
        $aXMLContent[$this->vendorXmlFile] = $sXMLUpdate;
        $aXMLContent[$this->vendorRssDeFile] = $sDeRSSContent;
        $aXMLContent[$this->vendorRssEnFile] = $sEnRSSContent;

        return $aXMLContent;
    }

    /**
     * Updates the files in cache
     *
     * @throws cInvalidArgumentException
     */
    protected function updateCacheFiles(array $aRSSContent): void
    {
        $aWriteCache = [];
        $aWriteCache[$this->vendorXmlFile] = $this->xmlContent;
        $aWriteCache[$this->vendorRssDeFile] = $aRSSContent[$this->vendorRssDeFile];
        $aWriteCache[$this->vendorRssEnFile] = $aRSSContent[$this->vendorRssEnFile];
        $aWriteCache[$this->timestampCacheFile] = time();

        if (cFileHandler::writeable($this->cacheDirectory)) {
            foreach ($aWriteCache as $sFile => $sContent) {
                $sCacheFile = $this->cacheDirectory . $sFile;
                cFileHandler::write($sCacheFile, $sContent, false);
            }
        }
    }

    /**
     * Gets the xml file hash from the property table
     *
     * @throws cDbException|cException
     */
    protected function getHashProperty(): string
    {
        return (string) $this->propertiesColl->getValue(
            $this->propConf['itemType'],
            $this->propConf['itemID'],
            $this->propConf['type'],
            $this->propConf['name']
        );
    }

    /**
     * Updates the xml file hash in the property table
     *
     * @throws cDbException|cException|cInvalidArgumentException
     */
    protected function updateHashProperty(array $aXMLContent): void
    {
        $sXML = $aXMLContent[$this->vendorXmlFile];
        $sDeRSS = $aXMLContent[$this->vendorRssDeFile];
        $sEnRSS = $aXMLContent[$this->vendorRssEnFile];

        $sPropValue = md5($sXML . $sDeRSS . $sEnRSS);
        $this->propertiesColl->setValue(
            $this->propConf['itemType'],
            $this->propConf['itemID'],
            $this->propConf['type'],
            $this->propConf['name'],
            $sPropValue
        );
    }

    /**
     * Checks the patch level of system and vendor version
     */
    protected function checkPatchLevel(): bool|int
    {
        return version_compare(CON_VERSION, $this->vendorVersion);
    }

    /**
     * Generates the download URL
     */
    protected function getDownloadURL(): string
    {
        $vendorURLVersion = str_replace('.', '_', $this->vendorVersion);

        return $this->vendorURL . '/Contenido_' . $vendorURLVersion;
    }

    /**
     * Generates the output for the backend.
     *
     * @throws cException
     */
    protected function renderOutput(string $sMessage): string
    {
        $oTpl = new cTemplate();
        $oTpl->set('s', 'UPDATE_MESSAGE', $sMessage);

        if ($this->isEnableCheck) {
            $oTpl->set('s', 'UPDATE_ACTIVATION', i18n('Disable update notification'));
            $oTpl->set('s', 'IMG_BUT_UPDATE', 'but_cancel.gif');
            $oTpl->set('s', 'LABEL_BUT_UPDATE', i18n('Disable notification'));
            $oTpl->set('s', 'URL_UPDATE', $this->session->url('main.php?frame=4&amp;area=mycontenido&amp;do=deactivate'));
        } else {
            $oTpl->set('s', 'UPDATE_ACTIVATION', i18n('Enable update notification (recommended)'));
            $oTpl->set('s', 'IMG_BUT_UPDATE', 'but_ok.gif');
            $oTpl->set('s', 'LABEL_BUT_UPDATE', i18n('Enable notification'));
            $oTpl->set('s', 'URL_UPDATE', $this->session->url('main.php?frame=4&amp;area=mycontenido&amp;do=activate'));
        }

        if ($this->isEnableCheckRss) {
            $oTpl->set('s', 'RSS_ACTIVATION', i18n('Disable RSS notification'));
            $oTpl->set('s', 'IMG_BUT_RSS', 'but_cancel.gif');
            $oTpl->set('s', 'LABEL_BUT_RSS', i18n('Disable notification'));
            $oTpl->set('s', 'URL_RSS', $this->session->url('main.php?frame=4&amp;area=mycontenido&amp;do=deactivate_rss'));

            $this->renderRss($oTpl);
        } else {
            $oTpl->set('s', 'RSS_ACTIVATION', i18n('Enable RSS notification (recommended)'));
            $oTpl->set('s', 'IMG_BUT_RSS', 'but_ok.gif');
            $oTpl->set('s', 'LABEL_BUT_RSS', i18n('Enable notification'));
            $oTpl->set('s', 'URL_RSS', $this->session->url('main.php?frame=4&amp;area=mycontenido&amp;do=activate_rss'));
            $oTpl->set('s', 'NEWS_NOCONTENT', i18n('RSS notification is disabled'));
            $oTpl->set('s', 'DISPLAY_DISABLED', 'block');
        }

        return $oTpl->fetch('templates/standard/' . $this->cfg['templates']['welcome_update']);
    }

    /**
     * Generates the output for the rss information.
     *
     * @throws cException
     */
    protected function renderRss(cTemplate $oTpl): void
    {
        if ($this->rssContent != '<rss></rss>') {
            $doc = new cXmlReader();
            $doc->load($this->cacheDirectory . $this->rssFile);

            $maxFeedItems = 3;

            for ($iCnt = 0; $iCnt < $maxFeedItems; $iCnt++) {
                $title = $doc->getXpathValue('*/channel/item/title', $iCnt);
                $link = $doc->getXpathValue('*/channel/item/link', $iCnt);
                $description = $doc->getXpathValue('*/channel/item/description', $iCnt);
                $date = $doc->getXpathValue('*/channel/item/pubDate', $iCnt);

                $title = cString::convertEncoding($title);
                $sText = cString::convertEncoding($description);

                if (cString::getStringLength($sText) > 150) {
                    $sText = cString::trimAfterWord($sText, 150) . '...';
                }

                $date = date(getEffectiveSetting('dateformat', 'full', 'Y-m-d H:i:s'), strtotime($date));

                // highlight newest rss news
                $oTpl->set('d', 'NEWS_NEWEST_CSS', $iCnt == 0 ? 'newest_news' : '');
                $oTpl->set('d', 'NEWS_DATE', $date);
                $oTpl->set('d', 'NEWS_TITLE', $title);
                $oTpl->set('d', 'NEWS_TEXT', $sText);
                $oTpl->set('d', 'NEWS_URL', $link);
                $oTpl->set('d', 'LABEL_MORE', i18n('read more'));
                $oTpl->next();
            }

            if ($iCnt == 0) {
                $oTpl->set('s', 'NEWS_NOCONTENT', i18n("No RSS content available"));
                $oTpl->set('s', 'DISPLAY_DISABLED', 'block');
            } else {
                $oTpl->set('s', 'NEWS_NOCONTENT', '')
;                $oTpl->set('s', 'DISPLAY_DISABLED', 'none');
            }
        } elseif ($this->hasNoWritePermissions) {
            $oTpl->set('s', 'NEWS_NOCONTENT', i18n('Your webserver does not have write permissions for the directory /contenido/data/cache/!'));
        } else {
            $oTpl->set('s', 'NEWS_NOCONTENT', i18n("No RSS content available"));
        }
    }

    /**
     * fetches given url for vendor files
     *
     * @throws cException
     * @todo add a retry counter and a deathpoint with warning in errorlog
     */
    private function fetchUrl(string $url): bool|string
    {
        if (!$this->isVendorHostReachable) {
            return false;
        }

        $handler = cHttpRequest::getHttpRequest($this->vendorHost . '/' . $url);
        $output = $handler->getRequest();

        if (!$output) {
            $sErrorMessage = i18n('Unable to check for new updates!') . " " . i18n('Connection to contenido.org failed!');
            $this->errorOutput = $this->renderOutput($sErrorMessage);
            $this->isVendorHostReachable = false;
            return false;
        }

        return ($output != '') ? $output : false;
    }

    /**
     * Displays the rendered output
     *
     * @throws cException
     */
    public function displayOutput(): string
    {
        if (!$this->isEnableView) {
            $sOutput = "";
        } elseif ($this->hasNoWritePermissions) {
            $sMessage = i18n('Your webserver does not have write permissions for the directory /contenido/data/cache/!');
            $sOutput = $this->renderOutput($sMessage);
        } elseif (!$this->isEnableCheck) {
            $sMessage = i18n('Update notification is disabled! For actual update information, please activate.');
            $sOutput = $this->renderOutput($sMessage);
        } elseif ($this->errorOutput != '') {
            $sOutput = $this->errorOutput;
        } elseif ($this->vendorVersion == '') {
            $sMessage = i18n('You have an unknown or unsupported version of CONTENIDO!');
            $sOutput = $this->renderOutput($sMessage);
        } elseif ($this->vendorVersion == "deprecated") {
            $sMessage = sprintf(
                i18n("Your version of CONTENIDO is deprecated and not longer supported for any updates. Please update to a higher version! <br /> <a href='%s' class='blue' target='_blank'>Download now!</a>"),
                'https://www.contenido.org'
            );
            $sOutput = $this->renderOutput($sMessage);
        } elseif ($this->checkPatchLevel() === -1) {
            $sVendorDownloadURL = $this->getDownloadURL();
            $sMessage = sprintf(
                i18n("A new version of CONTENIDO is available! <br /> <a href='%s' class='blue' target='_blank'>Download %s now!</a>"),
                $sVendorDownloadURL,
                $this->vendorVersion
            );
            $sOutput = $this->renderOutput($sMessage);
        } elseif ($this->checkPatchLevel() === 1) {
            $sMessage = sprintf(
                i18n('It seems to be that your version string was manipulated. CONTENIDO %s does not exist!'),
                CON_VERSION
            );
            $sOutput = $this->renderOutput($sMessage);
        } else {
            $sMessage = i18n('Your version of CONTENIDO is up to date!');
            $sOutput = $this->renderOutput($sMessage);
        }

        return $sOutput;
    }
}
