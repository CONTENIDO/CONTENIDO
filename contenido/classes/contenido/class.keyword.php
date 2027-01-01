<?php

/**
 * This file contains the keyword collection and item class.
 *
 * @package    Core
 * @subpackage GenericDB_Model
 * @author     Frederic Schneider
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Keyword collection
 *
 * @package    Core
 * @subpackage GenericDB_Model
 * @extends ItemCollection<cApiKeyword>
 */
class cApiKeywordCollection extends ItemCollection
{
    /**
     * Constructor to create an instance of this class.
     *
     * @throws cInvalidArgumentException
     */
    public function __construct()
    {
        parent::__construct(cDb::getTableName('keywords'), 'idkeyword');
        $this->_setItemClass('cApiKeyword');
    }

    /**
     * @param string $keyword
     * @param string $exp [optional]
     * @param string $auto
     * @param string $self [optional]
     * @param int $languageId
     * @return cApiKeyword
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function create($keyword, $exp = '', $auto = null, $self = '', $languageId = null)
    {
        if ($auto === null || $languageId === null) {
            throw new cInvalidArgumentException('The auto and languageId arguments are required.');
        }

        $item = $this->createNewItem();

        $item->set('keyword', $keyword);
        $item->set('exp', $exp);
        $item->set('auto', $auto);
        $item->set('self', $self);
        $item->set('idlang', $languageId);

        $item->store();

        return $item;
    }

}

/**
 * Keyword item
 *
 * @package    Core
 * @subpackage GenericDB_Model
 */
class cApiKeyword extends Item
{
    /**
     * Constructor to create an instance of this class.
     *
     * @param mixed $id The ID of item to load
     * @throws cDbException|cException
     */
    public function __construct($id = false)
    {
        parent::__construct(cDb::getTableName('keywords'), 'idkeyword');
        $this->setFilters(['addslashes'], ['stripslashes']);
        if ($id !== false) {
            $this->loadByPrimaryKey($id);
        }
    }

    /**
     * User-defined setter for keyword fields.
     *
     * @inheritDoc
     */
    public function setField($name, $value, $safe = true)
    {
        switch ($name) {
            case 'idlang':
                $value = cSecurity::toInteger($value);
                break;
        }

        return parent::setField($name, $value, $safe);
    }

}
