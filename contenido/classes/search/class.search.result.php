<?php

/**
 * This file contains the class for content search results.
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
 * CONTENIDO API - SearchResult Object
 *
 * This object ranks and displays the result of the indexed fulltext search.
 * If you are not comfortable with this API feel free to use your own methods
 * to display the search results.
 * The search result is basically an array with article ID's.
 *
 * If $searchResult = $search->searchIndex($searchWords, $searchWordsToExclude);
 *
 * use object with
 *
 * <pre>
 * $oSearchResults = new cSearchResult($searchResult, 10);
 *
 * // html-tags to emphasize the located search-words
 * $oSearchResults->setReplacement('<span style="color:red">', '</span>');
 *
 * $num_res = $oSearchResults->getNumberOfResults();
 * $num_pages = $oSearchResults->getNumberOfPages();
 * // first result page
 * $res_page = $oSearchResults->getSearchResultPage(1);
 *
 * foreach ($res_page as $key => $val) {
 *      $headline = $oSearchResults->getSearchContent($key, 'HTMLHEAD');
 *      $first_headline = $headline[0];
 *      $text = $oSearchResults->getSearchContent($key, 'HTML');
 *      $first_text = $text[0];
 *      $similarity = $oSearchResults->getSimilarity($key);
 *      $iOccurrence = $oSearchResults->getOccurrence($key);
 * }
 * </pre>
 *
 * @package    Core
 * @subpackage Frontend_Search
 */
class cSearchResult extends cSearchBaseAbstract
{
    /** Instance of class Index */
    protected cSearchIndex $_index;

    /** Number of results */
    protected int $_results;

    /** Number of result pages */
    protected int $_pages;

    /** Current result page */
    protected int $_resultPage = 0;

    /** Results per page to display */
    protected int $_resultPerPage;

    /**
     * @var array<int, string> Array of html-tags to emphasize the search-words
     */
    protected array $_replacement = [];

    /**
     * @var array<int, float> Array of article id's and calculated ranking value,
     *     e.g. `[123 => 0.5, 456 => 0.8, [789] => 7.2727272727273, ...]`.
     */
    protected array $_rankStructure = [];

    /**
     * @var array<int, array<int, float>> Array of ordered result-pages with array's of article id's.
     *      Key is the page number, and the value of is a list like {@see cSearch::_rankStructure},
     *      e.g. `[0 => [123 => 0.5, 456 => 0.8, [789] => 7.2727272727273, ...]]`.
     */
    protected array $_orderedSearchResult = [];

    /**
     * Array of article id's with information about cms-types, occurrence of
     *     keyword/search-word, similarity.
     * See also docblock in {@see cSearch::_searchResult}.
     */
    protected array $_searchResult = [];

    /**
     * Constructor to create an instance of this class.
     *
     * Compute ranking factor for each search result and order the search results by ranking factor.
     *
     * NOTE: The ranking factor is the sum of occurrences of matching search-terms weighted by similarity
     * (in %) between search-word and matching word in the article.
     *
     * TODO: One can think of more sophisticated ranking strategies.
     * The content type information could be used for example because a matching word in the headline
     * (CMS_HEADLINE[1]) could be weighted more than a matching word in the text (CMS_HTML[1]).
     *
     * @param array $searchResult List of article ids and the search result data structure.
     *      See also docblock in {@see cSearch::_searchResult}.
     * @param int $resultPerPage Number of items per page
     * @param cDb|null $db Database object
     * @param bool $bDebug Flag to enable debugging, deprecated since CONTENIDO 4.10.2, see {@see cSearch::bDebug}.
     * @throws cInvalidArgumentException|cDbException|cException
     */
    public function __construct(array $searchResult, int $resultPerPage, ?cDb $db = null, bool $bDebug = false)
    {
        parent::__construct($db, $bDebug);

        $this->_index = new cSearchIndex($db);

        $this->_searchResult = $searchResult;
        $this->_debug('$this->_searchResult', $this->_searchResult);

        $this->_resultPerPage = $resultPerPage;
        $this->_results = count($this->_searchResult);

        // compute ranking factor for each search result
        foreach (array_keys($this->_searchResult) as $articleId) {
            $ranking = $this->getOccurrence($articleId) * ($this->getSimilarity($articleId) / 100);
            $this->_rankStructure[$articleId] = $ranking;
        }
        $this->_debug('$this->_rankStructure', $this->_rankStructure);

        $this->setOrderedSearchResult($this->_rankStructure, $this->_resultPerPage);
        $this->_pages = count($this->_orderedSearchResult);
        $this->_debug('$this->_orderedSearchResult', $this->_orderedSearchResult);
    }

    /**
     * @param array $rankedSearch See also {@link _rankStructure}.
     */
    public function setOrderedSearchResult(array $rankedSearch, int $resultPerPage): void
    {
        asort($rankedSearch);

        $sortedRanking = array_reverse($rankedSearch, true);

        if ($resultPerPage > 0) {
            $this->_orderedSearchResult = array_chunk($sortedRanking, $resultPerPage, true);
        } else {
            $this->_orderedSearchResult[] = $sortedRanking;
        }
    }

    /**
     * @param int $articleId Id of an article
     * @param string $cmsType
     * @param int $id The id of the content
     * @return string Content of an article, specified by its content type
     * @throws cDbException|cException
     */
    public function getContent(int $articleId, string $cmsType, int $id = 0): string
    {
        $article = new cApiArticleLanguage();
        $article->loadByArticleAndLanguageId($articleId, $this->lang);

        return (string) $article->getContent($cmsType, $id);
    }

