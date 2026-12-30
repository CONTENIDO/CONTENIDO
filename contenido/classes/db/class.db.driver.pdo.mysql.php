<?php

/**
 * This file contains the PDO MySQL database driver class.
 *
 * @package    Core
 * @subpackage Database
 * @author     Dominik Ziegler
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

use Pdo\Mysql;

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class contains functions for database interaction based on PDO in CONTENIDO.
 *
 * @experimental This class is still in an experimental state, don't use it on a production environment!
 *
 * Configurable via global $cfg['db']['connection'] configuration as follows:
 * <pre>
 * - host (string) Hostname or ip
 * - database (string) Database name
 * - user (string) User name
 * - password (string) User password
 * - charset (string) Optional, connection charset
 * </pre>
 *
 * @package    Core
 * @subpackage Database
 * @since CONTENIDO 4.10.2
 */
class cDbDriverPdoMysql extends cDbDriverAbstract
{
    /**
     * Mapping of common MySQLi options to PDO options.
     */
    private array $optionMapping = [
        MYSQLI_OPT_CONNECT_TIMEOUT => PDO::ATTR_TIMEOUT,
        MYSQLI_INIT_COMMAND => Mysql::ATTR_INIT_COMMAND,
        MYSQLI_OPT_LOCAL_INFILE => Mysql::ATTR_LOCAL_INFILE,
        // Disabled at the moment,  PDO MySQL uses `mysqlnd`, and this build doesn't have this constant!
        //MYSQLI_READ_DEFAULT_FILE => Mysql::ATTR_READ_DEFAULT_FILE,
    ];

    protected ?PDO $pdo = null;

    private array $fetchedRows = [];

    private int $rowCursor = 0;

    private bool $resultExhausted = false;

    /**
     * @inheritdoc
     */
    public function check(): bool
    {
        return class_exists('PDO') && in_array('mysql', PDO::getAvailableDrivers());
    }

    /**
     * @inheritdoc
     * @throws cDbException
     */
    public function connect(): ?PDO
    {
        if (isset($this->_dbCfg['connection'])) {
            $connectConfig = $this->_dbCfg['connection'];
        }

        if (empty($connectConfig) || !isset($connectConfig['host']) || !isset($connectConfig['user']) || !isset($connectConfig['password'])) {
            $this->_handler->halt('Database connection settings incomplete');
            return null;
        }

        $dsn = sprintf('mysql:host=%s', $connectConfig['host']);
        if (isset($connectConfig['database']) && $connectConfig['database'] !== '') {
            $dsn .= sprintf(';dbname=%s', $connectConfig['database']);
        }
        $dsn .= sprintf(';charset=%s', $connectConfig['charset'] ?? 'utf8');

        // Prepare options. PDO can't handle multiple init commands, extract the first init command
        // and use the rest after creating the connection.
        $options = $this->prepareOptionFlags($connectConfig['options'] ?? []);
        if (!empty($options[Mysql::ATTR_INIT_COMMAND]) && is_array($options[Mysql::ATTR_INIT_COMMAND])) {
            $initOption = array_shift($options[Mysql::ATTR_INIT_COMMAND]);
            $execOptions = $options[Mysql::ATTR_INIT_COMMAND];
            $options[Mysql::ATTR_INIT_COMMAND] = $initOption;
        } else {
            $execOptions = [];
        }

        try {
            $this->pdo = new PDO($dsn, $connectConfig['user'], $connectConfig['password'], $options);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            foreach ($execOptions as $execOption) {
                $this->pdo->exec($execOption);
            }
        } catch (PDOException $e) {
            $this->_handler->halt('Connection failed: ' . $e->getMessage());
            return null;
        }

        return $this->pdo;
    }

    /**
     * @inheritdoc
     * @since CONTENIDO 4.11.0-alpha
     */
    public function setCachedConnection(mixed $connection): void
    {
        if (!$connection instanceof PDO) {
            throw new UnexpectedValueException('Cached database connection is not a PDO instance.');
        }

        $this->pdo = $connection;
    }

    /**
     * @inheritdoc
     */
    public function buildInsert(string $tableName, array $fields): string
    {
        $fieldList = implode(', ', array_map(function($field) { return "`$field`"; }, array_keys($fields)));
        $valueList = implode(', ', array_map(function($value) { return is_null($value) ? 'NULL' : "'" . $this->escape($value) . "'"; }, $fields));
        return sprintf('INSERT INTO `%s` (%s) VALUES (%s)', $tableName, $fieldList, $valueList);
    }

