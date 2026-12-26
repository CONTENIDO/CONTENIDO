<?php

/**
 * This file contains the menu GUI class.
 *
 * @package    Core
 * @subpackage GUI
 * @author     Mischa Holz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Menu GUI class
 *
 * @package    Core
 * @subpackage GUI
 */
class cGuiMenu
{
    /**
     * The id of the generic menu
     */
    public string $menuId;

    public array $link = [];

    public array $title = [];

    public array $id = [];

    public array $tooltips = [];

    /**
     * @var string[] Menu item left image source
     */
    public array $image = [];

    /**
     * @var int[] Menu item left image width
     */
    public array $imageWidth = [];

    /**
     * @var string[] Menu item left image alternate text
     */
    public array $imageAlt = [];

    /**
     * @todo what is this property supposed to be?
     */
    public mixed $alt;

    public array $actions = [];

    /**
     * @todo what is this property supposed to be?
     */
    public mixed $caption;

    /**
     * @todo what is this property supposed to be?
     */
    public mixed $type;

    /**
     * @todo what is this property supposed to be?
     * @var string[]
     */
    public array $show;

    /**
     * The marked item.
     */
    protected mixed $marked = null;

    /**
     * Flag to use the JS script `Con.RowMark` which highlights an item on mouse over or when clicking it.
     */
    public bool $rowMark;

    /** Max length of tooltips (descriptions). */
    protected int $toolTipMaxLength;

    /**
     * Constructor to create an instance of this class.
     */
    public function __construct(string $menuId = 'generic_menu_list')
    {
        $this->setRowmark(true);
        $this->setMenuId($menuId);
        $this->setToolTipMaxLength(64);
    }

    public function setTitle(mixed $item, string $title): static
    {
        $this->title[$item] = $title;

        return $this;
    }

    public function setId(mixed $item, int|string $id): static
    {
        $this->id[$item] = $id;

        return $this;
    }

    public function setTooltip(mixed $item, string $tooltip): static
    {
        $this->tooltips[$item] = $tooltip;

        return $this;
    }

    /**
     * Sets the max length for tooltips (description), longer descriptions will be truncated
     * with ellipsis. A value of 0 removes the maximum length constraint.
     *
     * @since CONTENIDO 4.10.2
     */
    public function setToolTipMaxLength(int $toolTipMaxLength = 0): static
    {
        $this->toolTipMaxLength = $toolTipMaxLength;

        return $this;
    }

    public function setRowMark(bool $rowMark): static
    {
        $this->rowMark = $rowMark;

        return $this;
    }

    public function setMenuId(string $menuId = 'generic_menu_list'): static
    {
        $this->menuId = $menuId;

        return $this;
    }

    public function setImage(mixed $item, string $image, int $maxWidth = 0, string $alt = ''): static
    {
        $this->image[$item] = $image;
        $this->imageWidth[$item] = $maxWidth;
        $this->imageAlt[$item] = $alt;
        $this->show[$item] = '';

        return $this;
    }

    public function setLink(mixed $item, ?cHTMLContentElement $link = null): static
    {
        $this->link[$item] = $link;

        return $this;
    }

    public function setActions(mixed $item, mixed $key, string|cHTMLContentElement $action): static
    {
        $this->actions[$item][$key] = $action;

        return $this;
    }

    public function setMarked(mixed $item): static
    {
        $this->marked = $item;

        return $this;
    }

    /**
     * Checks whether the menu has any items.
     */
    public function hasItems(): bool
    {
        return count($this->link) > 0;
    }

    /**
     * @throws cInvalidArgumentException
     */
    public function render(bool $print = true): ?string
    {
        $cfg = cRegistry::getConfig();
        $tpl = new cTemplate();

        $tpl->reset();
        $tpl->set('s', 'MENU_ID', $this->menuId);

        if ($this->hasItems()) {
            foreach ($this->link as $key => $value) {
                $img = '';

                if ($value != NULL) {
                    if (isset($this->image[$key])) {
                        $image = new cHTMLImage($this->image[$key], 'align_middle');
                        $image->setAlt($this->imageAlt[$key]);
                        if ($this->imageWidth[$key] != 0) {
                            $image->setWidth($this->imageWidth[$key]);
                        }
                        $value->setContent($image);
                        $img = $value->render();
                    }

                    $value->setContent($this->title[$key]);
                    $link = $value->render();
                } else {
                    $link = $this->title[$key] ?? '';

                    if (isset($this->image[$key])) {
                        $image = new cHTMLImage($this->image[$key], 'align_middle');
                        $image->setAlt($this->imageAlt[$key]);
                        if ($this->imageWidth[$key] != 0) {
                            $image->setWidth($this->imageWidth[$key]);
                        }
                        $img = $image->render();
                    }
                }

                $tpl->set('d', 'NAME', $link);
                $tpl->set('d', 'ICON', $img);

                $extra = [];
                if (isset($this->id[$key])) {
                    $extra[] = 'data-id="' . $this->id[$key] . '"';
                }

                if ($this->marked === $key) {
                    $extra[] = 'id="marked"';
                }
                if (!empty($this->tooltips[$key])) {
                    $tooltip = $this->tooltips[$key];
                    if ($this->toolTipMaxLength > 0) {
                        if (cString::getStringLength($tooltip) > $this->toolTipMaxLength) {
                            $tooltip = cString::getPartOfString($tooltip, 0, $this->toolTipMaxLength) . '...';
                        }
                    }
                    $extra[] = 'class="tooltip-north row_mark" original-title="' . $tooltip . '"';
                } else {
                    $extra[] = 'class="row_mark"';
                }
                $tpl->set('d', 'EXTRA', implode(' ', $extra));

                $actions = '';
                if (isset($this->actions[$key]) && is_array($this->actions[$key])) {
                    $actions = implode('', $this->actions[$key]);
                }
                if ($actions) {
                    $actions = str_replace('&nbsp;', '', $actions);
                }

                $tpl->set('d', 'ACTIONS', $actions);
                $tpl->next();
            }
        }
        $rendered = $tpl->generate(
            cRegistry::getBackendPath() . $cfg['path']['templates'] . $cfg['templates']['generic_menu'],
            true
        );

        if ($this->rowMark && count($this->link) > 0) {
            $rendered .= "\n" . $this->getRowMouseEventHandlerJs();
        }

        if ($print) {
            echo $rendered;
            return null;
        }

        return $rendered;
    }

    /**
     * Returns JavaScript code to initialize mouse event handler for the table rows.
     */
    protected function getRowMouseEventHandlerJs(): string
    {
        $class = __CLASS__;
        return <<<JS
<!-- $class -->
<script type="text/javascript">
    (function(Con, $) {
        $(function() {
            Con.RowMark.initialize('#$this->menuId .row_mark', 'row', '#marked');
        });
    })(Con, Con.$);
</script>
<!-- /$class -->
JS;
    }
}
