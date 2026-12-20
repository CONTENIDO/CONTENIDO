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
 * Abstract class for Solr search implementations.
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
abstract class SolrSearcherAbstract
{
    /**
     * Term to be searched for.
     */
    protected string $searchTerm = '';

    /**
     * Number of search result page to be displayed. This value is one-based!
     */
    protected int $page = 1;

    protected int $itemsPerPage = 10;

    public function setSearchTerm(string $searchTerm): static
    {
        $this->searchTerm = $searchTerm;

        return $this;
    }

    public function setPage(int $page): static
    {
        $this->page = $page;

        return $this;
    }

    public function setItemsPerPage(int $itemsPerPage): static
    {
        $this->itemsPerPage = $itemsPerPage;

        return $this;
    }

    abstract public function getSearchResults(): ?SolrObject;
}
