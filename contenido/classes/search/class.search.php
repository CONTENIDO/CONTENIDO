<?php

/**
 * This file contains the class for content search.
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
 * CONTENIDO API - Search Object
 *
 * This object starts a indexed fulltext search.
 *
 * TODO:
 * - The way to set the search options could be done much more better!
 * - The computation of the set of searchable articles should not be
 * treated in this class.
 * - It is better to compute the array of searchable articles from the
 * outside and to pass the array of searchable articles as parameter.
 * - Avoid foreach loops.
 *
 * Use object with
 *
 * <pre>
 * $options = [
 *      // use db function regexp
 *      'db' => 'regexp',
 *      // combine search-words with or
 *      'combine' => 'or'
 * ];
 * </pre>
 *
 * The range of searchable articles is by default the complete content
 * which is online and not protected.
 *
 * With option 'searchable_articles' you can define your own set of
 * searchable articles.
 *
 * If parameter 'searchable_articles' is set, the options 'cat_tree',
 * 'categories', 'articles', 'exclude', 'artspecs', 'protected' and
 * 'dontshowofflinearticles' won't have any effect.
 *
 * <pre>
 * $options = [
 *      // use db function regexp
 *      'db' => 'regexp',
 *      // combine search-words with or
 *      'combine' => 'or',
 *      'searchable_articles' => array(5, 6, 9, 13)
 * ];
 * </pre>
 *
 * One can define the range of searchable articles by setting the
 * parameter 'exclude' to false which means the range of categories
 * defined by parameter 'cat_tree' or 'categories' and the range of
 * articles defined by parameter 'articles' is included.
 *
 * <pre>
 * $options = [
 *      // use db function regexp
 *      'db' => 'regexp',
 *      // combine search-words with or
 *      'combine' => 'or',
 *      // search-range specified in 'cat_tree', 'categories' and
 *      // 'articles' is included
 *      'exclude' => false,
 *      // tree with root 12 included
 *      'cat_tree' => array(12),
 *      // categories 100, 111 included
 *      'categories' => array(100,111),
 *      // article 33 included
 *      'articles' => array(33),
 *      // array of article specifications => search only articles with
 *      // these artspecs
 *      'artspecs' => array(2, 3),
 *      // results per page
 *      'res_per_page' => 2,
 *      // do not search articles or articles in categories which are
 *      // offline or protected
 *      'protected' => true,
 *      // search offline articles or articles in categories which are
 *      // offline
 *      'dontshowofflinearticles' => false
 * ];
 * </pre>
 *
 * You can build the complement of the range of searchable articles by
 * setting the parameter 'exclude' to true which means the range of
 * categories defined by parameter 'cat_tree' or 'categories' and the
 * range of articles defined by parameter 'articles' is excluded from
 * search.
 *
 * <pre>
 * $options = [
 *      // use db function regexp
 *      'db' => 'regexp',
 *      // combine search-words with or
 *      'combine' => 'or',
 *      // search-range specified in 'cat_tree', 'categories' and
 *      // 'articles' is excluded
 *      'exclude' => true,
 *      // tree with root 12 excluded
 *      'cat_tree' => array(12),
 *      // categories 100, 111 excluded
 *      'categories' => array(100,111),
 *      // article 33 excluded
 *      'articles' => array(33),
 *      // array of article specifications => search only articles with
 *      // these artspecs
 *      'artspecs' => array(2, 3),
 *      // results per page
 *      'res_per_page' => 2,
 *      // do not search articles or articles in categories which are
 *      // offline or protected
 *      'protected' => true,
 *      // search offline articles or articles in categories which are
 *      // offline
 *      'dontshowofflinearticles' => false
 * ];
 *
 * $search = new cSearch($options);
 *
 * // search only in these cms-types
 * $search->setCmsOptions([
 *      "htmlhead",
 *      "html",
 *      "head",
 *      "text",
 *      "imgdescr",
 *      "link",
 *      "linkdescr"
 * ]);
 *
 * // start search
 * $searchResult = $search->searchIndex($searchWord, $searchWordsExclude);
 * </pre>
 *
 * The search result structure has following form:
 *
 * <pre>
 * [
 *     [20] => [
 *         [CMS_HTML] => [
 *             [0] => 1,
 *             [1] => 1,
 *             [2] => 1,
 *         ],
 *         [keyword] => [
 *             [0] => 'content',
 *             [1] => 'contenido',
 *             [2] => 'wwwcontenidoorg',
 *         ],
 *         [search] => [
 *             [0] => 'con',
 *             [1] => 'con',
 *             [2] => 'con',
 *         ],
 *         [occurence] => [
 *             [0] => 1,
 *             [1] => 5,
 *             [2] => 1,
 *         ],
 *         [similarity] => 60,
 *     ],
 * ]
 * </pre>
 *
 * The keys of the array are the article ID's found by search.
 *
 * Searching 'con' matches keywords 'content', 'contenido' and
 * 'wwwcontenidoorg' in article with ID 20 in content type CMS_HTML[1].
 * The search term occurs 7 times.
 * The maximum similarity between search term and matching keyword is 60%.
 *
 * <pre>
 * // rank and display the results
 * $oSearchResults = new cSearchResult($searchResult, 10);
 * </pre>
 *
 * @package    Core
 * @subpackage Frontend_Search
 */
