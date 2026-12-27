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
        $template = cSmartyFrontend::getInstance();
        $template->assign('label', $this->label);
        $template->assign('href', cUri::getInstance()->build([
            'idart' => cRegistry::getArticleId(),
            'lang' => cRegistry::getLanguageId()
        ]));
        $template->assign('searchTerm', $this->searchTerm);
        $template->assign('page', $this->page);
        $template->assign('itemsPerPage', $this->itemsPerPage);

        // calculate number of pages
        $numPages = $this->response->numFound / $this->itemsPerPage;
        if (is_float($numPages)) {
            $numPages = ceil($numPages);
        }

        $template->assign('numPages', $numPages);
        $template->assign('numFound', $this->response->numFound);
        $template->assign('start', $this->response->start);
        if ($this->response->docs === false) {
            $template->assign('results', []);
        } else {
            $template->assign('results', $this->response->docs);
        }
        $template->display($this->templateName);
    }

}

