<?php

/**
 * @package    Plugin
 * @subpackage Linkchecker
 * @author     Frederic Schneider
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class cLinkcheckerTester
 */
class cLinkcheckerTester
{
    /**
     * Checks all links without front_content.php
     *
     * @throws cDbException
     */
    public static function checkLinks(): array
    {
        global $aErrors;
        global $aSearchIDInfosArt, $aSearchIDInfosCat, $aSearchIDInfosCatArt, $aSearchIDInfosNonID;

        $auth = cRegistry::getAuth();
        $db = cRegistry::getDb();
        $lang = cRegistry::getLanguageId();

        if (!is_array($aErrors)) {
            $aErrors = [];
        }

        // Checks idarts
        if (count($aSearchIDInfosArt) > 0) {
            self::checkArticles($aSearchIDInfosArt, $aErrors, $db);
        }

        // Checks idcats
        if (count($aSearchIDInfosCat) > 0) {
            self::checkCategories($aSearchIDInfosCat, $aErrors, $db, $lang);
        }

        // Checks idcatarts
        if (count($aSearchIDInfosCatArt) > 0) {
            self::checkCategoryArticles($aSearchIDInfosCatArt, $aErrors, $db);
        }

        // Checks other links (e.g. http, www, dfbs)
        if (count($aSearchIDInfosNonID) != 0) {
            self::checkOtherLinks(
                $aSearchIDInfosNonID,
                $aErrors,
                $db,
                $auth,
                cSecurity::toBoolean(cRegistry::getAppVar('pluginLinkcheckerIsCronjob'))
            );
        }

        return $aErrors;
    }

    /**
     * Searches front_content.php-links
     */
    public static function searchFrontContentLinks(
        string $value,
        int $articleId,
        string $articleTitle,
        int $categoryId,
        string $categoryName
    ): void {
        global $aSearchIDInfosArt, $aSearchIDInfosCat, $aSearchIDInfosCatArt;

        $whitelist = cRegistry::getAppVar('pluginLinkcheckerWhitelist', []);

        // detect urls with parameter idart
        $matches = [];
        if (preg_match_all('/(?!file|ftp|http|ww)front_content.php\?idart=([0-9]*)/i', $value, $matches)) {
            for ($i = 0; $i < count($matches[0]); $i++) {
                if (!in_array($matches[0][$i], $whitelist)) {
                    $aSearchIDInfosArt[] = [
                        'id' => $matches[1][$i],
                        'url' => $matches[0][$i],
                        'idart' => $articleId,
                        'nameart' => $articleTitle,
                        'idcat' => $categoryId,
                        'namecat' => $categoryName,
                        'urltype' => 'intern',
                    ];
                }
            }
        }

        // detect urls with parameter idcat
        $matches = [];
        if (preg_match_all('/(?!file|ftp|http|ww)front_content.php\?idcat=([0-9]*)/i', $value, $matches)) {
            for ($i = 0; $i < count($matches[0]); $i++) {
                if (!in_array($matches[0][$i], $whitelist)) {
                    $aSearchIDInfosCat[] = [
                        'id' => $matches[1][$i],
                        'url' => $matches[0][$i],
                        'idart' => $articleId,
                        'nameart' => $articleTitle,
                        'idcat' => $categoryId,
                        'namecat' => $categoryName,
                        'urltype' => 'intern',
                    ];
                }
            }
        }

        // detect urls with parameter idcatart
        $matches = [];
        if (preg_match_all(
            '/(?!file|ftp|http|ww)front_content.php\?idcatart=([0-9]*)/i',
            $value,
            $matches
        )
        ) { // idcatart
            for ($i = 0; $i < count($matches[0]); $i++) {
                if (!in_array($matches[0][$i], $whitelist)) {
                    $aSearchIDInfosCatArt[] = [
                        'id' => $matches[1][$i],
                        'url' => $matches[0][$i],
                        'idart' => $articleId,
                        'nameart' => $articleTitle,
                        'idcat' => $categoryId,
                        'namecat' => $categoryName,
                        'urltype' => 'intern',
                    ];
                }
            }
        }
    }


