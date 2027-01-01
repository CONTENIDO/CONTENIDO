<?php

/**
 * This file contains the generic db item cache class.
 *
 * @package    Core
 * @subpackage GenericDB
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class cItemCache.
 *
 * Implements features to cache entries, usually result sets of Item classes.
 * Contains a list of self instances, where each instance contains cached Items
 * fore one specific table.
 *
 * @package    Core
 * @subpackage GenericDB
 */
class cItemCache
{
    /**
     * @var cItemCache[] List of self instances (cItemCache)
     */
    protected static array $instances = [];

    /** Associative cache array */
    protected array $itemsCache = [];

    /** Table name for current instance */
    protected string $tableName = '';

    /** Max number of items to cache */
    protected int $maxItemsToCache = 10;

    /** Enable caching */
    protected bool $enable = false;

    /**
     * Constructor to create an instance of this class.
     *
     * @param string $tableName Table name
     * @param array $options Options array as follows:
     *         - $options['max_items_to_cache'] = (int) Number of items to cache
     *         - $options['enable'] = (bool) Flag to enable caching
     */
    protected function __construct(string $tableName, array $options = [])
    {
        $this->tableName = $tableName;
        if (isset($options['max_items_to_cache']) && (int)$options['max_items_to_cache'] > 0) {
            $this->maxItemsToCache = (int)$options['max_items_to_cache'];
        }
        if (isset($options['enable']) && is_bool($options['enable'])) {
            $this->enable = $options['enable'];
        }
    }

    /**
     * Prevent cloning
     */
    protected function __clone()
    {
    }

    /**
     * Returns item cache instance, creates it, if not done before.
     * Works as a singleton for one specific table.
     *
     * @param string $tableName Table name
     * @param array $options Options array as follows:
     *         - $options['max_items_to_cache'] = (int) Number of items to cache
     *         - $options['enable'] = (bool) Flag to enable caching
     */
    public static function getInstance(string $tableName, array $options = []): cItemCache
    {
        if (!isset(self::$instances[$tableName])) {
            self::$instances[$tableName] = new self($tableName, $options);
        }
        return self::$instances[$tableName];
    }

    /**
     * Returns items cache list.
     */
    public function getItemsCache(): array
    {
        return $this->itemsCache;
    }

    /**
     * Returns existing entry from cache by its id.
     */
    public function getItem(mixed $id): ?array
    {
        if (!$this->enable) {
            return null;
        }

        return $this->itemsCache[$id] ?? null;
    }

    /**
     * Returns existing entry from cache by matching proper value.
     */
    public function getItemByProperty(mixed $property, mixed $value): ?array
    {
        if (!$this->enable) {
            return null;
        }

        // loop through all cached entries and try to find an entry by its property
        foreach ($this->itemsCache as $aEntry) {
            if (isset($aEntry[$property]) && $aEntry[$property] == $value) {
                return $aEntry;
            }
        }
        return null;
    }

    /**
     * Returns existing entry from cache by matching properties and their values.
     *
     * @param array $properties Associative key value pairs
     */
    public function getItemByProperties(array $properties): ?array
    {
        if (!$this->enable) {
            return null;
        }

        // loop through all cached entries and try to find an entry by its property
        foreach ($this->itemsCache as $aEntry) {
            $mFound = null;
            foreach ($properties as $key => $value) {
                if (isset($aEntry[$key]) && $aEntry[$key] == $value) {
                    if (null === $mFound) {
                        $mFound = true;
                    }
                } else {
                    $mFound = false;
                    break;
                }
            }
            if (true === $mFound) {
                return $aEntry;
            }
        }
        return null;
    }

    /**
     * Adds passed item data to internal cache
     *
     * @param array $data Usually the recordset
     */
    public function addItem(mixed $id, array $data): void
    {
        if (!$this->enable) {
            return;
        }

        if ($this->maxItemsToCache == count($this->itemsCache)) {
            // we have reached the maximum number of cached items, remove first entry
            $keys = array_keys($this->itemsCache);
            $firstEntryKey = array_shift($keys);
            unset($this->itemsCache[$firstEntryKey]);
        }

        // add entry
        $this->itemsCache[$id] = $data;
    }

    /**
     * Removes existing cache entry by its key
     */
    public function removeItem(mixed $id): void
    {
        if (!$this->enable) {
            return;
        }

        // remove entry
        if (isset($this->itemsCache[$id])) {
            unset($this->itemsCache[$id]);
        }
    }

    /**
     * Removes multiple existing cache entries by their keys
     *
     * @param array $ids
     */
    public function removeItems(array $ids): void
    {
        if (!$this->enable) {
            return;
        }

        // remove entries
        foreach ($ids as $id) {
            if (isset($this->itemsCache[$id])) {
                unset($this->itemsCache[$id]);
            }
        }
    }

}