class cSearch extends cSearchBaseAbstract
{
    /** Instance of class Index */
    protected cSearchIndex $_index;

    /** Authentication instance */
    protected cAuth $_auth;

    protected array $_searchWords = [];

    /** Words which should be excluded from search */
    protected array $_searchWordsExclude = [];

    /**
     * Type of db search
     * - 'like' = 'sql like'
     * - 'regexp' = 'sql regexp'
     * - 'exact' = 'sql exact'
     */
    protected string $_searchOption = 'regexp';

    /**
     * Logical combination of search-words ('and', 'or')
     */
    protected string $_searchCombination = 'or';

    /**
     * Array of searchable article ids
     * @var int[]
     */
    protected array $_searchableArts = [];

    /**
     * Article specification ids
     * @var int[]
     */
    protected array $_articleSpecs = [];

    /**
     * If $protected = true => do not search articles which are offline
     * or articles in categories which are offline (protected) unless
     * the user has access to them.
     */
    protected bool $_protected = true;

    /**
     * If $dontshowofflinearticles = false => search offline articles or
     * articles in categories which are offline.
     */
    protected bool $_dontshowofflinearticles = true;

    /**
     * If $exclude = true => the specified search range is excluded from
     * search, otherwise included.
     */
    protected bool $_exclude = true;

    /**
     * Array of article id's with information about cms-types, occurrence
     * of keyword/search-word, similarity.
     * Each article entry maps CMS content types to matching element IDs and
     * includes parallel match metadata arrays (`keyword`, `search`,
     * `occurence`, `debug_similarity`) plus the highest `similarity` score.
     *
     * Example:
     * <pre>
     * [
     *      13 => [
     *          'CMS_HTMLHEAD' => [0 => 1],
     *          'CMS_HTML' => [0 => 1, 1 => 1],
     *          'keyword' => ['contenido', 'content', 'contenido'],
     *          'search' => ['cont', 'cont', 'cont'],
     *          'occurence' => [4, 2, 4],
     *          'debug_similarity' => [61.5, 72.7, 61.5],
     *          'similarity' => 72.7,
     *      ],
     * ]
     * </pre>
     * @var array<int, array<string, array<int, int|float|string>|float>>
     */
    protected array $_searchResult = [];

    /**
     * Minimum similarity between search-word and keyword in percent.
     */
    protected int $intMinimumSimilarity = 50;

