<?php

/**
 * This file contains the iterator class.
 *
 * @package    Core
 * @subpackage Util
 * @author     Unknown
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * A class which represents the C/C++/JAVA Iterator support.
 *
 * Iterating items is a mechanism to "step" through a list of defined items. Basically, the iterator
 * is similar to an array, but provides easy functions to step through the list.
 *
 * An instance of an iterator is usually created by a class returning multiple items and automatically
 * filled using the $array parameter of the constructor, and then returned to the caller.
 *
 * The caller receives the iterator object and can step through all items using the "next" method.
 *
 * @package    Core
 * @subpackage Util
 * @todo Should implement the {@see Iterator} interface
 */
class cIterator
{

    /**
     * Holds the items to iterate.
     */
    protected array $array;

    /**
     * Holds the keys of the array which should be iterated
     */
    protected array $keys;

    /**
     * To track the position.
     */
    protected int $position = 0;

    /**
     * Constructor to create an instance of this class.
     *
     * This function initializes the constructor, adds the provided items
     * and moves the iterator to the first element.
     *
     * @param array $array Items to add
     */
    public function __construct(array $array = [])
    {
        $this->array = $array;
        $this->reset();
    }

    /**
     * Resets the iterator to the first element.
     * This function moves the iterator to the first element.
     */
    public function reset(): void
    {
        $this->keys = array_keys($this->array);
        $this->position = 0;
    }

    /**
     * Returns the next item in the iterator.
     * This function returns the item, or false if no items are left.
     *
     * @return mixed|false Item or false if no items are left
     */
    public function next(): mixed
    {
        if (!array_key_exists($this->position, $this->keys)) {
            return false;
        }

        $key = $this->keys[$this->position++];
        return $this->array[$key] ?? false;
    }

    /**
     * Returns the number of items in the iterator.
     */
    public function count(): int
    {
        return count($this->array);
    }
}