    /**
     * Checks for articles found in links.
     *
     * @throws cDbException
     */
    private static function checkArticles(array &$aSearchIDInfosArt, array &$aErrors, cDb $db): void
    {
        $aIds = [];
        foreach ($aSearchIDInfosArt as $entry) {
            $aIds[] = cSecurity::toInteger($entry['id']);
        }
        $idArts = implode(', ', $aIds);

        // SQL query, please note: integer cast some lines before!
        $sql = "SELECT `idart`, `online` FROM `%s` WHERE `idart` IN (" . $idArts . ")";
        $db->query($sql, cDb::getTableName('art_lang'));

        // Check articles
        $aFind = [];
        while ($db->nextRecord()) {
            $aFind[$db->f('idart')] = [
                'online' => $db->f('online'),
            ];
        }

        for ($i = 0; $i < count($aSearchIDInfosArt); $i++) {
            if (
                isset($aFind[$aSearchIDInfosArt[$i]['id']])
                && $aFind[$aSearchIDInfosArt[$i]['id']]['online'] == 0
            ) {
                $aErrors['art'][] = array_merge($aSearchIDInfosArt[$i], [
                    'error_type' => 'offline',
                ]);
            } elseif (!isset($aFind[$aSearchIDInfosArt[$i]['id']])) {
                $aErrors['art'][] = array_merge($aSearchIDInfosArt[$i], [
                    'error_type' => 'unknown',
                ]);
            }
        }
    }

    /**
     * Checks for categories found in links.
     *
     * @throws cDbException
     */
    private static function checkCategories(array &$aSearchIDInfosCat, array &$aErrors, cDb $db, int $lang): void
    {
        $aIds = [];
        foreach ($aSearchIDInfosCat as $entry) {
            $aIds[] = cSecurity::toInteger($entry['id']);
        }
        $sSearch = implode(', ', $aIds);

        // SQL query, please note: integer cast some lines before!
        $sql = "SELECT `idcat`, `startidartlang`, `visible` FROM `%s` WHERE `idcat` IN (" . $sSearch . ") AND `idlang` = %d";
        $db->query($sql, cDb::getTableName('cat_lang'), $lang);

        // Check categories
        $aFind = [];
        while ($db->nextRecord()) {
            $aFind[$db->f('idcat')] = [
                'online' => $db->f('visible'),
                'startidart' => $db->f('startidartlang'),
            ];
        }

        for ($i = 0; $i < count($aSearchIDInfosCat); $i++) {
            $curFindEntry = $aFind[$aSearchIDInfosCat[$i]['id']] ?? null;

            if (is_array($curFindEntry) && $curFindEntry['startidart'] == 0) {
                $aErrors['cat'][] = array_merge($aSearchIDInfosCat[$i], [
                    'error_type' => 'startart',
                ]);
            } elseif (is_array($curFindEntry) && $curFindEntry['online'] == 0) {
                $aErrors['cat'][] = array_merge($aSearchIDInfosCat[$i], [
                    'error_type' => 'offline',
                ]);
            } elseif (!is_array($curFindEntry)) {
                $aErrors['cat'][] = array_merge($aSearchIDInfosCat[$i], [
                    'error_type' => 'unknown',
                ]);
            }

            if (is_array($curFindEntry) && $curFindEntry['startidart'] != 0) {
                $sql = "SELECT `idart` FROM `%s` WHERE `idartlang` = %d AND online = 1";
                $db->query($sql, cDb::getTableName('art_lang'), $curFindEntry['startidart']);

                if ($db->numRows() == 0) {
                    $aErrors['cat'][] = array_merge($aSearchIDInfosCat[$i], [
                        'error_type' => 'startart',
                    ]);
                }
            }
        }
    }

    /**
     * Checks for category-articles found in links.
     *
     * @throws cDbException
     */
    private static function checkCategoryArticles(array &$aSearchIDInfosCatArt, array &$aErrors, cDb $db): void
    {
        $aIds = [];
        foreach ($aSearchIDInfosCatArt as $entry) {
            $aIds[] = cSecurity::toInteger($entry['id']);
        }
        $sSearch = implode(', ', $aIds);

        // SQL query, please note: integer cast some lines before!
        $sql = "SELECT `idcatart` FROM `%s` WHERE `idcatart` IN (" . $sSearch . ")";
        $db->query($sql, cDb::getTableName('cat_art'));

        // Check articles
        $aFind = [];
        while ($db->nextRecord()) {
            $aFind[] = $db->f('idcatart');
        }

        for ($i = 0; $i < count($aSearchIDInfosCatArt); $i++) {
            if (!in_array($aSearchIDInfosCatArt[$i]['id'], $aFind)) {
                $aErrors['art'][] = array_merge($aSearchIDInfosCatArt[$i], [
                    'error_type' => 'unknown',
                ]);
            }
        }
    }