    /**
     * Constructor to create an instance of this class.
     *
     * @param array $options
     *      <pre>
     *      $options['db'] (string) - optional, default is 'regexp'
     *          'regexp' => DB search with REGEXP
     *          'like' => DB search with LIKE
     *          'exact' => exact match;
     *      $options['combine'] (string) - optional, default is 'or'
     *           'and', 'or' Combination of search words with AND, OR
     *      $options['exclude'] (bool) - optional, default is `true`
     *           true => search-range specified in 'cat_tree', 'categories' and 'articles' is excluded;
     *           false => search-range specified in 'cat_tree', 'categories' and 'articles' is included
     *      $options['cat_tree'] (int[]) - optional
     *           e.g. array(8) => The complete tree with root 8 is in/excluded from search
     *      $options['categories'] (int[]) - optional
     *           e.g. array(10, 12) => Categories 10, 12 in/excluded
     *      $options['articles'] (int[]) - optional
     *           e.g. array(23) => Article 33 in/excluded
     *      $options['artspecs'] (int[]) - optional
     *           e.g. array(2, 3) => search only articles with certain article specifications
     *      $options['protected'] (bool) - optional, default is true
     *          'true' => do not search articles which are offline (locked)
     *              or articles in categories which are offline (protected)
     *      $options['dontshowofflinearticles'] (bool) - optional, default is true
     *          'false' => search offline articles or articles in categories which are offline
     *      $options['searchable_articles'] (int[]) - optional, if not set, it will retrieve them by calling `cSearch::getSearchableArticles()`
     *          array of article ID's which should be searchable
     *      $options['minimum_similarity']
     *          'int' => Minimum similarity between search-word and keyword in percent,
     *              range can be between > 0 and <= 100, default is 50.
     *              1 = Slightest similarity
     *              100 = Exact match
     *      </pre>
     * @param ?cDb $db [optional] CONTENIDO database object
     * @param ?cAuth $auth [optional] Authentication object
     *
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function __construct(array $options, ?cDb $db = null, ?cAuth $auth = null)
    {
        parent::__construct($db);

        $this->_index = new cSearchIndex($db);
        $this->_auth = $auth instanceof cAuth ? $auth : cRegistry::getAuth();

        $this->_setOptions($options);
    }

    /**
     * Searches the full-text index and groups matches by article ID.
     *
     * Returns `false` if the search input is blank or contains no searchable
     * terms; otherwise returns the matching article results (possibly empty).
     *
     * @param string $searchWords The search words
     * @param string $searchWordsExclude [optional] The words, which should be excluded from search.
     *      Multiple words separated by commas or spaces.
     * @return false|array<int, array<string, array<int, int|float|string>|float>>
     *     See also docblock in {@link _searchResult}.
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function searchIndex(string $searchWords, string $searchWordsExclude = ''): array|bool
    {
        if (cString::getStringLength(trim($searchWords)) > 0) {
            $this->_searchWords = $this->stripWords($searchWords);
        } else {
            return false;
        }

        if (cString::getStringLength(trim($searchWordsExclude)) > 0) {
            $this->_searchWordsExclude = $this->stripWords($searchWordsExclude);
        }

        // Prepare search words
        $tmpSearchWords = $this->_prepareSearchWordsForQuery($this->_searchWords);
        if (count($this->_searchWordsExclude) > 0) {
            $tmpSearchWords = array_merge(
                $tmpSearchWords,
                $this->_prepareSearchWordsForQuery($this->_searchWordsExclude)
            );
        }

        // Ensure not to run the query with empty search words list
        $tmpSearchWords = array_filter($tmpSearchWords, function ($value) {
            return !empty($value);
        });
        if (empty($tmpSearchWords)) {
            return false;
        }

        // Build the '<field> <operator> <value>' condition for the query
        $kwSql = match ($this->_searchOption) {
            'regexp' => "`keyword` REGEXP '" . implode('|', $tmpSearchWords) . "'",
            'like' => "`keyword` LIKE " . implode(" OR `keyword` LIKE ", $tmpSearchWords),
            default => "`keyword` LIKE " . implode(" OR `keyword` = ", $tmpSearchWords),
        };

        // Prepare static values before appending the SQL condition built above.
        $sql = $this->db->prepare(
            "SELECT `keyword`, `auto` FROM `%s` WHERE `idlang` = %d",
            cDb::getTableName('keywords'),
            $this->lang
        );
        $sql .= " AND $kwSql";
        $this->_debug('sql', $sql);

        try {
            $this->db->query($sql);
        } catch (Throwable $e) {
            cLogError(json_encode([
                'message' => $e->getMessage(),
                'sql' => $sql,
                'searchWords' => $this->_searchWords,
                'querySearchWords' => $tmpSearchWords,
            ]));
        }

        while ($this->db->nextRecord()) {
            $keyword = $this->db->f('keyword');
            $auto = $this->db->f('auto');

            $this->_debug('index', $auto);

            $tmpIndexString = preg_split('/&/', $auto, -1, PREG_SPLIT_NO_EMPTY);
            $tmpIndex = [];
            foreach ($tmpIndexString as $string) {
                $tmpString = preg_replace('/[=()]/', ' ', $string);
                $tmpIndex[] = preg_split('/\s/', $tmpString, -1, PREG_SPLIT_NO_EMPTY);
            }
            $this->_debug('$tmpIndex', $tmpIndex);

            foreach ($tmpIndex as $string) {
                $_articleId = (int) $string[0];

                // filter non-searchable articles
                if (in_array($_articleId, $this->_searchableArts)) {
                    $cms_place = $string[2];
                    $percent = 0;
                    $similarity = 0;
                    $searchWord = '';
                    foreach ($this->_searchWords as $word) {
                        // computes similarity between search-word and keyword in
                        // percent
                        similar_text($word, $keyword, $percent);
                        if ($percent > $similarity) {
                            $similarity = $percent;
                            $searchWord = $word;
                        }
                    }

                    $tmpCmsType = preg_split('/[,]/', $cms_place, -1, PREG_SPLIT_NO_EMPTY);
                    $this->_debug('tmpCmsType', $tmpCmsType);

                    $tmpCmsType2 = [];
                    foreach ($tmpCmsType as $type) {
                        $tmpCmsType2[] = preg_split('/-/', $type, -1, PREG_SPLIT_NO_EMPTY);
                    }
                    $this->_debug('tmpCmsType2', $tmpCmsType2);

                    foreach ($tmpCmsType2 as $type) {
                        if (!$this->_index->checkCmsType($type[0])) {
                            // search for specified cms-types
                            if ($similarity >= $this->intMinimumSimilarity) {
                                // include article into search-result set only if similarity
                                // between search-word and keyword is big enough
                                $this->_searchResult[$_articleId][$type[0]][] = $type[1];
                                $this->_searchResult[$_articleId]['keyword'][] = $keyword;
                                $this->_searchResult[$_articleId]['search'][] = $searchWord;
                                $this->_searchResult[$_articleId]['occurence'][] = $string[1];
                                $this->_searchResult[$_articleId]['debug_similarity'][] = $percent;
                                if ($similarity > ($this->_searchResult[$_articleId]['similarity'] ?? 0)) {
                                    $this->_searchResult[$_articleId]['similarity'] = $similarity;
                                }
                            }
                        }
                    }
                } else {
                    $this->_debug('Article for search-word is not in array of searchable articles', [
                        'search-word' => $keyword,
                        'idart' => $_articleId,
                    ]);
                }
            }
        }

        if ($this->_searchCombination === 'and') {
            // all search words must appear in the article
            foreach ($this->_searchResult as $article => $val) {
                if (!count(array_diff($this->_searchWords, $val['search'])) == 0) {
                    // $this->rank_structure[$article] = $rank[$article];
                    unset($this->_searchResult[$article]);
                }
            }
        }

        if (count($this->_searchWordsExclude) > 0) {
            // search words to be excluded must not appear in article
            foreach ($this->_searchResult as $article => $val) {
                if (!count(array_intersect($this->_searchWordsExclude, $val['search'])) == 0) {
                    // $this->rank_structure[$article] = $rank[$article];
                    unset($this->_searchResult[$article]);
                }
            }
        }

        $this->_debug('$this->_searchResult', $this->_searchResult);
        $this->_debug('$this->_searchableArts', $this->_searchableArts);

        $searchTracking = new cApiSearchTrackingCollection();
        $searchTracking->trackSearch($searchWords, count($this->_searchResult));

        return $this->_searchResult;
    }

    /**
     * See {@link cSearchIndex::setCmsOptions()}.
     */
    public function setCmsOptions(array $cmsOptions): void
    {
        $this->_index->setCmsOptions($cmsOptions);
    }

