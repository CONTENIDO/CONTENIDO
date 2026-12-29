<?php

/**
 *
 * @package    Module
 * @subpackage ContentSearchResult
 * @author     marcus.gnass@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

/**
 * Class properties assigned in constructor.
 *
 * @property cDb $_db
 * @property cSession $_session
 * @property array $_cfg
 * @property array $_label
 * @property int $_articleId
 * @property int $_categoryId
 * @property int $_clientId
 * @property int $_itemsPerPage
 * @property int $_languageId
 * @property int $_maxTeaserTextLen
 * @property int $_page
 * @property string $_searchTerm
 * @property string $_templateName
 *
 * @author marcus.gnass
 */
#[AllowDynamicProperties]
class SearchResultModule
{
    protected ?cSearchResult $searchResult = null;
    protected int $searchResultCount = 0;
    protected string $displayedSearchTerm = '';
    protected string $prepSearchTerm = '';
    protected int $numberOfPages = 0;
    protected string $msgResult = '';
    protected string $msgRange = '';
    protected string $combine = '';
    protected string $articleSpecs = '';

    /**
     * @param ?array $options See class constructor docblock above.
     */
    public function __construct(?array $options = null)
    {
        global $sArtSpecs;

        // generic way to set options
        if ($options !== null) {
            foreach ($options as $name => $value) {
                $name = '_' . $name;
                $this->$name = $value;
            }
        }

        $this->validateProperties();

        // get global variables (the ugly way)
        $this->articleSpecs = $sArtSpecs ?? '';

        // that's the search term suitable for display
        $this->displayedSearchTerm = $this->prepareSearchTerm();

        // that's the search term suitable for the search itself
        $this->prepSearchTerm = $this->prepareSearchTermForSearch($this->displayedSearchTerm);

        // perform search
        $this->performSearch();
    }

    /**
     * Renders the search result HTML output.
     */
    public function render(): void
    {
        $template = cSmartyFrontend::getInstance(true);

        $template->assign('label', $this->_label);
        $template->assign('searchTerm', $this->displayedSearchTerm);
        $template->assign('currentPage', $this->_page);

        $template->assign('results', $this->getResults());
        $template->assign('msgResult', $this->getMsgResult());
        $template->assign('msgRange', $this->msgRange);
        $template->assign('prev', $this->getPreviousLink());
        $template->assign('next', $this->getNextLink());
        $template->assign('pages', $this->getPageLinks());
        $template->assign('method', 'post');

        // determine action & method for search form
        // depends upon if plugin mod_rewrite is enabled
        if (class_exists('PiModRewrite') && PiModRewrite::isEnabled()) {
            $template->assign('action', cUri::getInstance()->build([
                'idart' => $this->_articleId,
                'lang' => $this->_languageId
            ]));
        } else {
            $template->assign('action', 'front_content.php');
            $template->assign('idart', $this->_articleId);
            $template->assign('idlang', $this->_languageId);
        }

        $template->display($this->_templateName);
    }

    /**
     * Returns the search result count.
     */
    public function getSearchResultCount(): int
    {
        return $this->searchResultCount;
    }

    /**
     * Performs some preparations on the search term.
     */
    protected function prepareSearchTerm(): string
    {
        // perform first preparation of search term
        $searchTerm = $this->_searchTerm;

        if ($this->_cfg['simulate_magic_quotes'] === true) {
            $searchTerm = stripslashes($searchTerm);
        }

        // assume search term is always url encoded
        // default enctype for a form is application/x-www-form-urlencoded
        $searchTerm = urldecode($searchTerm);

        $searchTerm = str_replace(' + ', ' AND ', $searchTerm);
        $searchTerm = str_replace(' - ', ' NOT ', $searchTerm);

        // escape all entities for search because content types save its values
        // using escaping of special chars
        return conHtmlentities($searchTerm);
    }

    /**
     * Parses the search term and sets the search options.
     */
    protected function prepareSearchTermForSearch(string $searchTerm): string
    {
        if (cString::getStringLength(trim($searchTerm)) > 0) {
            $searchTerm = conHtmlEntityDecode($searchTerm);
            if (cString::findFirstOccurrenceCI($searchTerm, ' or ') === false) {
                $this->combine = 'and';
            } else {
                $this->combine = 'or';
            }

            // force converting string to UTF-8
            $searchTerm = htmlentities($searchTerm, ENT_COMPAT, 'UTF-8');
            // remove superfluous white space and convert search term to lowercase
            $searchTerm = (trim(cString::toLowerCase($searchTerm)));
            $searchTerm = html_entity_decode($searchTerm, ENT_COMPAT, 'UTF-8');

            $searchTerm = str_replace(' and ', ' ', $searchTerm);
            $searchTerm = str_replace(' or ', ' ', $searchTerm);
        }

        return $searchTerm;
    }

