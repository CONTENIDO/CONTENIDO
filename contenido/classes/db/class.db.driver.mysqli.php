<?php

/**
 * This file contains the MySQLi database driver class.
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
 * This class contains functions for database interaction based on MySQLi in
 * CONTENIDO.
 *
 * Configurable via global $cfg['db']['connection'] configuration as follows:
 * <pre>
 * - host (string) Hostname or ip
 * - database (string) Database name
 * - user (string) User name
 * - password (string) User password
 * - options (array) Optional, MySQLi options array
 * - socket (int) Optional, socket
 * - port (int) Optional, port
 * - flags (int) Optional, flags
 * - charset (string) Optional, connection charset
 * see https://www.php.net/manual/en/mysqli.real-connect.php
 * </pre>
 *
 * @package    Core
 * @subpackage Database
 */
class cDbDriverMysqli extends cDbDriverAbstract
{

    /**
     * Mapping of data type numbers to the data type names.
     */
    protected array $_dataTypes = [
        0 => 'decimal',
        1 => 'tinyint',
        2 => 'smallint',
        3 => 'int',
        4 => 'float',
        5 => 'double',
        7 => 'timestamp',
        8 => 'bigint',
        9 => 'mediumint',
        10 => 'date',
        11 => 'time',
        12 => 'datetime',
        13 => 'year',
        252 => 'blob', // text, blob, tinyblob,mediumblob, etc...
        253 => 'string', // varchar and char
        254 => 'enum'
    ];

    /** Whether a database transaction is currently active. */
    private bool $isInTransaction = false;

    /**
     * @inheritdoc
     */
    public function check(): bool
    {
        return extension_loaded('mysqli');
    }

    /**
     * @inheritdoc
     * @return ?mysqli
     * @throws cDbException
     */
    public function connect(): ?mysqli
    {
        $connectConfig = $this->getConnectionConfig();
        if ($connectConfig === null) {
            return null;
        }

        try {
            $dbHandler = mysqli_init();
        } catch (Throwable $e) {
            $message = 'Can not initialize database connection: ' . $e->getMessage();
            $this->_handler->setErrorMessage($message);
            $this->_handler->halt($message);
            return null;
        }
        if (!$dbHandler) {
            $message = 'Can not initialize database connection.';
            $this->_handler->setErrorMessage($message);
            $this->_handler->halt($message);
            return null;
        }

        // set existing option flags
        $options = $this->prepareOptionFlags($connectConfig['options'] ?? []);
        foreach ($options as $optKey => $optVal) {
            $dbHandler->options($optKey, $optVal);
        }

        if (cString::findFirstPos($connectConfig['host'], ':') !== false) {
            $hostData = explode(':', $connectConfig['host']);
            $connectConfig['host'] = $hostData[0];
            if (is_numeric($hostData[1])) {
                $connectConfig['port'] = $hostData[1];
            } else {
                $connectConfig['socket'] = $hostData[1];
            }
        }

        $connectConfig['port'] = $connectConfig['port'] ?? null;
        $connectConfig['socket'] = $connectConfig['socket'] ?? null;
        $connectConfig['flags'] = cSecurity::toInteger($connectConfig['flags'] ?? '0');
        $connectConfig['database'] = $connectConfig['database'] ?? null;

        // Connect to the database
        try {
            $res = $dbHandler->real_connect(
                $connectConfig['host'],
                $connectConfig['user'],
                $connectConfig['password'],
                $connectConfig['database'],
                $connectConfig['port'],
                $connectConfig['socket'],
                $connectConfig['flags']
            );
        } catch (Throwable $e) {
            $message = 'MySQLi connection failed: ' . $e->getMessage();
            $this->_handler->setErrorNumber((int) $e->getCode())
                ->setErrorMessage($message)
                ->halt($message);
            return null;
        }

        // Check if connection could be established
        if (!$res) {
            $errorNumber = (int) $dbHandler->connect_errno;
            $errorMessage = (string) $dbHandler->connect_error;
            $message = 'MySQLi connection failed';
            if ($errorNumber || $errorMessage) {
                $message .= ' (' . ($errorNumber ?: 'unknown') . '): ' . ($errorMessage ?: 'unknown error');
            }
            $this->_handler->setErrorNumber($errorNumber)
                ->setErrorMessage($message)
                ->halt($message);
            return null;
        }

        // Set the connection charset
        if (isset($connectConfig['charset']) && $connectConfig['charset'] != '') {
            if (!$dbHandler->set_charset($connectConfig['charset'])) {
                $errorNumber = (int) $dbHandler->errno;
                $errorMessage = (string) $dbHandler->error;
                $message = 'Could not set database charset to ' . $connectConfig['charset'];
                if ($errorMessage) {
                    $message .= ': ' . $errorMessage;
                }
                $this->_handler->setErrorNumber($errorNumber)
                    ->setErrorMessage($message)
                    ->halt($message);
                return null;
            }
        }

        return $dbHandler;
    }

