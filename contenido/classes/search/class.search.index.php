<?php

/**
 * This file contains the base class for building search indices.
 *
 * @package    Core
 * @subpackage Frontend_Search
 * @author     Willi Man
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

cInclude('includes', 'functions.encoding.php');

/**
 * CONTENIDO API - Search Index Object.
 *
 * This object creates an index of an article.
 *
 * Create object where $db is the global CONTENIDO database object.
 *
 * <pre>
 * $oIndex = new SearchIndex($db);
 * </pre>
 *
 * Start indexing where $aContent is the complete content of an article
 * specified by its content types. See {@link SearchIndex::$_keycode} for
 * an example.
 *
 * <pre>
 * $oIndex->start($idart, $aContent);
 * </pre>
 *
 *
 * The index for keyword 'willkommen' would look like
 * '&12=1(CMS_HTMLHEAD-1)' which means the keyword 'willkommen' occurs
 * 1 times in article with articleId 12 and content type CMS_HTMLHEAD[1].
 *
 * TODO: The basic idea of the indexing process is to take the complete
 * content of an article and to generate normalized index terms from the
 * content and to store a specific index structure in the relation
 * 'con_keywords'.
 *
 * To take the complete content is not very flexible. It would be better
 * to differentiate by specific content types or by any content.
 *
 * The &, =, () and - separated string is not easy to parse to compute
 * the search result set.
 *
 * It would be a better idea (and a lot of work) to extend the relation
 * 'con_keywords' to store keywords by articleId (or content source
 * identifier) and content type.
 *
 * The functions removeSpecialChars, setStopwords, setContentTypes and
 * setCmsOptions should be sourced out into a new helper-class.
 *
 * Keep in mind that class Search and SearchResult uses an instance of
 * object Index.
 *
 * @package    Core
 * @subpackage Frontend_Search
 */
class cSearchIndex extends cSearchBaseAbstract
{
    /**
     * Article content grouped by CMS content type, then by content-element ID.
     *
     * Example:
     * <pre>
     * [
     *     'CMS_HTMLHEAD' => [
     *         1 => 'Herzlich Willkommen...',
     *         2 => '...auf Ihrer Website!',
     *     ],
     *     'CMS_HTML' => [
     *         1 => 'Die Inhalte auf dieser Website ...',
     *     ],
     * ]
     * </pre>
     *
     * @var array<string, array<int, string>>
     */
    protected array $_keycode = [];

    /**
     * Maps each normalized keyword to a space-separated list of content-element references
     * where it occurs, such as `CMS_HTML-1 CMS_HTMLHEAD-2` (content type plus type id).
     * Repeated references are retained here to track occurrence counts and are
     * deduplicated when the index data is saved.
     *
     * Example:
     * <pre>
     * [
     *     'inhalte' => 'CMS_HTML-1',
     *     'auf' => 'CMS_HTML-1 CMS_HTMLHEAD-2',
     *     'website' => 'CMS_HTML-1 CMS_HTML-1 CMS_HTMLHEAD-2',
     * ]
     * </pre>
     *
     * @var array<string, string>
     */
    protected array $_keywords = [];

    /** Words, which should not be indexed */
    protected array $_stopwords = [];

    /** Keywords of an article stored in the DB */
    protected array $_keywordsOld = [];

    /** Keywords to be deleted */
    protected array $_keywordsDel = [];

    /**
     * Field 'auto' or 'self' in table `con_keywords`.
     *
     * - 'auto' is used for automatic indexing. The value is a string
     *   like "&12=2(CMS_HTMLHEAD-1,CMS_HTML-1)", see also {@link _keywords},
     *   which means a keyword occurs 2 times in article with $idart 12
     *   and can be found in CMS_HTMLHEAD[1] and CMS_HTML[1].
     * - 'self' can be used in the article properties to index the article manually.
     */
    protected string $_place = 'auto';

    /** Array of cms types */
    protected array $_cmsOptions = [];

    /**
     * Array of all available cms types
     *
     * @see cApiArticleLanguage::getContent()
     */
    protected array $_cmsType = [];

    /**
     * Suffix of all available cms types
     */
    protected array $_cmsTypeSuffix = [];

    protected int $idart = 0;