    /**
     * Prepares the search words for further processing.
     *
     * @param string $searchWords The search-words, multiple words separated by commas or spaces.
     * @return string[] List of stripped search-words
     */
    public function stripWords(string $searchWords): array
    {
        // Remove backslash and html tags
        $searchWords = trim(strip_tags(stripslashes($searchWords)));

        // Split the phrase by any number of commas or space characters
        $searchWordsList = preg_split('/[\s,\p{Z}]+/u', $searchWords);
        if ($searchWordsList === false) {
            return [];
        }

        $searchWordsList = array_map(function ($word) {
            $word = htmlentities($word, ENT_COMPAT, 'UTF-8');
            $word = trim(cString::toLowerCase($word));
            return html_entity_decode($word, ENT_COMPAT, 'UTF-8');
        }, $searchWordsList);

        $searchWordsList = array_filter($searchWordsList, function ($word) {
            return cString::getStringLength($word) > 1;
        });

        return array_unique($searchWordsList);
    }

    /**
     * Returns the category tree array.
     *
     * @param int $startCategoryId Root of a category tree
     * @return int[] Category Tree
     * @throws cDbException|cInvalidArgumentException
     * @todo This is not the job for search, should be outsourced ...
     */
    public function getSubTree(int $startCategoryId): array
    {
        $sql = "SELECT
                B.idcat, B.parentid
            FROM
                " . cDb::getTableName('cat_tree') . " AS A,
                " . cDb::getTableName('cat') . " AS B,
                " . cDb::getTableName('cat_lang') . " AS C
            WHERE
                A.idcat  = B.idcat AND
                B.idcat  = C.idcat AND
                C.idlang = " . $this->lang . " AND
                B.idclient = " . $this->client . "
            ORDER BY
                idtree";
        $this->_debug('sql', $sql);
        $this->db->query($sql);

        $categoryIds = [$startCategoryId];
        while ($this->db->nextRecord()) {
            $_categoryId = (int) $this->db->f('idcat');
            // omit if cat is no child of any recognized descendant
            if (!in_array((int) $this->db->f('parentid'), $categoryIds)) {
                continue;
            }
            // omit if cat is already recognized (happens with $startCategoryId)
            if (in_array($_categoryId, $categoryIds)) {
                continue;
            }
            // add cat as recognized descendant
            $categoryIds[] = $_categoryId;
        }

        return $categoryIds;
    }

