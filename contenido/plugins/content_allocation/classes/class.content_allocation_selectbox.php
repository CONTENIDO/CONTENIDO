<?php

/**
 * This file contains the select box class for the plugin content allocation.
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
 * Select box class for content allocation
 *
 * @package    Plugin
 * @subpackage ContentAllocation
 */
class pApiContentAllocationSelectBox extends pApiTree
{
    protected bool $isIdSetter = true;

    protected array $load = [];

    /**
     * pApiContentAllocationSelectBox constructor
     *
     * @throws cDbException|cException
     */
    public function __construct(string $uuid)
    {
        parent::__construct($uuid);
    }

    /**
     * Builds a render tree
     */
    protected function buildRenderTree(array $tree): string
    {
        $this->isIdSetter = false;
        $result = '';

        foreach ($tree as $item_tmp) {
            $spacer = '|-';
            $spacer = str_pad($spacer, (($item_tmp['level'] + 1) * 2), "--", STR_PAD_RIGHT);

            $result .= '<option value="' . $item_tmp['idpica_alloc'] . '_' . $item_tmp['level'] . '">' . $spacer . $item_tmp['name'] . '</option>';

            if (count($item_tmp['children'])) {
                $children = $this->buildRenderTree($item_tmp['children']);
                $result .= $children;
            }
        }

        return $result;
    }

    /**
     * Render tree
     *
     * @param int|false|mixed $parentId
     * @param bool $useTreeStatus (if true use expand/collapsed status of the tree, otherwise not)
     * @throws cDbException
     */
    public function renderTree(bool $return = true, mixed $parentId = false, bool $useTreeStatus = false): ?string
    {
        $tree = $this->fetchTree($parentId, 0, $useTreeStatus);
        if (!$tree) {
            return null;
        }

        $tree = $this->buildRenderTree($tree);

        if ($return) {
            return $tree;
        }

        echo $tree;

        return null;
    }
}