    protected function performSearch(): void
    {
        // build search object
        // only certain content types will be searched
        $search = new cSearch([
            // use db function regexp
            'db' => $this->getSearchType(),
            // combine search terms with and
            'combine' => $this->combine,
            // => search range specified in 'cat_tree', 'categories' and
            // 'articles' is excluded, otherwise included (exclusive)
            'exclude' => false,
            // search range
            'cat_tree' => $this->getSearchableIdcats(),
            // array of article specifications
            // => search only articles with these artspecs
            'artspecs' => $this->getArticleSpecs(),
            // => do not search articles or articles in categories which are
            // offline or protected
            'protected' => true
        ]);

        $search->setCmsOptions([
            'head',
            'html',
            'htmlhead',
            'htmltext',
            'text'
        ]);

        if (cString::getStringLength($this->prepSearchTerm) > 1) {
            $searchResultArray = $search->searchIndex($this->prepSearchTerm);

            if ($searchResultArray !== false) {
                $this->searchResultCount = count($searchResultArray);

                // get search results
                $this->searchResult = new cSearchResult($searchResultArray, (int) $this->_itemsPerPage);

                // get number of pages
                $this->numberOfPages = $this->searchResult->getNumberOfPages();

                // html-tags to emphasize the located search terms
                $this->searchResult->setReplacement('<strong>', '</strong>');
            }

            // create message to display
            if ($this->searchResultCount === 0) {
                $this->msgResult = sprintf($this->_label['msgNoResultsFound'], $this->displayedSearchTerm);
            } else {
                $this->msgResult = sprintf($this->_label['msgResultsFound'], $this->displayedSearchTerm, $this->searchResultCount);
            }
        }
    }

    protected function getMsgResult(): string
    {
        return $this->msgResult;
    }

    /**
     * Returns IDCATs of setting searchable/idcats as array.
     * Default value is 1.
     */
    protected function getSearchableIdcats(): array
    {
        $searchableIdcats = getEffectiveSetting('searchable', 'idcats', 1);
        return explode(',', $searchableIdcats);
    }

    /**
     * Returns the database search type.
     *
     * @return string 'regexp', 'like', or 'exact'. Default is 'regexp'.
     */
    protected function getSearchType(): string
    {
        $searchType = getEffectiveSetting('search_result', 'search_type', 'regexp');
        if (!in_array($searchType, ['regexp', 'like', 'exact'])) {
            $searchType = 'regexp';
        }
        return $searchType;
    }

    /**
     * Get all article specs of current client in current language.
     *
     * TODO use cApiArticleSpecificationCollection instead
     *
     * @throws cDbException
     */
    protected function getArticleSpecs(): array
    {
        $sql = "-- getArticleSpecs()
            SELECT
                `idartspec`, `artspec`
            FROM
                `%s`
            WHERE
                `client` = %d AND `lang` = %d AND `online` = 1
            ;";

        $this->_db->query($sql, cDb::getTableName('art_spec'), $this->_clientId, $this->_languageId);

        $aArtSpecs = [];
        while ($this->_db->nextRecord()) {
            $aArtSpecs[] = $this->_db->f('idartspec');
        }
        $aArtSpecs[] = 0;

        return $aArtSpecs;
    }