    /**
     *
     * @param int $articleId Id of an article
     * @param string $cmsType Content type
     * @param ?int $cmsNr [optional]
     * @return string[] Content of an article in search result, specified by its type
     *         Content of an article in search result, specified by its type
     * @throws cDbException|cException
     */
    public function getSearchContent(int $articleId, string $cmsType, ?int $cmsNr = null): array
    {
        $cmsType = cString::toUpperCase($cmsType);
        if (cString::getStringLength($cmsType) > 0) {
            if (!cString::findFirstOccurrenceCI($cmsType, 'cms_')) {
                if (in_array($cmsType, $this->_index->getCmsTypeSuffix())) {
                    $cmsType = 'CMS_' . $cmsType;
                }
            } else {
                if (!array_key_exists($cmsType, $this->_index->getCmsType())) {
                    return [];
                }
            }
        }

        $article = new cApiArticleLanguage();
        $article->loadByArticleAndLanguageId($articleId, $this->lang);
        $content = [];
        if (isset($this->_searchResult[$articleId][$cmsType])) {
            // If search-word occurs in cms_type
            $searchWords = $this->_searchResult[$articleId]['search'];
            $searchWords = array_unique($searchWords);

            $idType = $this->_searchResult[$articleId][$cmsType];
            $idType = array_unique($idType);

            if (isset($cmsNr)) {
                // Get content of cms_type[cms_nr]
                // build consistent escaped string(Timo Trautmann) 2008-04-17
                $cmsContent = conHtmlentities(conHtmlEntityDecode(strip_tags($article->getContent($cmsType, $cmsNr))));
                $cmsContent = $this->highlightSearchWords($searchWords, $cmsContent);
                $content[] = htmlspecialchars_decode($cmsContent);
            } else {
                // get content of cms_type[$id], where $id are the cms_type
                // numbers found in search
                foreach ($idType as $id) {
                    $cmsContent = strip_tags($article->getContent($cmsType, $id));
                    $cmsContent = $this->highlightSearchWords($searchWords, $cmsContent);
                    $content[] = $cmsContent;
                }
            }
        } else {
            // search-word was not found in cms_type
            if (isset($cmsNr)) {
                $content[] = strip_tags($article->getContent($cmsType, $cmsNr));
            } else {
                $artContent = $article->getContent($cmsType);
                if (count($artContent) > 0) {
                    foreach ($artContent as $val) {
                        $content[] = strip_tags($val);
                    }
                }
            }
        }

        return $content;
    }

    protected function highlightSearchWords(array $searchWords, string $cmsContent): string
    {
        if (count($this->_replacement) === 2) {
            foreach ($searchWords as $word) {
                // Build consistent escaped string, replace ae ue ..
                // with original html entities (Timo Trautmann) 2008-04-17
                $word_escaped = conHtmlentities(conHtmlEntityDecode($this->_index->addSpecialUmlauts($word)));
                $match = [];
                preg_match("/($word|$word_escaped)/i", $cmsContent, $match);

                if (isset($match[0])) {
                    $pattern = $match[0];
                    $replacement = $this->_replacement[0] . $pattern . $this->_replacement[1];
                    // Emphasize located search-words
                    $cmsContent = preg_replace("/$pattern/i", $replacement, $cmsContent);
                }
            }
        }

        return $cmsContent;
    }

    /**
     * Returns articles in page.
     *
     * @param int $page The Page number.
     * @return array Articles in page $pageId, see {@link _rankStructure}.
     */
    public function getSearchResultPage(int $page): array
    {
        if (isset($this->_orderedSearchResult[$page - 1])) {
            $this->_resultPage = $page;
            return $this->_orderedSearchResult[$page - 1];
        } else {
            return [];
        }
    }

    /**
     * Returns number of result pages.
     */
    public function getNumberOfPages(): int
    {
        return $this->_pages;
    }

    /**
     * Returns number of results.
     */
    public function getNumberOfResults(): int
    {
        return $this->_results;
    }

    /**
     * @return int|float Similarity between search-word and matching word in article
     */
    public function getSimilarity(int $articleId): float|int
    {
        return $this->_searchResult[$articleId]['similarity'] ?? 0.0001;
    }

    /**
     * @return int Number of matching search-words found in article
     */
    public function getOccurrence(int $articleId): int
    {
        $occurrences = $this->_searchResult[$articleId]['occurence'] ?? [];
        $openingTag = 0;
        for ($i = 0; $i < count($occurrences); $i++) {
            $openingTag += $occurrences[$i];
        }

        return $openingTag;
    }

    /**
     * Sets the HTML tags to use to emphasize the found search-word.
     *
     * @param string $openingTag The opening html-tag to emphasize the search-word e.g. '<b>'
     * @param string $closingTag The closing html-tag e.g. '</b>'
     */
    public function setReplacement(string $openingTag, string $closingTag): void
    {
        $openingTag = trim($openingTag);
        $closingTag = trim($closingTag);
        if (cString::getStringLength($openingTag) > 0 && cString::getStringLength($closingTag) > 0) {
            $this->_replacement = [$openingTag, $closingTag];
        }
    }

    /**
     * Returns the first found category id by article id.
     *
     * @return ?int Category id or nothing
     * @throws cDbException
     */
    public function getArtCat(int $articleId): ?int
    {
        $catArtColl = new cApiCategoryArticleCollection();
        $result = $catArtColl->getCategoryIdsByArticleId($articleId);

        return count($result) > 0 ? $result[0] : null;
    }
}