    /**
     * Returns list of searchable article ids in given search range.
     *
     * @param array $options See {@link cSearch::__construct()}.
     * @return int[]
     * @throws cDbException|cInvalidArgumentException
     */
    public function getSearchableArticles(array $options): array
    {
        $options['cat_tree'] = $this->prepareNumericList($options['cat_tree'] ?? []);
        $options['categories'] = $this->prepareNumericList($options['categories'] ?? []);
        $options['articles'] = $this->prepareNumericList($options['articles'] ?? []);

        $categoryRange = [];
        foreach ($options['cat_tree'] as $categoryId) {
            $categoryRange = array_merge($categoryRange, $this->getSubTree($categoryId));
        }
        $categoryRange = array_merge($categoryRange, $options['categories']);
        $categoryRangeIn = implode(',', array_unique($categoryRange));

        $articleRangeIn = implode(',', $options['articles']);

        // Protected-category access is checked later.
        $sProtected = ($this->_protected || $this->_dontshowofflinearticles)
            ? ' C.visible = 1 AND B.online = 1 '
            : ' 1 ';

        // // Exclude/include search-range for articles and categories
        $rangeOperator = $this->_exclude ? 'NOT IN' : 'IN';
        $sSearchRange = sprintf(' A.idcat %s (%s) AND ', $rangeOperator, $categoryRangeIn);
        if ($articleRangeIn !== '') {
            $sSearchRange .= sprintf(" B.idart %s (%s) AND ", $rangeOperator, $articleRangeIn);
        }

        if (count($this->_articleSpecs) > 0) {
            $sArtSpecs = " B.artspec IN ('" . implode("','", $this->_articleSpecs) . "') AND ";
        } else {
            $sArtSpecs = '';
        }

        $sql = "SELECT
                    A.idart,
                    A.idcat,
                    C.public
                FROM
                    " . cDb::getTableName('cat_art') . " as A,
                    " . cDb::getTableName('art_lang') . " as B,
                    " . cDb::getTableName('cat_lang') . " as C
                WHERE
                    " . $sSearchRange . "
                    B.idlang = '" . cSecurity::toInteger($this->lang) . "' AND
                    C.idlang = '" . cSecurity::toInteger($this->lang) . "' AND
                    A.idart = B.idart AND
                    B.searchable = 1  AND
                    A.idcat = C.idcat AND
                    " . $sArtSpecs . "
                    " . $sProtected . " ";
        $this->_debug('sql', $sql);
        $this->db->query($sql);

        $articleIds = [];
        while ($this->db->nextRecord()) {
            $idcat = cSecurity::toInteger($this->db->f('idcat'));
            if ($idcat > 0 && $this->_protected) {
                if ($this->db->f('public') == '0') {
                    // CEC to check category access
                    // break at 'true', default value 'false'
                    cApiCecHook::setBreakCondition(true, false);
                    $allow = cApiCecHook::executeWhileBreakCondition(
                        'Contenido.Frontend.CategoryAccess',
                        $this->lang,
                        $idcat,
                        $this->_auth->getUserId()
                    );
                    if (!$allow) {
                        continue;
                    }
                }
            }

            $articleIds[] = (int) $this->db->f('idart');
        }

        return $articleIds;
    }