    /**
     * Constructor to create an instance of this class.
     *
     * Set object properties.
     *
     * @param ?cDb $db [optional] CONTENIDO database object
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function __construct(?cDb $db = null)
    {
        parent::__construct($db);

        $this->setContentTypes();
    }

    /**
     * Start indexing the article.
     *
     * @param int $idart Article Id
     * @param array $keycodes The complete content of an article specified by its content types.
     *      See {@link _keycode} for an example.
     * @param string $place [optional] The field where to store the index information in db.
     * @param string[] $cmsOptions [optional] One can specify explicitly cms types which should not be indexed.
     *      See also `$cfg['search_index']['excluded_content_types']`.
     * @param string[] $stopwords [optional] Array with words which should not be indexed.
     * @throws cInvalidArgumentException|cDbException
     */
    public function start(
        int $idart,
        array $keycodes,
        string $place = 'auto',
        array $cmsOptions = [],
        array $stopwords = []
    ): void {
        if ($idart < 0) {
            return;
        } else {
            $this->idart = $idart;
        }

        $this->_place = in_array($place, ['auto', 'self']) ? $place : 'auto';
        $this->_keycode = $keycodes;
        $this->addTitle();
        $this->setStopwords($stopwords);
        $this->setCmsOptions($cmsOptions);

        $this->createKeywords();

        $this->getKeywords();

        $this->saveKeywords();

        $newKeys = array_keys($this->_keywords);
        $oldKeys = array_keys($this->_keywordsOld);

        $this->_keywordsDel = array_diff($oldKeys, $newKeys);

        if (count($this->_keywordsDel) > 0) {
            $this->deleteKeywords();
        }
    }

    /**
     * Adds the title and pagetitle of the article to the index.
     *
     * @throws cDbException
     */
    public function addTitle(): void
    {
        $sql = "SELECT `title`, `pagetitle` FROM `%s` WHERE `idart` = %d AND `idlang` = %d";
        $this->db->query($sql, cDb::getTableName('art_lang'), $this->idart, $this->lang);
        if ($this->db->nextRecord()) {
            $title = $this->db->f('title') . ' ' . $this->db->f('pagetitle');
            $firstItemKey = cArray::getFirstKey($this->_keycode['CMS_HTML'] ?? []);
            if ($firstItemKey) {
                $this->_keycode['CMS_HTML'][$firstItemKey] .= ' ' . $title;
            }
        }
    }

    /**
     * Creates the index structure for each cms-type.
     * See also {@link _keywords}.
     *
     * @throws cInvalidArgumentException
     */
    public function createKeywords(): void
    {
        // Create only keycodes, if some are available
        foreach ($this->_keycode as $idType => $data) {
            if (!$this->checkCmsType($idType)) {
                continue;
            }
            foreach ($data as $typeId => $code) {
                $keywords = $this->_splitCodeToKeywords($code);
                foreach ($keywords as $value) {
                    // index terms are stored with lower case
                    $value = conHtmlentities($value);
                    $value = trim(cString::toLowerCase($value));
                    $value = conHtmlEntityDecode($value);

                    if (!in_array($value, $this->_stopwords)) {
                        // Add original value to keywords list
                        if (cString::getStringLength($value) > 1) {
                            // do not index single characters
                            $this->_keywords[$value] = ($this->_keywords[$value] ?? '') . $idType . '-' . $typeId . ' ';
                        }

                        // Add cleaned version of value to keywords list
                        $value = $this->removeSpecialChars($value);
                        if (cString::getStringLength($value) > 1) {
                            // do not index single characters
                            $this->_keywords[$value] = ($this->_keywords[$value] ?? '') . $idType . '-' . $typeId . ' ';
                        }
                    }
                }
            }
        }

        $this->_debug('createKeywords() keywords', $this->_keywords);
    }

    /**
     * Generates index string (db `con_keywords.auto` or `con_keywords.self`) from index structure and save keywords.
     * See also {@link _keywords}.
     *
     * @throws cInvalidArgumentException|cDbException
     */
    public function saveKeywords(): void
    {
        $tabKeywords = cDb::getTableName('keywords');

        foreach ($this->_keywords as $keyword => $count) {
            $tmpCount = preg_split('/\s/', trim($count));
            $this->_debug('$tmpCount', $tmpCount);

            $occurrence = count($tmpCount);
            $tmpCount = array_unique($tmpCount);
            $cmsTypes = implode(',', $tmpCount);
            $index_string = sprintf('&%d=%d(%s)', $this->idart, $occurrence, $cmsTypes);

            if (!array_key_exists($keyword, $this->_keywordsOld)) {
                // if keyword is new, save index information
                $sql = "INSERT INTO `%s` (`keyword`, `%s`, `idlang`) VALUES ('%s', '%s', %d)";
                $sql = $this->db->prepare($sql, $tabKeywords, $this->_place, $keyword, $index_string, $this->lang);
            } else {
                // if keyword already exists, create new index_string
                if (preg_match("/&$this->idart=/", $this->_keywordsOld[$keyword])) {
                    $index_string = preg_replace("/&$this->idart=[0-9]+\([\w\-,]+\)/", $index_string, $this->_keywordsOld[$keyword]);
                } else {
                    $index_string = $this->_keywordsOld[$keyword] . $index_string;
                }

                $sql = "UPDATE `%s` SET `%s` = '%s' WHERE `idlang` = %d AND `keyword` = '%s'";
                $sql = $this->db->prepare($sql, $tabKeywords, $this->_place, $index_string, $this->lang, $keyword);
            }
            $this->_debug('sql', $sql);
            $this->db->query($sql);
        }
    }