    /**
     * @throws cDbException|cException|cInvalidArgumentException
     */
    protected function getResults(): array
    {
        if ($this->searchResult !== null) {
            return [];
        }

        // get current result page
        $searchResultPage = $this->searchResult->getSearchResultPage($this->_page);

        // skip if current page has no results
        if (count($searchResultPage) === 0) {
            return [];
        }

        // build single search result on result page
        $entries = [];
        $i = 0;
        foreach (array_keys($searchResultPage) as $articleId) {
            $i++;

            // get absolute number of current search result
            $number = $this->_itemsPerPage * ($this->_page - 1) + $i;

            // get headlines
            $headlines = $this->searchResult->getSearchContent($articleId, 'HTMLHEAD', 1);
            $headline = cString::trimAfterWord($headlines[0], $this->_maxTeaserTextLen);

            // get subheadlines
            $subheadlines = $this->searchResult->getSearchContent($articleId, 'HTMLHEAD', 2);
            $subheadline = cString::trimAfterWord($subheadlines[0], $this->_maxTeaserTextLen);

            // get paragraphs
            $paragraphs = $this->searchResult->getSearchContent($articleId, 'HTML', 1);
            $paragraph = cString::trimAfterWord($paragraphs[0], $this->_maxTeaserTextLen);

            // get similarity
            $similarity = $this->searchResult->getSimilarity($articleId);
            $similarity = sprintf("%.0f", $similarity);

            // build link to that result page
            $href = cUri::getInstance()->build([
                'lang' => $this->_languageId,
                'idcat' => $this->searchResult->getArtCat($articleId),
                'idart' => $articleId
            ]);

            // assemble entry
            $entries[] = [
                'number' => $number,
                'headline' => $headline,
                'subheadline' => $subheadline,
                'paragraph' => $paragraph,
                'similarity' => $similarity,
                'href' => $href
            ];
        }

        $lower = ($this->_page - 1) * $this->_itemsPerPage + 1;
        $upper = $lower + count($entries) - 1;
        $total = $this->searchResult->getNumberOfResults();

        $this->msgRange = sprintf($this->_label['msgRange'], $lower, $upper, $total);

        return $entries;
    }

    protected function getPreviousLink(): string
    {
        // skip if there are no previous pages
        if (1 >= $this->_page) {
            return '';
        }

        // build link to previous result page
        return $this->getPageLink($this->displayedSearchTerm, $this->_page - 1);
    }

    protected function getNextLink(): string
    {
        // skip if there are no next pages
        if ($this->_page >= $this->numberOfPages) {
            return '';
        }

        // build link to next result page
        return $this->getPageLink($this->displayedSearchTerm, $this->_page + 1);
    }

    /**
     * Build links to other result pages.
     */
    protected function getPageLinks(): array
    {
        $pageLinks = [];
        for ($i = 1; $i <= $this->numberOfPages; $i++) {
            $pageLinks[$i] = $this->getPageLink($this->displayedSearchTerm, $i);
        }

        return $pageLinks;
    }

    /**
     * This method builds URLs for each result link and the pagination links.
     *
     * @param ?string $searchTerm
     * @param ?int $page
     * @throws cDbException|cException
     */
    protected function getPageLink(?string $searchTerm = NULL, ?int $page = NULL): string
    {
        // define standard params
        $params = [
            'lang' => $this->_languageId,
            'idcat' => $this->_categoryId,
            'idart' => $this->_articleId
        ];
        // add optional params if given
        if ($searchTerm !== null) {
            $params['search_term'] = conHtmlEntityDecode($searchTerm);
        }
        if ($page !== null) {
            $params['page'] = $page . $this->articleSpecs;
        }
        // store unaltered params for later use
        $defaultParams = $params;

        // define special params when 'front_content' or 'MR' url builders are
        // *NOT* used in this case the standard params are wrapped as 'search'
        // and lang, idcat & level are added because they are needed to build the
        // category path
        $urlBuilder = [
            'front_content',
            'MR'
        ];
        if (!in_array($this->_cfg['url_builder']['name'], $urlBuilder)) {
            $params = [
                'search' => $params,
                'lang' => $this->_languageId,
                'idcat' => $this->_categoryId,
                'level' => 1
            ];
        }

        try {
            $url = cUri::getInstance()->build($params);
        } catch (cInvalidArgumentException $e) {
            $url = $this->_session->url(implode('?', [
                'front_content.php',
                implode('&', $defaultParams)
            ]));
        }

        return $url;
    }

    /**
     * @throws cInvalidArgumentException
     * @since CONTENIDO 4.11.0-alpha
     */
    protected function validateProperties(): void
    {
        if (!$this->_db instanceof cDb) {
            throw new cInvalidArgumentException('Database connection is not available.');
        }

        if (!$this->_session instanceof cSession) {
            throw new cInvalidArgumentException('Session is not available.');
        }

        $this->_articleId = (int) $this->_articleId;
        $this->_categoryId = (int) $this->_categoryId;
        $this->_clientId = (int) $this->_clientId;
        $this->_itemsPerPage = (int) $this->_itemsPerPage;
        $this->_languageId = (int) $this->_languageId;
        $this->_page = (int) $this->_page;
    }
}
