<?php

/**
 * This file contains the article class for the plugin content allocation.
 *
 * @package    Plugin
 * @subpackage ContentAllocation
 * @author     Marco Jahn
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

plugin_include('repository', 'custom/FrontendNavigation.php');

/**
 * Article class for content allocation
 *
 * @package    Plugin
 * @subpackage ContentAllocation
 */
class pApiContentAllocationArticle extends pApiTree
{
    protected cTemplate $template;

    protected string $templateFile = '';

    protected array $load = [];

    /**
     * pApiContentAllocationArticle constructor
     *
     * @throws cDbException|cException
     */
    public function __construct(string $uuid)
    {
        $cfg = cRegistry::getConfig();

        parent::__construct($uuid);
        $this->template = new cTemplate();
        $this->templateFile = $cfg['pica']['treetemplate_article'];
    }

    /**
     * Builds a render tree
     */
    protected function buildRenderTree(array $tree): array
    {
        $result = [];
        foreach ($tree as $item_tmp) {
            $item = [];

            $expandCollapseImg = 'images/spacer.gif';
            $expandCollapse = '<img class="borderless align_middle" src="' . $expandCollapseImg . '" alt="" width="11" height="11">';

            $item['ITEMNAME'] = $expandCollapse . ' ' . $item_tmp['name'];

            $item['ITEMINDENT'] = $item_tmp['level'] * 15 + 3;

            // set checked!
            $checked = '';
            if (in_array($item_tmp['idpica_alloc'], $this->load)) {
                $checked = ' checked="checked"';
            }
            $item['CHECKBOX'] = '<input type="checkbox" name="allocation[]" value="' . $item_tmp['idpica_alloc'] . '" ' . $checked . '>';

            $result[] = $item;

            if (count($item_tmp['children'])) {
                $children = $this->buildRenderTree($item_tmp['children']);
                $result = array_merge($result, $children);
            }
        }

        return $result;
    }

    /**
     * Set method for load
     */
    public function setChecked(array $load): void
    {
        $this->load = $load;
    }

    /**
     * Render tree
     *
     * @throws cInvalidArgumentException|cException
     */
    public function renderTree(bool $return = true): ?string
    {
        $this->template->reset();

        $tree = $this->fetchTree();
        if (!$tree) {
            return null;
        }

        $tree = $this->buildRenderTree($tree);

        $even = true;
        foreach ($tree as $item) {
            $even = !$even;
            $bgColor = $even ? '#FFFFFF' : '#F1F1F1';
            $this->template->set('d', 'BACKGROUND_COLOR', $bgColor);
            foreach ($item as $key => $value) {
                $this->template->set('d', $key, $value);
            }
            $this->template->next();
        }

        $this->template->set('s', 'CATEGORY', i18n("Category", 'content_allocation'));

        if ($return) {
            return $this->template->generate($this->templateFile, true);
        }

        $this->template->generate($this->templateFile);

        return null;
    }
}