    /**
     * @inheritdoc
     */
    public function buildInsert(string $tableName, array $fields): string
    {
        $fieldList = '';
        $valueList = '';

        foreach ($fields as $field => $value) {
            $fieldList .= '`' . $field . '`, ';
            if (is_int($value)) {
                $valueList .= $value . ', ';
            } elseif (is_null($value)) {
                $valueList .= 'NULL, ';
            } else {
                $valueList .= "'" . $this->escape($value) . "', ";
            }
        }

        $fieldList = cString::getPartOfString($fieldList, 0, -2);
        $valueList = cString::getPartOfString($valueList, 0, -2);
        return sprintf('INSERT INTO `%s` (%s) VALUES (%s)', $tableName, $fieldList, $valueList);
    }

    /**
     * @inheritdoc
     */
    public function buildUpdate(string $tableName, array $fields, array $whereClauses): string
    {
        $updateList = '';
        $whereList = '';

        foreach ($fields as $field => $value) {
            $updateList .= '`' . $field . '` = ';
            if (is_int($value)) {
                $updateList .= $value . ', ';
            } elseif (is_null($value)) {
                $updateList .= 'NULL, ';
            } else {
                $updateList .= "'" . $this->escape($value) . "', ";
            }
        }

        foreach ($whereClauses as $field => $value) {
            $whereList .= '`' . $field . '`';
            if (is_int($value)) {
                $whereList .= ' = ' . $value . ' AND ';
            } elseif (is_null($value)) {
                $whereList .= ' IS NULL AND ';
            } else {
                $whereList .= " = '" . $this->escape($value) . "' AND ";
            }
        }

        $updateList = cString::getPartOfString($updateList, 0, -2);
        $whereList = cString::getPartOfString($whereList, 0, -5);

        return sprintf(implode(' ', [
            'UPDATE `%s`',
            'SET %s',
            'WHERE %s'
        ]), $tableName, $updateList, $whereList);
    }

    /**
     * @inheritdoc
     */
    public function query(string $statement): bool
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();
        $queryId = mysqli_query($linkId, $statement);

        $this->_handler->setQueryId($queryId);
        $this->_handler->setRow(0);
        $this->_handler->setErrorNumber($this->getErrorNumber());
        $this->_handler->setErrorMessage($this->getErrorMessage());

        return $queryId !== false;
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function beginTransaction(): bool
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        $result = mysqli_begin_transaction($linkId);
        $this->isInTransaction = $result;

        return $result;
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function inTransaction(): bool
    {
        return $this->isInTransaction;
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function commit(): bool
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        $result = mysqli_commit($linkId);
        $this->isInTransaction = !$result;

        return $result;
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function rollBack(): bool
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        $result = mysqli_rollback($linkId);
        if ($result) {
            $this->isInTransaction = false;
        }

        return $result;
    }

    /**
     * @inheritdoc
     */
    public function nextRecord(): bool
    {
        $queryId = $this->_handler->getQueryId();
        $record = mysqli_fetch_array($queryId);

        $this->_handler->setRecord(is_array($record) ? $record : null);
        $this->_handler->incrementRow();
        $this->_handler->setErrorNumber($this->getErrorNumber());
        $this->_handler->setErrorMessage($this->getErrorMessage());

        return is_array($record);
    }

    /**
     * @inheritdoc
     * @return false|null|object|stdClass
     */
    public function getResultObject(?string $className = null)
    {
        $result = null;
        $queryId = $this->_handler->getQueryId();

        if ($queryId) {
            $result = $className === null
                ? mysqli_fetch_object($queryId)
                : mysqli_fetch_object($queryId, $className);
        }

        return $result;
    }

