<?php

/**
 * This file contains the record set and database interaction class.
 *
 * @package    Core
 * @subpackage Database
 * @author     Dominik Ziegler
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class contains functions for handling record sets and interaction with database in CONTENIDO.
 *
 * @package    Core
 * @subpackage Database
 */
class cDb extends cDbDriverHandler
{

    /**
     * Query ID resource
     *
     * @var null|resource|mysqli_result
     */
    protected $_queryId = null;

    /**
     * Active record set data.
     */
    protected ?array $_record = [];

    /**
     * Active row count.
     *
     * @var int
     */
    protected int $_row = 0;

    /**
     * Database error number, if available.
     *
     * @var int
     */
    protected int $_errorNumber = 0;

    /**
     * Database error message, if available.
     *
     * @var string
     */
    protected string $_errorMessage = '';

    /**
     * @inheritdoc
     * @return null|resource|mysqli_result
     */
    public function getQueryId()
    {
        return $this->_queryId;
    }

    /**
     * @inheritdoc
     * @param null|resource|mysqli_result $queryId
     */
    public function setQueryId(mixed $queryId): static
    {
        $this->_queryId = $queryId;

        return $this;
    }

    /**
     * @inheritdoc
     * @return null|resource|mysqli
     */
    public function getLinkId()
    {
        return $this->_linkId;
    }

    /**
     * @inheritdoc
     */
    public function setLinkId(mixed $linkId): static
    {
        $this->_linkId = $linkId;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getRecord(): ?array
    {
        return $this->_record;
    }

    /**
     * @inheritdoc
     */
    public function setRecord(?array $record = null): static
    {
        $this->_record = $record;

        return $this;
    }

    /**
     * Return the current row count.
     */
    public function getRow(): int
    {
        return $this->_row;
    }

    /**
     * Sets the current row count.
     * Do not set it manually unless you know what you are doing.
     *
     * @param int $row Current row count
     */
    public function setRow(int $row): static
    {
        $this->_row = $row;

        return $this;
    }

    /**
     * Increments current row count by 1.
     * Do not set it manually unless you know what you are doing.
     */
    public function incrementRow(): static
    {
        $this->_row += 1;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getErrorMessage(): string
    {
        return $this->_errorMessage;
    }

    /**
     * @inheritdoc
     */
    public function setErrorMessage(string $errorMessage): static
    {
        $this->_errorMessage = $errorMessage;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getErrorNumber(): int
    {
        return $this->_errorNumber;
    }

    /**
     * @inheritdoc
     */
    public function setErrorNumber(int $errorNumber): static
    {
        $this->_errorNumber = $errorNumber;

        return $this;
    }

    /**
     * Shorter alias for {@see cRegistry::getDbTableName()}.
     * @since CONTENIDO 4.10.2
     */
    public static function getTableName(string $tableName): string
    {
        return cRegistry::getDbTableName($tableName);
    }

}
