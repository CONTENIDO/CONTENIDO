<?php

/**
 *
 * @package    Plugin
 * @subpackage SearchSolr
 * @author     Marcus Gnaß <marcus.gnass@4fb.de>
 * @copyright  four for business AG
 * @link       https://www.4fb.de
 */

// assert CONTENIDO framework
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This module handles a search request using a Solr searcher implementation and
 * displays the returned search results using a Smarty template.
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
class SolrSearchModule
{
    private ?string $searchTerm = null;

    private ?int $page = null;

    private int $itemsPerPage = 10;

    private ?string $templateName = null;

    private array $label = [];

    private ?SolrObject $response = null;

    /**
     * @throws cException
     */
    public function __construct(?array $options = null)
    {
        if ($options) {
            foreach ($options as $name => $value) {
                $this->$name = $value;
            }

            $this->searchTerm = cSecurity::toString($this->searchTerm);
            $this->page = cSecurity::toInteger($this->page);
            $this->itemsPerPage = cSecurity::toInteger($this->itemsPerPage);
            $this->templateName = cSecurity::toString($this->templateName);
        }
        $this->response = $this->getSearchResults();
    }

    /**
     * @throws cException
     */
    private function getSearchResults(): ?SolrObject
    {
        $searcher = new SolrSearcherSimple();

        return $searcher->setSearchTerm($this->searchTerm)
            ->setPage($this->page)
            ->setItemsPerPage($this->itemsPerPage)
            ->getSearchResults();
    }

    /**
     * @throws cException|cInvalidArgumentException|\Smarty\Exception
     */
    public function render(): void
    {
        $tpl = cSmartyFrontend::getInstance();
        $tpl->assign('label', $this->label);
        $tpl->assign('href', cUri::getInstance()->build([
            'idart' => cRegistry::getArticleId(),
            'lang' => cRegistry::getLanguageId()
        ]));
        $tpl->assign('searchTerm', $this->searchTerm);
        $tpl->assign('page', $this->page);
        $tpl->assign('itemsPerPage', $this->itemsPerPage);

        // calculate number of pages
        $numPages = $this->response->numFound / $this->itemsPerPage;
        if (is_float($numPages)) {
            $numPages = ceil($numPages);
        }

        $tpl->assign('numPages', $numPages);
        $tpl->assign('numFound', $this->response->numFound);
        $tpl->assign('start', $this->response->start);
        if ($this->response->docs === false) {
            $tpl->assign('results', []);
        } else {
            $tpl->assign('results', $this->response->docs);
        }
        $tpl->display($this->templateName);
    }

}