    /**
     * Fetch all article specifications which are online.
     *
     * @return int[] Array of article specification Ids
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function getArticleSpecifications(): array
    {
        $artSpecColl = new cApiArticleSpecificationCollection();
        $artSpecs = $artSpecColl->fetchOnlineByClientIdAndLanguageId($this->client, $this->lang);

        return array_map(fn ($artSpec) => (int) $artSpec->getId(), $artSpecs);
    }

    /**
     * Set article specification.
     *
     * @param array|int $articleSpecificationId Use only array of article specification Ids.
     *      The type int is deprecated [2026-12-29] since CONTENIDO 4.11.0-alpha, use cSearch::addArticleSpecificationId() instead!
     */
    public function setArticleSpecification(array|int $articleSpecificationId): void
    {
        if (is_int($articleSpecificationId)) {
            cDeprecated(
                'Calling the method addArticleSpecificationId() with parameter $articleSpecificationId of type int '
                . 'is deprecated since CONTENIDO 4.11.0-alpha, use cSearch::addArticleSpecificationId() instead.'
            );
            $this->addArticleSpecificationId($articleSpecificationId);
            return;
        }

        $this->_articleSpecs = $this->prepareNumericList($articleSpecificationId);
    }

    /**
     * Adds a article specification id to the list.
     * @since CONTENIDO 4.11.0-alpha
     */
    public function addArticleSpecificationId(int $articleSpecificationId): void
    {
        if (!in_array($articleSpecificationId, $this->_articleSpecs)) {
            $this->_articleSpecs[] = $articleSpecificationId;
        }
    }