    /**
     * Checks for other links (e.g. http, https, www, dfbs) found in articles.
     *
     * @throws cDbException
     */
    private static function checkOtherLinks(
        array &$aSearchIDInfosNonID,
        array &$aErrors,
        cDb $db,
        cAuth $auth,
        bool $isCronjob
    ): void {
        // Select user-rights (is the user admin or sysadmin?)
        $sql = "SELECT `username` FROM `:tab_user` WHERE `user_id` = ':user_id' AND `perms` LIKE '%admin%'";
        $db->query($sql, [
            'tab_user' => cDb::getTableName('user'),
            'user_id' => $auth->getUserId(),
        ]);

        // User is admin when he is or when he runs the cronjob
        if ($db->numRows() > 0 || $isCronjob) {
            // TODO Variable $iAdmin is unused
            $iAdmin = true;
        }

        $frontendPath = cRegistry::getFrontendPath();
        $frontendURL = cRegistry::getFrontendUrl();

        for ($i = 0; $i < count($aSearchIDInfosNonID); $i++) {
            $url = $aSearchIDInfosNonID[$i]['url'];
            $urlLength = cString::getStringLength($url);
            if (!filter_var($url, FILTER_VALIDATE_URL) && !cLinkcheckerHelper::urlIsImage($url)) {
                $aErrors['others'][] = array_merge($aSearchIDInfosNonID[$i], [
                    'error_type' => 'invalidurl',
                ]);
            } elseif (cLinkcheckerHelper::urlIsUri($url)) {
                if (cString::getPartOfString($url, 0, $urlLength) == $frontendURL) {
                    $iPing = @cFileHandler::exists(str_replace($frontendURL, $frontendPath, $url));
                } else {
                    $iPing = @fopen($url, 'r');
                }

                if (!$iPing) {
                    if (cLinkcheckerHelper::urlIsImage($url)) {
                        $aErrors['docimages'][] = array_merge($aSearchIDInfosNonID[$i], [
                            'error_type' => 'unknown',
                        ]);
                    } else {
                        $aErrors['others'][] = array_merge($aSearchIDInfosNonID[$i], [
                            'error_type' => 'unknown',
                        ]);
                    }
                }
            } elseif (cString::getPartOfString($url, $urlLength - 5, 5) == '.html') {
                $iPing = @cFileHandler::exists($frontendURL . $url);

                if (!$iPing) {
                    $aErrors['art'][] = array_merge($aSearchIDInfosNonID[$i], [
                        'error_type' => 'unknown',
                    ]);
                }
            } elseif (cString::getPartOfString($url, 0, 20) == 'dbfs.php?file=' . cApiDbfs::PROTOCOL_DBFS . '/') {
                $sDBurl = cString::getPartOfString($url, 20, $urlLength);
                $iPos = cString::findLastPos($sDBurl, '/');
                $sDirname = cString::getPartOfString($sDBurl, 0, $iPos);
                $sFilename = cString::getPartOfString($sDBurl, $iPos + 1);

                // Check dbfs, use plain directory name and its decoded variant
                $sql = "SELECT `iddbfs` FROM `:tab_dbfs`"
                    . " WHERE `dirname` IN (':dirname', '" . conHtmlEntityDecode($sDirname) . "')"
                    . " AND `filename` = ':filename'";
                $db->query($sql, [
                    'tab_dbfs' => cDb::getTableName('dbfs'),
                    'dirname' => $sDirname,
                    'filename' => $sFilename
                ]);

                if ($db->numRows() == 0) {
                    $aErrors['docimages'][] = array_merge($aSearchIDInfosNonID[$i], [
                        'error_type' => 'dbfs',
                    ]);
                }
            } else {
                if (!cFileHandler::exists($frontendPath . $url)) {
                    if (cLinkcheckerHelper::urlIsImage($url)) {
                        $aErrors['docimages'][] = array_merge($aSearchIDInfosNonID[$i], [
                            'error_type' => 'unknown',
                        ]);
                    } else {
                        $aErrors['others'][] = array_merge($aSearchIDInfosNonID[$i], [
                            'error_type' => 'unknown',
                        ]);
                    }
                }
            }
        }
    }
}