    /**
     * If keywords don't occur in the article anymore,
     * update index_string and delete keyword if necessary.
     *
     * @throws cInvalidArgumentException|cDbException
     */
    public function deleteKeywords(): void
    {
        $tabKeywords = cDb::getTableName('keywords');
        foreach ($this->_keywordsDel as $key_del) {
            $index_string = preg_replace("/&$this->idart=[0-9]+\([\w\-,]+\)/", "", $this->_keywordsOld[$key_del]);

            if (cString::getStringLength($index_string) == 0) {
                // Keyword is not referenced by any article
                $sql = "DELETE FROM `%s` WHERE `idlang` = %d AND `keyword` = '%s'";
                $sql = $this->db->prepare($sql, $tabKeywords, $this->lang, $key_del);
            } else {
                $sql = "UPDATE `%s` SET `%s` = '%s' WHERE `idlang` = %d AND `keyword` = '%s'";
                $sql = $this->db->prepare($sql, $tabKeywords, $this->_place, $index_string, $this->lang, $key_del);
            }
            $this->_debug('sql', $sql);
            $this->db->query($sql);
        }
    }

    /**
     * Loads the keywords of an article.
     *
     * @throws cInvalidArgumentException|cDbException
     */
    public function getKeywords(): void
    {
        $keywords = array_map([
            $this->db, 'escape'
        ], array_keys($this->_keywords));
        $keywords = implode("','", $keywords);

        $sql = "-- cSearchIndex->getKeywords()
                SELECT
                    `keyword`, `auto`, `self`
                FROM
                    `%s`
                WHERE
                    `idlang` = %d AND
                    (`keyword` IN ('{KEYWORDS}') OR `%s` REGEXP '&%d=')";

        // Prepare sql without keywords, we don't want any strings in keywords
        // being interpreted as specifiers
        $sql = $this->db->prepare(
            $sql, cDb::getTableName('keywords'), $this->lang, $this->_place, $this->idart
        );
        $sql = str_replace('{KEYWORDS}', $keywords, $sql);
        $this->_debug('sql', $sql);

        $this->db->query($sql);

        $place = $this->_place;

        while ($this->db->nextRecord()) {
            $this->_keywordsOld[$this->db->f('keyword')] = $this->db->f($place);
        }
    }

    /**
     * Remove special characters from index term.
     */
    public function removeSpecialChars(string $word): string
    {
        $specialChars = [
            /*"-",*/
            "_",
            "'",
            ".",
            "!",
            "\"",
            "#",
            "$",
            "%",
            "&",
            "(",
            ")",
            "*",
            "+",
            ",",
            "/",
            ":",
            ";",
            "<",
            "=",
            ">",
            "?",
            "@",
            "[",
            "\\",
            "]",
            "^",
            "`",
            "{",
            "|",
            "}",
            "~",
            "„"
        ];

        // TODO: The transformation of accented characters must depend
        // on the selected encoding of the language of a client and
        // should not be treated in this method.
        // modified 2007-10-01, H. Librenz - added as hotfix for encoding
        // problems (doesn't find any words with umlaut vowels in it
        // since you turn on UTF-8 as language encoding)
        $encoding = cRegistry::getEncoding();

        if (cString::toLowerCase($encoding) !== 'iso-8859-2') {
            $word = conHtmlentities($word, null, $encoding);
        } else {
            $word = htmlentities_iso88592($word);
        }

        $word = conHtmlEntityDecode($word);

        return (string) str_replace($specialChars, '', $word);
    }

