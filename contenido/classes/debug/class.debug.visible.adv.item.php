<?php

/**
 * This file contains the visible adv debug item class.
 * Moved from:
 * class.debug.visible.adv.php
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Debug
 * @author     Rudi Bieller
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * An object representing one Debug item of a Debug_VisibleBlock.
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugVisibleAdvItem
{
    private mixed $value = null;

    private string $description = '';

    /**
     * Get value of item.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }

    /**
     * Set value of item.
     */
    public function setValue(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    /**
     * Get name/description of item.
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Set name/description of item.
     */
    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

}