    /**
     * @inheritdoc
     */
    public function buildUpdate(string $tableName, array $fields, array $whereClauses): string
    {
        $updateList = implode(', ', array_map(function($field, $value) {
            return "`$field` = " . (is_null($value) ? 'NULL' : "'" . $this->escape($value) . "'");
        }, array_keys($fields), $fields));

        $whereList = implode(' AND ', array_map(function($field, $value) {
            return "`$field` " . (is_null($value) ? 'IS NULL' : "= '" . $this->escape($value) . "'");
        }, array_keys($whereClauses), $whereClauses));

        return sprintf(implode(' ', [
            'UPDATE `%s`',
            'SET %s',
            'WHERE %s'
        ]), $tableName, $updateList, $whereList);
    }

    /**
     * @inheritdoc
     * @return PDOStatement|false
     */
    public function query(string $statement): bool|PDOStatement
    {
        /** @var PDOStatement $queryId */
        $queryId = $this->pdo->query($statement);

        $this->fetchedRows = [];
        $this->rowCursor = 0;
        $this->resultExhausted = false;

        $this->_handler->setQueryId($queryId);
        $this->_handler->setRow(0);
        $this->_handler->setErrorNumber($this->getErrorNumber());
        $this->_handler->setErrorMessage($this->getErrorMessage());

        return $queryId;
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * @inheritDoc
     * @since CONTENIDO 4.10.2
     */
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * @inheritdoc
     */
    public function nextRecord(): bool
    {
        $record = $this->fetchNextRow();

        $this->_handler->setRecord($record);
        $this->_handler->incrementRow();
        $this->_handler->setErrorNumber($this->getErrorNumber());
        $this->_handler->setErrorMessage($this->getErrorMessage());

        return is_array($record);
    }

    /**
     * @inheritdoc
     * @return false|null|object|stdClass|string
     */
    public function getResultObject(?string $className = null)
    {
        if (!$this->_handler->getQueryId()) {
            return null;
        }

        $record = $this->fetchNextRow();
        if (!is_array($record)) {
            return false;
        }

        $reflection = new ReflectionClass($className ?? stdClass::class);
        $result = $reflection->newInstanceWithoutConstructor();
        foreach ($record as $key => $value) {
            if (is_string($key)) {
                $result->$key = $value;
            }
        }

        $constructor = $reflection->getConstructor();
        if ($constructor !== null) {
            $constructor->invoke($result);
        }

        return $result;
    }

    /**
     * @inheritdoc
     */
    public function affectedRows(): int
    {
        return $this->numRows();
    }

    /**
     * @inheritdoc
     */
    public function numRows(): int
    {
        /** @var PDOStatement $queryId */
        $queryId = $this->_handler->getQueryId();
        return ($queryId) ? $queryId->rowCount() : 0;
    }

    /**
     * @inheritdoc
     */
    public function numFields(): int
    {
        /** @var PDOStatement $queryId */
        $queryId = $this->_handler->getQueryId();
        return ($queryId) ? $queryId->columnCount() : 0;
    }

    /**
     * @inheritdoc
     */
    public function getLastInsertedId(): int|string|null
    {
        try {
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            $this->_handler->halt('Connection failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @inheritdoc
     */
    public function free(): void
    {
        /** @var PDOStatement $queryId */
        $queryId = $this->_handler->getQueryId();
        if ($queryId) {
            $queryId->closeCursor();
            $this->_handler->setQueryId(null);
        }

        $this->fetchedRows = [];
        $this->rowCursor = 0;
        $this->resultExhausted = true;
    }

    /**
     * @inheritdoc
     */
    public function escape(mixed $string): mixed
    {
        if (is_string($string)) {
            $quotedString = $this->pdo->quote($string);
            if ($quotedString === false) {
                throw new RuntimeException('Unable to escape SQL string.');
            }

            return substr($quotedString, 1, -1);
        }

        return $string;
    }

    /**
     * @inheritdoc
     */
    public function seek(int $pos = 0): int
    {
        if ($pos < 0) {
            return 0;
        }

        /** @var PDOStatement|null $queryId */
        $queryId = $this->_handler->getQueryId();
        if (!$queryId) {
            return 0;
        }

        while (!array_key_exists($pos, $this->fetchedRows) && !$this->resultExhausted) {
            $record = $queryId->fetch(PDO::FETCH_BOTH);
            if (!is_array($record)) {
                $this->resultExhausted = true;
                break;
            }

            $this->fetchedRows[] = $record;
        }

        if (!array_key_exists($pos, $this->fetchedRows)) {
            return 0;
        }

        $this->rowCursor = $pos;
        $this->_handler->setRow($pos);

        return 1;
    }

    /**
     * Returns the next result row, replaying cached rows after a seek or caching
     * newly fetched rows so the forward-only PDO cursor can be repositioned.
     *
     * @return array|false The next row, or false when the result is exhausted
     * @since CONTENIDO 4.11.0-alpha
     */
    private function fetchNextRow(): array|false
    {
        if (array_key_exists($this->rowCursor, $this->fetchedRows)) {
            return $this->fetchedRows[$this->rowCursor++];
        }

        if ($this->resultExhausted) {
            return false;
        }

        /** @var PDOStatement|null $queryId */
        $queryId = $this->_handler->getQueryId();
        if (!$queryId) {
            return false;
        }

        $record = $queryId->fetch(PDO::FETCH_BOTH);
        if (!is_array($record)) {
            $this->resultExhausted = true;
            return false;
        }

        $this->fetchedRows[$this->rowCursor] = $record;
        $this->rowCursor++;

        return $record;
    }

    /**
     * @inheritdoc
     * @throws cDbException
     */
    public function getMetaData(string $tableName, bool $full = false): array
    {
        $res = [];
        $this->query(sprintf('SELECT * FROM `%s` LIMIT 1', $tableName));

        /** @var PDOStatement $queryId */
        $queryId = $this->_handler->getQueryId();
        if (!$queryId) {
            $this->_handler->halt('Metadata query failed.');
            return [];
        }

        $count = $queryId->columnCount();
        for ($i = 0; $i < $count; $i++) {
            $fieldInfo = $queryId->getColumnMeta($i);
            $res[$i]['table'] = $tableName;
            $res[$i]['name'] = $fieldInfo['name'];
            $res[$i]['type'] = $fieldInfo['native_type'];
            $res[$i]['len'] = $fieldInfo['len'];
            $res[$i]['flags'] = $fieldInfo['flags'];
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

        $result = $this->query('SHOW TABLES');
        while ($record = $result->fetch(PDO::FETCH_NUM)) {
            $return[] = [
                'table_name' => $record[0],
                'tablespace_name' => $this->_dbCfg['connection']['database'],
                'database' => $this->_dbCfg['connection']['database']
            ];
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

        $sql = "
            SELECT
                DATA_TYPE
            FROM
                INFORMATION_SCHEMA.COLUMNS
            WHERE
                TABLE_SCHEMA = :database
                AND TABLE_NAME = :table
                AND COLUMN_NAME = :field
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':database' => $this->_dbCfg['connection']['database'],
            ':table' => $table,
            ':field' => $field
        ]);

        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $return = $row['DATA_TYPE'];
        }

        $stmt->closeCursor();

        return $return;
    }

    /**
     * @inheritdoc
     */
    public function getServerInfo(): ?array
    {
        return [
            'description' => $this->pdo->getAttribute(PDO::ATTR_SERVER_INFO),
            'version' => $this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
        ];
    }

    /**
     * @inheritdoc
     */
    public function getErrorNumber(): int
    {
        return $this->pdo->errorCode();
    }

    /**
     * @inheritdoc
     */
    public function getErrorMessage(): string
    {
        return implode("\n", $this->pdo->errorInfo());
    }

    /**
     * @inheritdoc
     */
    public function disconnect(): void
    {
        $this->pdo = null;
    }

    protected function prepareOptionFlags(mixed $options): array
    {
        if (!is_array($options)) {
            return [];
        }

        $newOptions = [];

        foreach ($options as $optKey => $optVal) {
            $pdoOptKey = $this->optionMapping[$optKey] ?? null;
            if ($pdoOptKey !== null) {
                $newOptions[$pdoOptKey] = $optVal;
            }
        }

        return $newOptions;
    }

}