    /**
     * Replaces umlauts to their HTML entities.
     */
    public function addSpecialUmlauts($word): string
    {
        $word = conHtmlentities($word, null, cRegistry::getEncoding());
        $umlautEntityMap = [
            'Ue' => '&Uuml;',
            'ue' => '&uuml;',
            'Ae' => '&Auml;',
            'ae' => '&auml;',
            'Oe' => '&Ouml;',
            'oe' => '&ouml;',
            'ss' => '&szlig;'
        ];

        foreach ($umlautEntityMap as $sUmlaut => $sMapped) {
            $word = str_replace($sUmlaut, $sMapped, $word);
        }

        return conHtmlEntityDecode($word);
    }

    /**
     * Set the array of stopwords which should not be indexed.
     */
    public function setStopwords(array $stopwords): void
    {
        $this->_stopwords = $stopwords;
    }

    /**
     * Set the cms types.
     *
     * @throws cInvalidArgumentException|cDbException|cException
     */
    public function setContentTypes(): void
    {
        $typeColl = new cApiTypeCollection();
        $typeColl->addResultField('type');
        $typeColl->query();
        foreach ($typeColl->fetchTable(['idtype' => 'idtype', 'type' => 'type']) as $entry) {
            $idType = cSecurity::toInteger($entry['idtype']);
            $this->_cmsType[$idType] = $entry['idtype'];
            $this->_cmsTypeSuffix[$idType] = cString::getPartOfString(
                $entry['type'], 4, cString::getStringLength($entry['type'])
            );
        }
    }

    /**
     * Set the cms_options array of cms types which should be treated special.
     * The cms-types (htmlhead, html, ...) which should explicitly be searched.
     *
     * @param string[] $cmsOptions
     */
    public function setCmsOptions(array $cmsOptions): void
    {
        if (count($cmsOptions) > 0) {
            foreach ($cmsOptions as $opt) {
                $opt = cString::toUpperCase($opt);

                if (cString::getStringLength($opt) > 0) {
                    if (!cString::findFirstOccurrenceCI($opt, 'cms_')) {
                        if (in_array($opt, $this->_cmsTypeSuffix)) {
                            $this->_cmsOptions[$opt] = 'CMS_' . $opt;
                        }
                    } else {
                        if (array_key_exists($opt, $this->_cmsType)) {
                            $this->_cmsOptions[$opt] = $opt;
                        }
                    }
                }
            }
        } else {
            $this->_cmsOptions = [];
        }
    }

    /**
     * Check if the requested content type should be indexed (false) or not (true).
     *
     * @param string $idType A content type without the prefix 'CMS_'.
     */
    public function checkCmsType(string $idType): bool
    {
        $idType = cString::toUpperCase($idType);

        // Do not index CMS_RAW
        if ($idType === 'CMS_RAW') {
            return true;
        }

        return !in_array($idType, $this->_cmsOptions);
    }

    /**
     * Returns the property _cmsType.
     */
    public function getCmsType(): array
    {
        return $this->_cmsType;
    }

    /**
     * Returns the property _cmsTypeSuffix.
     */
    public function getCmsTypeSuffix(): array
    {
        return $this->_cmsTypeSuffix;
    }

    /**
     * Cleans the code from HTML markup and creates a list of
     * keywords that can be indexed.
     *
     * @return string[] List of keyword to index
     * @throws cInvalidArgumentException
     */
    protected function _splitCodeToKeywords(string $code): array
    {
        $this->_debug('code', $code);

        // Remove backslash
        $code = stripslashes($code);

        // Replace HTML line breaks (<br>, <br/>, <br />, etc.) with newlines
        $code = preg_replace('/<br(\s*)?\/?>/i', "\n", $code);

        // Remove HTML tags
        $code = strip_tags($code);
        $code = conHtmlEntityDecode($code);
        $this->_debug('code', $code);

        // Split content by any number of commas, space characters
        $keywords = preg_split('/[\s,\p{Z}]+/u', trim($code));
        if ($keywords === false) {
            return [];
        }

        // Split the keys also by hyphens, we want to index words with and without hypens
        $keywords2 = [];
        foreach ($keywords as $keyword) {
            $parts = preg_split('/-+/', $keyword);
            if ($parts === false) {
                return [];
            }
            if (count($parts) > 1) {
                $keywords2[] = $parts;
            }
        }

        // Merge both key lists and make the result unique
        foreach ($keywords2 as $entries) {
            $keywords = array_merge($keywords, $entries);
        }
        $keywords = array_unique($keywords);

        $this->_debug('_splitCodeToKeywords() keywords', $keywords);

        return $keywords;
    }
}