    /**
     * @inheritdoc
     */
    public function affectedRows(): int
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();
        return ($linkId) ? mysqli_affected_rows($linkId) : 0;
    }

    /**
     * @inheritdoc
     */
    public function numRows(): int
    {
        $queryId = $this->_handler->getQueryId();
        return ($queryId) ? mysqli_num_rows($queryId) : 0;
    }

    /**
     * @inheritdoc
     */
    public function numFields(): int
    {
        $queryId = $this->_handler->getQueryId();
        return ($queryId) ? mysqli_num_fields($queryId) : 0;
    }

    /**
     * @inheritdoc
     * @since CONTENIDO 4.10.2
     */
    public function getLastInsertedId(): int|string|null
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        return ($linkId) ? mysqli_insert_id($linkId) : null;
    }

    /**
     * @inheritdoc
     */
    public function free(): void
    {
        if (!is_object($this->_handler->getQueryId())) {
            return;
        }

        mysqli_free_result($this->_handler->getQueryId());
        $this->_handler->setQueryId(null);
    }

    /**
     * @inheritdoc
     */
    public function escape(mixed $string): mixed
    {
        if (is_string($string)) {
            /** @var mysqli $linkId */
            $linkId = $this->_handler->getLinkId();
            return mysqli_real_escape_string($linkId, $string);
        } else {
            return $string;
        }
    }

    /**
     * @inheritdoc
     */
    public function seek(int $pos = 0): int
    {
        $queryId = $this->_handler->getQueryId();

        $status = mysqli_data_seek($queryId, $pos);
        if ($status) {
            $this->_handler->setRow($pos);
        } else {
            return 0;
        }

        return 1;
    }

    /**
     * @inheritdoc
     * @throws cDbException
     */
    public function getMetaData(string $tableName, bool $full = false): array
    {
        $res = [];

        $this->query(sprintf('SELECT * FROM `%s` LIMIT 1', $tableName));

        $id = $this->_handler->getQueryId();
        if (!$id) {
            $this->_handler->halt('Metadata query failed.');
            return [];
        }

        // made this IF due to performance (one if is faster than $count if's)
        $count = mysqli_num_fields($id);
        for ($i = 0; $i < $count; $i++) {
            $fieldInfo = mysqli_fetch_field($id);
            $res[$i]['table'] = $fieldInfo->table;
            $res[$i]['name'] = $fieldInfo->name;
            $res[$i]['type'] = $this->_dataTypes[$fieldInfo->type];
            $res[$i]['len'] = $fieldInfo->max_length;
            $res[$i]['flags'] = $fieldInfo->flags;
            if ($full) {
                $res['meta'][$res[$i]['name']] = $i;
            }
        }
        if ($full) {
            $res['num_fields'] = $count;
        }

        $this->free();

        return $res;
    }

    /**
     * @inheritdoc
     */
    public function getTableNames(): array
    {
        $return = [];

        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        if ($result = mysqli_query($linkId, 'SHOW TABLES')) {
            while ($record = mysqli_fetch_row($result)) {
                $return[] = [
                    'table_name' => $record[0],
                    'tablespace_name' => $this->_dbCfg['connection']['database'],
                    'database' => $this->_dbCfg['connection']['database']
                ];

            }
            mysqli_free_result($result);
        }
        return $return;
    }

    /**
     * @since CONTENIDO 4.10.2
     * @inheritdoc
     */
    public function getTableFieldDataType(string $table, string $field): ?string
    {
        $return = null;

        $sql = "-- cDbDriverMysqli->getTableFieldDataType()
            SELECT
                `DATA_TYPE`
            FROM
                INFORMATION_SCHEMA.COLUMNS
            WHERE
                `TABLE_SCHEMA` = '%s'
            AND
                `TABLE_NAME` = '%s'
            AND
                `COLUMN_NAME` = '%s'
        ";
        $sql = sprintf(
            $sql,
            $this->_dbCfg['connection']['database'],
            $this->_handler->escape($table),
            $this->_handler->escape($field)
        );

        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        if ($result = mysqli_query($linkId, $sql)) {
            if ($record = mysqli_fetch_row($result)) {
                $return = $record[0];
            }
            mysqli_free_result($result);
        }

        return $return;
    }

    /**
     * @inheritdoc
     */
    public function getServerInfo(): ?array
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        if ($linkId) {
            return [
                'description' => $linkId->server_info,
                'version' => $linkId->server_version,
            ];
        }

        return null;
    }

    /**
     * @inheritdoc
     */
    public function getErrorNumber(): int
    {
        /** @var ?mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        return $linkId ? $linkId->errno : @mysqli_connect_errno();
    }

    /**
     * @inheritdoc
     */
    public function getErrorMessage(): string
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();

        return $linkId ? $linkId->error : @mysqli_connect_error();
    }

    /**
     * @inheritdoc
     */
    public function disconnect(): void
    {
        /** @var mysqli $linkId */
        $linkId = $this->_handler->getLinkId();
        $linkId?->close();
    }

    protected function prepareOptionFlags(mixed $options): array
    {
        if (!isset($options) || !is_array($options)) {
            return [];
        }

        foreach ($options as $optKey => $optVal) {
            if ($optKey === MYSQLI_INIT_COMMAND) {
                // Merge multiple entries for initialization commands `["SET a = '1'", "SET a = '2'"]`
                // to one command `"SET a = '1', b = '2'"`.
                if (is_array($optVal)) {
                    $optVal = implode(
                        ', ',
                        array_map(
                            fn($item) => str_replace('SET ', '', rtrim($item, ';')),
                            $optVal)
                    );
                    $optVal = sprintf('SET %s', $optVal);
                }
            }
            $options[$optKey] = $optVal;
        }

        return $options;
    }

}
