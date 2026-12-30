<?php

/**
 * This file contains the cHTMLSelectElement class.
 *
 * @package    Core
 * @subpackage GUI_HTML
 * @author     Simon Sprankel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * cHTMLSelectElement class represents a select element.
 *
 * @package    Core
 * @subpackage GUI_HTML
 */
class cHTMLSelectElement extends cHTMLFormElement
{

    /**
     * All cHTMLOptionElements
     *
     * @var cHTMLOptionElement[]
     */
    protected array $_options = [];

    /**
     * Constructor to create an instance of this class.
     *
     * Creates an HTML select field (aka "DropDown").
     *
     * @param string $name Name of the element
     * @param string $width [optional] CSS width of the select element, used to set it in the style attribute
     * @param string $id [optional] ID of the element
     * @param bool $disabled [optional] Item disabled flag (non-empty to set disabled)
     * @param ?int $tabindex [optional] Tab index for form elements
     * @param string $accessKey [optional] Key to access the field
     * @param string $class [optional] The class of this element
     */
    public function __construct(
        $name,
        $width = '',
        $id = '',
        $disabled = false,
        $tabindex = null,
        $accessKey = '',
        $class = ''
    )
    {
        parent::__construct($name, $id, $disabled, $tabindex, $accessKey, $class);
        $this->_tag = 'select';
        $this->_contentlessTag = false;

        if ($width != '') {
            $this->appendStyleDefinition('width', $width);
        }
    }

    /**
     * Automatically creates and fills cHTMLOptionElements
     *
     * Array format:
     * $stuff = [
     *     ['value', 'title'],
     *     ['value', 'title'],
     * ];
     *
     * or regular key => value arrays:
     * $stuff = [
     *     'value' => 'title',
     *     'value' => 'title'
     * ];
     *
     * @param array $stuff Array with all items
     */
    public function autoFill(array $stuff): self
    {
        foreach ($stuff as $key => $row) {
            if (is_array($row)) {
                $option = new cHTMLOptionElement($row[1], $row[0]);
                $this->addOptionElement($row[0], $option);
            } else {
                $option = new cHTMLOptionElement($row, $key);
                $this->addOptionElement($key, $option);
            }
        }

        return $this;
    }

    /**
     * Adds an cHTMLOptionElement to the number of choices at the specified position.
     *
     * @param string|int $index Index of the element
     * @param cHTMLOptionElement $element Filled cHTMLOptionElement to add
     */
    public function addOptionElement($index, cHTMLOptionElement $element): self
    {
        $this->_options[$index] = $element;

        return $this;
    }

    /**
     * Appends a cHTMLOptionElement to the number of choices.
     *
     * @param cHTMLOptionElement $element Filled cHTMLOptionElement to add
     */
    public function appendOptionElement(cHTMLOptionElement $element): self
    {
        $this->_options[] = $element;

        return $this;
    }

    /**
     * Defines that this select element is a multiselect element.
     */
    public function setMultiselect(): self
    {
        $name = $this->getAttribute('name');
        $strLength = cString::getStringLength($name);
        if (cString::getPartOfString($name, $strLength - 2, $strLength) !== '[]') {
            $this->updateAttribute('name', $name . '[]');
        }

        return $this->updateAttribute('multiple', 'multiple');
    }

    /**
     * Defines the size of this select element.
     *
     * @param int $size
     */
    public function setSize($size): self
    {
        return $this->updateAttribute('size', $size);
    }

    /**
     * Sets a specific cHTMLOptionElement to the selected state.
     *
     * @param array|string|int $lvalue Specifies the "value" of the cHTMLOptionElement to set
     */
    public function setDefault($lvalue): self
    {
        if (is_array($lvalue)) {
            foreach ($this->_options as $key => $value) {
                if (in_array($value->getAttribute('value'), $lvalue)) {
                    $value->setSelected(true);
                    $this->_options[$key] = $value;
                } else {
                    $value->setSelected(false);
                    $this->_options[$key] = $value;
                }
            }
        } else {
            foreach ($this->_options as $key => $value) {
                if (strcmp($value->getAttribute('value'), $lvalue) === 0) {
                    $value->setSelected(true);
                    $this->_options[$key] = $value;
                } else {
                    $value->setSelected(false);
                    $this->_options[$key] = $value;
                }
            }
        }

        return $this;
    }

    /**
     * Search for the selected elements
     *
     * @return string|bool "lvalue" or false
     */
    public function getDefault()
    {
        foreach ($this->_options as $key => $value) {
            if ($value->isSelected()) {
                return $key;
            }
        }
        return false;
    }

    /**
     * Sets specified elements as selected (and all others as unselected)
     *
     * @param array $elements Array with "values" of the cHTMLOptionElement to set
     */
    public function setSelected(array $elements): self
    {
        foreach ($this->_options as $key => $option) {
            $selected = in_array($option->getAttribute('value'), $elements);
            $option->setSelected($selected);
            $this->_options[$key] = $option;
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function toHtml(): string
    {
        $this->_setContent($this->_options);

        return parent::toHtml();
    }

}
