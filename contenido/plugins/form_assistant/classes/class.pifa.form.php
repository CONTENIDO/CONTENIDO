<?php

/**
 * This file contains the PifaFormCollection & PifaForm class.
 *
 * @package    Plugin
 * @subpackage FormAssistant
 * @author     Marcus Gnaß <marcus.gnass@4fb.de>
 * @copyright  four for business AG
 * @link       https://www.4fb.de
 */

// assert CONTENIDO framework
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * PIFA form item collection class.
 * It's a kind of model.
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 * @extends ItemCollection<PifaForm>
 */
class PifaFormCollection extends ItemCollection
{

    use cItemCollectionIdsByClientIdAndLanguageIdTrait;

    /**
     * Client id foreign key field name
     * @since CONTENIDO 4.10.2
     */
    private string $fkClientIdName = 'idclient';

    /**
     * Language id foreign key field name
     * @since CONTENIDO 4.10.2
     */
    private string $fkLanguageIdName = 'idlang';

    /**
     * Create an instance.
     *
     * @param mixed $where clause to be used to load items or false
     *
     * @throws cDbException|cInvalidArgumentException
     */
    public function __construct($where = false)
    {
        parent::__construct(cDb::getTableName('pifa_form'), 'idform');
        $this->_setItemClass('PifaForm');
        if (false !== $where) {
            $this->select($where);
        }
    }

    /**
     * Get forms according to given params.
     *
     * @throws cDbException
     */
    private static function getBy(int $clientId, int $languageId): ?PifaFormCollection
    {
        // conditions to be used for reading items
        $conditions = [];

        // consider $clientId
        if ($clientId > 0) {
            $conditions[] = '`idclient` = ' . $clientId;
        }

        // consider $languageId
        if ($languageId > 0) {
            $conditions[] = '`idlang` = ' . $languageId;
        }

        // get items
        $forms = new PifaFormCollection();
        $result = $forms->select(implode(' AND ', $conditions));

        // throw exception if forms could not be read
        // It's not a good idea to throw an exception in this case,
        // because this would lead to an error message if no forms
        // were created yet.
        // if (false === $result) {
        // throw new PifaException('forms could not be read');
        // }
        // better return false in this case
        return $result ? $forms : null;
    }

    /**
     * Get forms of given client in any language.
     *
     * @throws PifaException if forms could not be read
     * @throws cDbException
     */
    public static function getByClient(int $clientId): ?PifaFormCollection
    {
        if ($clientId <= 0) {
            throw new PifaException(Pifa::i18n('MISSING_CLIENT'));
        }

        return self::getBy($clientId, 0);
    }

    /**
     * Get forms of any client in given language.
     *
     * @throws PifaException if forms could not be read
     * @throws cDbException
     */
    public static function getByLang(int $languageId): ?PifaFormCollection
    {
        if ($languageId <= 0) {
            throw new PifaException(Pifa::i18n('MISSING_LANG'));
        }

        return self::getBy(0, $languageId);
    }

    /**
     * Get forms of given client in given language.
     *
     * @throws PifaException if forms could not be read
     * @throws cDbException
     */
    public static function getByClientAndLang(int $clientId, int $languageId): ?PifaFormCollection
    {
        if ($clientId <= 0) {
            throw new PifaException(Pifa::i18n('MISSING_CLIENT'));
        }
        if ($languageId <= 0) {
            throw new PifaException(Pifa::i18n('MISSING_LANG'));
        }

        return self::getBy($clientId, $languageId);
    }

}