    /**
     * Add all article specifications matching name of article
     * specification (client dependent but language independent).
     *
     * @throws cDbException|cInvalidArgumentException|cException
     */
    public function addArticleSpecificationsByName(string $artSpecName): bool
    {
        $artSpecColl = new cApiArticleSpecificationCollection();
        $artSpecs = $artSpecColl->fetchByArticleSpecificationName($this->client, $this->lang, $artSpecName);
        foreach ($artSpecs as $artSpec) {
            $this->addArticleSpecificationId($artSpec->getId());
        }

        return count($artSpecs) > 0;
    }

    /**
     * Sets and validates the options, passed to the constructor.
     *
     * @param array $options See {@link cSearch::cSearch()}
     * @throws cDbException|cInvalidArgumentException
     */
    protected function _setOptions(array $options): void
    {
        $this->_searchOption = cString::toLowerCase($options['db'] ?? '');
        if (!in_array($this->_searchOption, ['regexp', 'like', 'exact'])) {
            $this->_searchOption = 'regexp';
        }

        $this->_searchCombination = cString::toLowerCase($options['combine'] ?? '');
        if (!in_array($this->_searchCombination, ['and', 'or'])) {
            $this->_searchCombination = 'or';
        }

        $this->_protected = cSecurity::toBoolean($options['protected'] ?? '1');
        $this->_dontshowofflinearticles = cSecurity::toBoolean($options['dontshowofflinearticles'] ?? '1');
        $this->_exclude = cSecurity::toBoolean($options['exclude'] ?? '1');

        $this->_articleSpecs = $this->prepareNumericList($options['artspecs'] ?? []);

        $searchableArticleIds = $this->prepareNumericList($options['searchable_articles'] ?? []);
        if ($searchableArticleIds === []) {
            $this->_searchableArts = $this->getSearchableArticles($options);
        } else {
            $this->_searchableArts = $searchableArticleIds;
        }

        $this->intMinimumSimilarity = cSecurity::toInteger($options['minimum_similarity'] ?? '50');
        if ($this->intMinimumSimilarity < 1 || $this->intMinimumSimilarity > 100) {
            $this->intMinimumSimilarity = 50;
        }
    }

    /**
     * Prepares the provided list of search-terms for the usage in SQL operators.
     *
     * @param string[] $searchWords
     * @return string[]
     */
    protected function _prepareSearchWordsForQuery(array $searchWords): array
    {
        $preparedSearchWords = [];
        foreach ($searchWords as $word) {
            $wordEscaped = cSecurity::escapeDB($word, $this->db);
            if ($this->_searchOption === 'like') {
                // Escape the percent sign for the LIKE operator value
                $wordEscaped = str_replace('%', '\\%', $wordEscaped);
                $wordEscaped = "'%" . $wordEscaped . "%'";
            } elseif ($this->_searchOption === 'regexp') {
                // Escape special regex characters for the REGEXP operator value, the '&' sign too.
                // NOTE: stripslashes is required to prepare the value for the preg_quote call!
                $wordEscaped = addslashes(preg_quote(stripslashes($wordEscaped), '&'));
            } elseif ($this->_searchOption === 'exact') {
                // Exact search also works with LIKE, escape the percent sign for the LIKE operator value
                $wordEscaped = str_replace('%', '\\%', $wordEscaped);
                $wordEscaped = "'" . $wordEscaped . "'";
            }
            $preparedSearchWords[] = $wordEscaped;
        }

        return $preparedSearchWords;
    }

    /**
     * Prepares a list of numeric values for use in a query.
     *
     * @param int[] $list List of numeric values.
     * @return int[] List of numeric values.
     * @since CONTENIDO 4.11.0-alpha
     */
    protected function prepareNumericList(array $list): array
    {
        return  array_unique(
            array_map('intval', $list)
        );
    }
}