/**
 * PIFA form item class.
 * It's a kind of model.
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
class PifaForm extends Item
{
    /**
     * Aggregated collection of this form fields
     */
    private ?array $fields = null;

    /**
     * Array of errors with field names as keys and error messages as values
     */
    private array $errors = [];

    private ?int $lastInsertedId = null;

    /**
     * Create an instance.
     *
     * @param mixed $id ID of item to be loaded or false
     * @throws cDbException|cException
     */
    public function __construct($id = false)
    {
        parent::__construct(cDb::getTableName('pifa_form'), 'idform');
        $this->setFilters();
        if (false !== $id) {
            $this->loadByPrimaryKey($id);
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function setErrors(array $errors): void
    {
        $this->errors = $errors;
    }

    /**
     * Read this forms fields from database and aggregate them.
     */
    public function loadFields(): void
    {
        $col = new PifaFieldCollection();
        $col->setWhere('PifaFieldCollection.idform', $this->get('idform'));
        $col->setOrder('PifaFieldCollection.field_rank');
        $col->query();
        $this->fields = [];
        while ($pifaField = $col->next()) {
            $this->fields[] = clone $pifaField;
        }
    }

    /**
     * Returns aggregated list of PIFA fields.
     * If no fields are aggregated, this forms fields are read from database and
     * aggregated.
     *
     * @return PifaField[]
     */
    public function getFields(): array
    {
        if ($this->fields === null) {
            $this->loadFields();
        }

        return $this->fields;
    }

    public function getLastInsertedId(): ?int
    {
        return $this->lastInsertedId;
    }

    public function setLastInsertedId(?int $lastInsertedId = null): void
    {
        $this->lastInsertedId = $lastInsertedId;
    }

    /**
     * Returns an array containing current values of all fields of this form
     * where the fields column name is used as key.
     */
    public function getValues(): array
    {
        $values = [];
        foreach ($this->getFields() as $pifaField) {
            // Omit fields which are not stored in database
            try {
                $isStored = $pifaField->getDbDataType() !== null;
            } catch (PifaException $e) {
                cLogError($e->getMessage());
                $isStored = false;
            }
            if (!$isStored) {
                continue;
            }
            $values[$pifaField->get('column_name')] = $pifaField->getValue();
        }

        return $values;
    }

    /**
     * Sets values for this form fields.
     *
     * The given data array is searched for keys corresponding to this form
     * field names. Other values are omitted. This method is meant to be called
     * with the $_GET or $_POST superglobal variables. Validation is performed
     * according to the specifications defined for each form field.
     *
     * @param bool $clear if missing values should be interpreted as null
     */
    public function setValues(?array $values = null, bool $clear = false): void
    {
        if ($values === null) {
            return;
        }

        foreach ($this->getFields() as $pifaField) {
            $columnName = $pifaField->get('column_name');
            if (array_key_exists($columnName, $values)) {
                $value = $values[$columnName];
                $pifaField->setValue($value);
            } elseif (true === $clear) {
                $pifaField->setValue(null);
            }
        }
    }

    /**
     * Returns an array containing uploaded files of all fields of this form
     * where the fields column name is used as key.
     */
    public function getFiles(): array
    {
        $files = [];
        foreach ($this->getFields() as $pifaField) {
            // omit fields that are not an INPUTFILE
            if (PifaField::INPUTFILE !== cSecurity::toInteger($pifaField->get('field_type'))) {
                continue;
            }
            $files[$pifaField->get('column_name')] = $pifaField->getFile();
        }

        return $files;
    }

    /**
     * Sets uploaded file(s) for appropriate form fields.
     *
     * @param ?array $files super global files array
     */
    public function setFiles(?array $files = null): void
    {
        if ($files === null) {
            return;
        }

        foreach ($this->getFields() as $pifaField) {
            // omit fields that are not an INPUTFILE
            if (PifaField::INPUTFILE !== cSecurity::toInteger($pifaField->get('field_type'))) {
                continue;
            }
            $columnName = $pifaField->get('column_name');
            if (array_key_exists($columnName, $files)) {
                $file = $files[$columnName];
                $pifaField->setFile($file);
                // store original name of uploaded file as value!
                $pifaField->setValue($file['name']);
            }
        }
    }

    /**
     * Sets form values from send form (depending on method).
     */
    public function fromForm(): void
    {
        // get data from source depending on method
        switch (cString::toUpperCase($this->get('method'))) {
            case 'GET':
                $this->setValues($_GET);
                break;
            case 'POST':
                $this->setValues($_POST);
                if (isset($_FILES)) {
                    $this->setFiles($_FILES);
                }
                break;
        }
    }

    /**
     * Returns HTML for this form that should be displayed in frontend.
     *
     * @param ?array $opt to determine form attributes
     * @throws PifaException
     */
    public function toHtml(?array $opt = null): ?string
    {
        // get form attribute values
        $opt = array_merge([
            // or whatever
            'name' => 'pifa-form',
            'action' => 'main.php',
            'method' => $this->get('method'),
            'class' => 'pifa-form jqtransform'
        ], $opt);
        $idform = $this->get('idform');
        $headline = '';
        if (isset($opt['headline']) && cString::getStringLength($opt['headline']) > 0) {
            $headline = '<h1 class="pifa-headline">' . $opt['headline'] . '</h1>';
        }

        // build form
        $htmlForm = new cHTMLForm($opt['name'], $opt['action'], $opt['method'], $opt['class']);

        // set ID (workaround: remove ID first!)
        $htmlForm->removeAttribute('id')->setID('pifa-form-' . $idform);

        // add hidden input field with idform in order to be able to distinguish
        // several forms on a single page when one of them is submitted
        $htmlForm->appendContent("<input type=\"hidden\" name=\"idform\" value=\"$idform\">");

        // add fields
        foreach ($this->getFields() as $pifaField) {
            // enable file upload
            if (PifaField::INPUTFILE === cSecurity::toInteger($pifaField->get('field_type'))) {
                $htmlForm->setAttribute('enctype', 'multipart/form-data');
            }
            $errors = $this->getErrors();
            $htmlField = $pifaField->toHtml($errors);
            if (null !== $htmlField) {
                $htmlForm->appendContent($htmlField);
            }
        }
        $htmlForm->appendContent("\n");

        return $headline . $htmlForm->render();
    }

    /**
     * Loops all fields and checks their value for being obligatory
     * and conforming to the fields rule.
     *
     * @throws PifaValidationException if at least one field was invalid
     */
    public function validate(): void
    {
        // validate all fields
        $errors = [];
        foreach ($this->getFields() as $pifaField) {
            try {
                $pifaField->validate();
            } catch (PifaValidationException $e) {
                // $errors = array_merge($errors, $e->getErrors());
                foreach ($e->getErrors() as $idfield => $error) {
                    $errors[$idfield] = $error;
                }
            }
        }

        // if some fields were invalid
        if (0 < count($errors)) {
            // throw a single PifaValidationException with infos for all invalid
            // fields
            throw new PifaValidationException($errors);
        }
    }

    /**
     * Stores the loaded and modified item to the database.
     *
     * In contrast to its parent method this store() method returns true even if
     * there were no modified values and thus no statement was executed. This
     * helps in handling database errors.
     *
     * @inheritDoc
     */
    public function store()
    {
        if (is_null($this->modifiedValues)) {
            return true;
        } else {
            return parent::store();
        }
    }

    /**
     * Stores values of each field of this form in defined data table.
     * For fields of type INPUT_FILE the uploaded file is stored in the
     * FileSystem (in $cfg['path']['contenido_cache'] . 'form_assistant/').
     *
     * @throws PifaDatabaseException if values could not be stored
     * @throws PifaException
     * @throws cDbException
     */
    public function storeData(): void
    {
        $cfg = cRegistry::getConfig();

        // get values for all defined fields
        $values = $this->getValues();

        // make arrays of values storable
        foreach ($values as $column => $value) {
            if (is_array($value)) {
                $values[$column] = implode(',', $value);
            }
        }

        // get DB
        $db = cRegistry::getDb();

        // build insert statement
        $sql = $db->buildInsert($this->get('data_table'), $values);

        if ($db->connect() === null) {
            $msg = Pifa::i18n('DATABASE_CONNECT_ERROR');
            throw new PifaDatabaseException($msg);
        }
        if (cString::getStringLength(trim($sql)) === 0) {
            $msg = Pifa::i18n('SQL_BUILD_ERROR');
            throw new PifaDatabaseException($msg);
        }

        // insert new row
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('VALUE_STORE_ERROR');
            throw new PifaDatabaseException($msg);
        }

        // get last insert id
        $lastInsertedId = $db->getLastInsertedId();

        $this->setLastInsertedId($lastInsertedId);

        // store files
        foreach ($this->getFiles() as $column => $file) {
            if (!is_array($file)) {
                continue;
            }
            $tmpName = $file['tmp_name'];
            // if no file was submitted tmp_name is an empty string
            if (cString::getStringLength($tmpName) === 0) {
                continue;
            }
            $destPath = $cfg['path']['contenido_cache'] . 'form_assistant/';
            // CON-1566 create folder (create() checks if it exists!)
            if (!cDirHandler::create($destPath)) {
                $msg = Pifa::i18n('FOLDER_CREATE_ERROR');
                throw new PifaException($msg);
            }
            $destName = $this->get('data_table') . '_' . $lastInsertedId . '_' . $column;
            $destName = preg_replace('/[^a-z0-9_]+/i', '_', $destName);
            if (!move_uploaded_file($tmpName, $destPath . $destName)) {
                $msg = Pifa::i18n('FILE_STORE_ERROR');
                throw new PifaException($msg);
            }
        }
    }

    /**
     * @param array $opt
     *
     * @throws PifaException
     * @throws PifaMailException
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function toMailRecipient(array $opt): void
    {
        if (cString::getStringLength(trim($opt['from'])) === 0) {
            $msg = Pifa::i18n('MISSING_SENDER_ADDRESS');
            throw new PifaMailException($msg);
        }
        if (cString::getStringLength(trim($opt['fromName'])) === 0) {
            $msg = Pifa::i18n('MISSING_SENDER_NAME');
            throw new PifaMailException($msg);
        }
        if (cString::getStringLength(trim($opt['to'])) === 0) {
            $msg = Pifa::i18n('MISSING_RECIPIENT_ADDRESS');
            throw new PifaMailException($msg);
        }
        if (cString::getStringLength(trim($opt['subject'])) === 0) {
            $msg = Pifa::i18n('MISSING_SUBJECT');
            throw new PifaMailException($msg);
        }
        if (cString::getStringLength(trim($opt['body'])) === 0) {
            $msg = Pifa::i18n('MISSING_EMAIL_BODY');
            throw new PifaMailException($msg);
        }

        // cMailer
        $mailer = new cMailer();

        try {
            // add attachments by names
            if (array_key_exists('attachmentNames', $opt) && is_array($opt['attachmentNames'])) {
                foreach ($opt['attachmentNames'] as $path) {
                    if (file_exists($path)) {
                        $mailer->addAttachment($path);
                    }
                }
            }

            // add attachments by string
            if (array_key_exists('attachmentStrings', $opt) && is_array($opt['attachmentStrings'])) {
                foreach ($opt['attachmentStrings'] as $filename => $string) {
                    $mailer->addDynamicAttachment($string, $filename, 'text/csv');
                }
            }
        } catch (Exception $exception) {
            throw new PifaException($exception->getMessage());
        }

        // send mail
        $to = explode(',', $opt['to']);
        $result = $mailer->sendMail(
            [$opt['from'] => $opt['fromName']],
            array_combine($to, $to),
            $opt['subject'],
            $opt['body'],
            null,
            null,
            array_key_exists('replyTo', $opt) && !empty($opt['replyTo']) ? $opt['replyTo'] : null
        );

        if ($result === null) {
            throw new PifaMailException(mi18n("PIFA_MAIL_ERROR_SUFFIX"));
        }
    }

    /**
     * Returns an array containing this forms stored data.
     *
     * @throws PifaException
     * @throws cDbException
     */
    public function getData(): array
    {
        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }

        $db = cRegistry::getDb();

        // get table name and check if it exists
        $tableName = $this->get('data_table');
        if (!$this->existsTable((string) $tableName)) {
            $msg = Pifa::i18n('MISSING_TABLE_ERROR');
            throw new PifaException($msg);
        }

        // build SQL
        $sql = "-- PifaForm->getData()
            SELECT
                *
            FROM
                `$tableName`
            ;";

        try {
            $result = $db->query($sql);
        } catch (cDbException $e) {
            cLogError($e->getMessage());
            $result = false;
        }

        if (false === $result) {
            return [];
        }

        if (0 === $db->numRows()) {
            return [];
        }

        try {
            $data = [];
            while ($db->nextRecord()) {
                $data[] = $db->toArray();
            }
        } catch (cDbException $e) {
            cLogError($e->getMessage());
            $data = [];
        }

        return $data;
    }

    /**
     * Echoes a CSV file containing all of this forms stored data.
     * That for proper headers are sent, that add the created file as attachment
     * for easier download.
     *
     * @throws PifaException if table does not exist
     * @throws cDbException
     */
    public function getDataAsCsv(): string
    {
        return $this->getCsvFromRemoteDatabaseServer();
    }

    /**
     * @throws PifaException if table does not exist
     * @throws cDbException
     * @todo use fputcsv()
     */
    private function getCsvFromRemoteDatabaseServer(): string
    {
        // Build column names in correct order
        $columns = ['id'];

        // append the records timestamp if defined for form
        if (cSecurity::toBoolean($this->get('with_timestamp'))) {
            $columns[] = 'pifa_timestamp';
        }
        foreach ($this->getFields() as $pifaField) {
            // CON-2169 filter empty values
            if (cString::getStringLength(trim($pifaField->get('column_name'))) > 0) {
                $columns[] = $pifaField->get('column_name');
            }
        }

        $out = '';

        // add header row
        foreach ($columns as $index => $columnName) {
            if (0 < $index) {
                $out .= ';';
            }
            $out .= $columnName;
        }

        // add data rows
        foreach ($this->getData() as $row) {
            // replace \n & \r by it's literal representation
            $row = array_map(function ($value) {
                $value = str_replace("\n", '\n', $value);
                $value = str_replace("\r", '\r', $value);
                return "\"$value\"";
            }, $row);
            // append value
            foreach ($columns as $index => $columnName) {
                $out .= 0 === $index ? "\n" : ';';
                $out .= $row[$columnName];
            }
        }

        return $out;
    }

    /**
     * This method returns the current data as CSV file.
     * This file usually contains two rows, one header and one value line.
     * If $oneRowPerField is set to true the CSV-file is mirrored so that each
     * line contains the fields header and then its value.
     * An assoc array of $additionalFields can be given which will be appended
     * to the current values of this form.
     * (CON-1648)The CSV is created using a temporary file in the systems (not
     * CONTENIDOs) TEMP folder.
     */
    public function getCsv(bool $oneRowPerField = false, ?array $additionalFields = null): string
    {
        // get values to be converted into CSV
        $data = $this->getValues();

        // add additional fields if given
        if (null !== $additionalFields) {
            $data = array_merge($data, $additionalFields);
        }

        // convert array values to CSV values
        $data = array_map(function ($in) {
            return implode(',', $in);
        }, $data);

        // optionally rearrange/mirror array
        if (!$oneRowPerField) {
            $data = [
                array_keys($data),
                array_values($data)
            ];
        }

        $csv = '';
        // write all lines of data as CSV into tmp file
        $total = 0;
        $length = 0;
        if (false !== $tmpFile = tmpfile()) {
            foreach ($data as $line) {
                $length = fputcsv($tmpFile, $line, ';', '"', '\\');
                if ($length !== false) {
                    $total += $length;
                }
            }
        }
        // read CSV from tmp file and delete it
        if (0 < $total) {
            $csv = (string) fread($tmpFile, $length);
            fclose($tmpFile);
        }

        return $csv;
    }

    /**
     * @throws PifaException if existence of table could not be determined
     * @throws cDbException
     * @see https://www.electrictoolbox.com/check-if-mysql-table-exists/
     */
    public function existsTable(string $tableName, bool $bySchema = false): bool
    {
        $cfg = cRegistry::getConfig();

        // prepare statement
        if ($bySchema) {
            // using the information schema
            $sql = sprintf(
                "-- PifaForm->existsTable()
                SELECT * FROM `information_schema.tables` WHERE table_schema = '%s' AND table_name = '%s';",
                $cfg['db']['connection']['database'],
                $tableName
            );
        } else {
            // using show tables
            $sql = sprintf("-- PifaForm->existsTable()
                SHOW TABLES LIKE '%s';", $tableName);
        }

        // check table
        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('TABLE_CHECK_ERROR');
            $msg = sprintf($msg, $db->getErrorMessage());
            throw new PifaException($msg);
        }

        return $db->numRows() !== 0;
    }

    /**
     * Create data table for form if it does not already exist.
     * If there are any fields defined for this form, their columns will be
     * created too! N.b. these fields don't have to be aggregated yet. They will
     * be read from database if this form does not aggregate them yet.
     *
     * @param bool $withTimestamp if table should include column for timestamp
     *
     * @throws PifaException if table could not be created
     * @throws cDbException
     */
    public function createTable(bool $withTimestamp): void
    {
        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }

        // get & check table name
        $tableName = $this->get('data_table');
        if ($this->existsTable((string) $tableName)) {
            $msg = Pifa::i18n('TABLE_EXISTS_ERROR');
            $msg = sprintf($msg, $tableName);
            throw new PifaException($msg);
        }

        // prepare column definitions
        $createDefinitions = [];
        $createDefinitions[] = "id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY COMMENT 'primary key'";
        if ($withTimestamp) {
            $createDefinitions[] = "pifa_timestamp TIMESTAMP NOT NULL COMMENT 'automatic PIFA timestamp'";
        }

        // read fields from DB if none are found!
        foreach ($this->getFields() as $pifaField) {
            $columnName = $pifaField->get('column_name');
            // skip fields w/o column
            if (0 === cString::getStringLength(trim($columnName))) {
                continue;
            }
            $dataType = $pifaField->getDbDataType();
            $createDefinitions[] = "`$columnName` $dataType";
        }
        $createDefinitions = join(',', $createDefinitions);

        // prepare statement
        $sql = sprintf("-- PifaForm->createTable()
            CREATE TABLE `%s` (%s)
            ENGINE=!ENGINE!
            DEFAULT CHARSET=!CHARSET!;",
            $tableName,
            $createDefinitions
        );

        // parse template
        $sqlTemplate = new cSqlTemplate();
        $sql = $sqlTemplate->parse($sql);

        // create table
        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('TABLE_CREATE_ERROR');
            throw new PifaException($msg);
        }
    }

    /**
     * Alter data table.
     * Renames data table if name has changed and adds or drops column for
     * timestamp if setting has changed.
     *
     * HINT: passing the old values is correct!
     * The new values have already been stored inside the pifaForm object!
     *
     * @throws PifaException if form is not loaded
     * @throws cDbException
     */
    public function alterTable(string $oldTableName, bool $oldWithTimestamp): void
    {
        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }

        // get & check table name
        $tableName = $this->get('data_table');

        // rename data table if name has changed
        if ($oldTableName !== $tableName) {
            if ($this->existsTable((string) $tableName)) {
                $this->set('data_table', $oldTableName);
            } else {
                $sql = "-- PifaForm->alterTable()
                    RENAME TABLE `$oldTableName` TO `$tableName`;";
                cRegistry::getDb()->query($sql);
            }
        }

        // adds or drop column for timestamp if setting has changed.
        $withTimestamp = $this->get('with_timestamp');
        if ($oldWithTimestamp != $withTimestamp) {
            if ($withTimestamp) {
                $sql = "-- PifaForm->alterTable()
                    ALTER TABLE `$tableName` ADD `pifa_timestamp` TIMESTAMP NOT NULL
                    COMMENT 'automatic PIFA timestamp' AFTER id ;";
            } else {
                $sql = "-- PifaForm->alterTable()
                    ALTER TABLE `$tableName` DROP `pifa_timestamp` ;";
            }
            cRegistry::getDb()->query($sql);
        }
    }

    /**
     * @throws PifaException if field is not loaded
     * @throws cDbException
     */
    public function storeColumn(PifaField $pifaField, string $oldColumnName): void
    {
        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }
        if (!$pifaField->isLoaded()) {
            $msg = Pifa::i18n('FIELD_LOAD_ERROR');
            throw new PifaException($msg);
        }

        $columnName = (string) $pifaField->get('column_name');
        $dataType = $pifaField->getDbDataType();

        if (cString::getStringLength(trim($oldColumnName)) === 0) {
            if (cString::getStringLength(trim($columnName)) > 0) {
                $this->addColumn($columnName, $dataType);
            }
        } elseif (cString::getStringLength(trim($columnName)) === 0) {
            $this->dropColumn($oldColumnName);
        } else {
            $this->changeColumn($columnName, $dataType, $oldColumnName);
        }
    }

    /**
     * Rename column if name has changed
     *
     * @throws PifaException if column could not be changed
     * @throws cDbException
     */
    public function changeColumn(string $columnName, ?string $dataType, string $oldColumnName): void
    {
        $tableName = $this->get('data_table');

        if ($oldColumnName === $columnName) {
            return;
        }
        if ($this->existsColumn($columnName)) {
            $msg = Pifa::i18n('COLUMN_EXISTS_ERROR');
            $msg = sprintf($msg, $columnName);
            throw new PifaException($msg);
        }
        if (null === $dataType) {
            return;
        }

        $sql = "-- PifaForm->changeColumn()
            ALTER TABLE `$tableName` CHANGE `$oldColumnName` `$columnName` $dataType;";

        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('COLUMN_ALTER_ERROR');
            throw new PifaException($msg);
        }
    }

    /**
     * Adds a column for the current field to the table of the current form.
     *
     * @throws PifaException if column already exists
     * @throws cDbException
     */
    public function dropColumn(string $columnName): void
    {
        $tableName = $this->get('data_table');
        if (!$this->existsColumn($columnName)) {
            $msg = Pifa::i18n('COLUMN_EXISTS_ERROR');
            $msg = sprintf($msg, $columnName);
            throw new PifaException($msg);
        }

        $sql = "-- PifaForm->dropColumn()
            ALTER TABLE `$tableName` DROP `$columnName`;";

        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('COLUMN_DROP_ERROR');
            throw new PifaException($msg);
        }
    }

    /**
     * Adds a column for the current field to the table of the current form.
     *
     * @throws PifaException if field is not loaded
     * @throws cDbException
     */
    public function addColumn(string $columnName, ?string $dataType = null): void
    {
        $tableName = $this->get('data_table');
        if ($this->existsColumn($columnName)) {
            $msg = Pifa::i18n('COLUMN_EXISTS_ERROR');
            $msg = sprintf($msg, $columnName);
            throw new PifaException($msg);
        }
        if ($dataType === null) {
            return;
        }

        $sql = "-- PifaForm->addColumn()
               ALTER TABLE `$tableName` ADD `$columnName` $dataType;";

        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('COLUMN_ADD_ERROR');
            throw new PifaException($msg);
        }
    }

    /**
     * @throws PifaException if columns could not be read
     * @throws cDbException
     */
    protected function existsColumn(string $columnName): bool
    {
        $tableName = $this->get('data_table');
        $sql = "-- PifaForm->_existsColumn()
            SHOW FIELDS FROM `$tableName` ;";

        $db = cRegistry::getDb();
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('COLUMNS_LOAD_ERROR');
            throw new PifaException($msg);
        }

        // Field, Type, Null, Key, Default, Extra
        while ($db->nextRecord() !== false) {
            $field = $db->toArray();
            if (cString::toLowerCase($field['Field']) == cString::toLowerCase($columnName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Deletes this form with all its fields and stored data.
     * The forms data table is also dropped.
     *
     * @throws cDbException|PifaException
     */
    public function delete(): void
    {
        $db = cRegistry::getDb();

        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }

        // delete form
        $sql = sprintf(
            "-- PifaForm->delete()
            DELETE FROM `%s` WHERE `idform` = %d;",
            cDb::getTableName('pifa_form'),
            $this->get('idform')
        );
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('FORM_DELETE_ERROR');
            throw new PifaException($msg);
        }

        // delete fields
        $sql = sprintf(
            "-- PifaForm->delete()
            DELETE FROM `%s` WHERE `idform` = %d;",
            cDb::getTableName('pifa_field'),
            $this->get('idform')
        );
        if (!$db->query($sql)) {
            $msg = Pifa::i18n('FIELDS_DELETE_ERROR');
            throw new PifaException($msg);
        }

        // drop data
        $dataTable = trim($this->get('data_table'));
        if (cString::getStringLength($dataTable) > 0) {
            $sql = sprintf("-- PifaForm->delete()
                DROP TABLE IF EXISTS `%s`;",
                $dataTable
            );
            if (!$db->query($sql)) {
                $msg = Pifa::i18n('TABLE_DROP_ERROR');
                throw new PifaException($msg);
            }
        }
    }

    /**
     * Delete this form all selected data.
     *
     * @throws PifaException
     */
    public function deleteData(array $dataIds): bool
    {
        $db = cRegistry::getDb();

        if (!$this->isLoaded()) {
            $msg = Pifa::i18n('FORM_LOAD_ERROR');
            throw new PifaException($msg);
        }

        $dataIds = array_unique(array_filter($dataIds));
        if (count($dataIds) === 0) {
            return false;
        }

        // delete data
        $sql = sprintf(
            "-- PifaForm->deleteData()
            DELETE FROM `%s` WHERE `id` IN (%s);",
            cSecurity::toString($this->get('data_table')),
            implode(',', $dataIds)
        );

        try {
            $result = $db->query($sql);
        } catch (cDbException $e) {
            cLogError($e->getMessage());
            $result = false;
        }

        if ($result === false) {
            $msg = Pifa::i18n('DATAS_DELETE_ERROR');
            throw new PifaException($msg);
        }

        return true;
    }

    /**
     * @deprecated [2013-04-24] use $this->get('data_table') instead
     */
    public function getTableName()
    {
        return $this->get('data_table');
    }
}
