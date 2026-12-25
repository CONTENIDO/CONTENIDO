<?php

/**
 * This file contains the PifaImporter class.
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
 * This class allows for exporting a PIFA form as XML.
 * The exported file contains the structure of the form and its fields.
 * Optionally the export file may contain the forms gathered data.
 *
 * Example usage:
 * <code>plugin_include('form_assistant', 'classes/class.pifa.importer.php');
 * $imp = new PifaImporter();
 * $imp->import($xml);</code>
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
class PifaImporter
{
    /**
     * The XML reader that is used to import a XML file.
     */
    private cXmlReader $reader;

    /**
     * PIFA form collection used to create new item.
     */
    private PifaFormCollection $pifaFormColl;

    /**
     * PIFA field collection used to create new item.
     */
    private PifaFieldCollection $pifaFieldColl;

    /**
     * Name of data table to create
     */
    private ?string $tableName = null;

    /**
     * Create an instance.
     * Creates XML reader member instances.
     */
    public function __construct()
    {
        $this->reader = new cXmlReader();
        $this->pifaFormColl = new PifaFormCollection();
        $this->pifaFieldColl = new PifaFieldCollection();
    }

    public function setTableName(?string $tableName): void
    {
        $this->tableName = $tableName;
    }

    /**
     * Import the given XML.
     *
     * @param string $xml to import
     *
     * @throws PifaDatabaseException
     * @throws PifaException if table could not be created
     * @throws cDbException|cException
     */
    public function import(string $xml): void
    {
        // load XML
        if (!$this->reader->loadXML($xml)) {
            throw new PifaException('XML could not be loaded');
        }

        // import form
        /** @var DOMElement $formElem */
        $formElem = $this->reader->getXpathNode('/pifa/form');
        if (is_null($this->tableName)) {
            $this->setTableName($formElem->getAttribute('table'));
        }
        $this->checkTableName();
        $pifaForm = $this->createPifaForm($formElem);

        // import fields
        $fieldElems = $this->reader->getXpathNodeList('/pifa/form/field');
        foreach ($fieldElems as $fieldElem) {
            $this->createPifaField($fieldElem, $pifaForm);
        }

        // create table
        $pifaForm->loadFields();
        $pifaForm->createTable('true' === $formElem->getAttribute('timestamp'));

        // import data
        $rowElems = $this->reader->getXpathNodeList('/pifa/data/row');
        $db = cRegistry::getDb();
        /** @var DOMElement $rowElem */
        foreach ($rowElems as $rowElem) {
            $rowPath = $rowElem->getNodePath();
            $fields = [];
            if ('true' == $formElem->getAttribute('timestamp')) {
                $fields['pifa_timestamp'] = $rowElem->getAttribute('timestamp');
            }
            $colElems = $this->reader->getXpathNodeList($rowPath . '/col');
            /** @var DOMElement $colElem */
            foreach ($colElems as $colElem) {
                $fields[$colElem->getAttribute('name')] = $colElem->nodeValue;
            }
            $sql = $db->buildInsert($this->tableName, $fields);
            $db->query($sql);
        }
    }

    /**
     * Create new PIFA form for current client and language.
     *
     * @param DOMElement $formElem to get data from
     * @throws cDbException
     * @throws cException
     * @throws cInvalidArgumentException
     */
    private function createPifaForm(DOMElement $formElem): PifaForm
    {
        return $this->pifaFormColl->createNewItem([
            'idclient' => cRegistry::getClientId(),
            'idlang' => cRegistry::getLanguageId(),
            'name' => $formElem->getAttribute('name'),
            'data_table' => $this->tableName,
            'method' => $formElem->getAttribute('method'),
            'with_timestamp' => (int) ('true' === $formElem->getAttribute('timestamp')),
        ]);
    }

    /**
     * Create PIFA field for given PIFA form..
     *
     * @throws PifaException
     * @throws cException
     */
    private function createPifaField(DOMElement $fieldElem, PifaForm $pifaForm): PifaField
    {
        // get XPATH of this element to access children
        $fieldPath = $fieldElem->getNodePath();

        // create PIFA field
        $data = [
            'idform' => $pifaForm->get('idform'),
            'field_rank' => $fieldElem->getAttribute('rank'),
            'field_type' => (int) $this->getPifaFieldTypeId($fieldElem->getAttribute('type')),
            'column_name' => $fieldElem->getAttribute('column'),
            'obligatory' => (int) ('true' === $fieldElem->getAttribute('obligatory')),
        ];

        // import default (optional)
        if ($fieldElem->hasAttribute('default')) {
            $data['default_value'] = $fieldElem->getAttribute('default');
        }

        // import label
        $label = $this->reader->getXpathValue($fieldPath . '/label');
        $data['label'] = strip_tags($label);
        /** @var DOMElement $labelElem */
        $labelElem = $this->reader->getXpathNode($fieldPath . '/label');
        if ($labelElem) {
            $display = (int)('true' === $labelElem->getAttribute('display'));
            $data['display_label'] = $display;
        }

        // import help (optional)
        if (0 < $this->reader->countXpathNodes($fieldPath . '/help')) {
            $help = $this->reader->getXpathValue($fieldPath . '/help');
            $help = $this->_unCdata($help);
            $data['help_text'] = $help;
        }

        // import error (optional)
        if (0 < $this->reader->countXpathNodes($fieldPath . '/error')) {
            $error = $this->reader->getXpathValue($fieldPath . '/error');
            $error = $this->_unCdata($error);
            $data['error_message'] = $error;
        }

        // import rule (optional)
        if (0 < $this->reader->countXpathNodes($fieldPath . '/rule')) {
            $rule = $this->reader->getXpathValue($fieldPath . '/rule');
            $rule = $this->_unCdata($rule);
            $data['rule'] = $rule;
        }

        // import classes
        $classElems = $this->reader->getXpathNodeList($fieldPath . '/classes/class');
        $cssClass = [];
        foreach ($classElems as $classElem) {
            $cssClass[] = $classElem->nodeValue;
        }
        $data['css_class'] = implode(',', $cssClass);

        // import options
        /** @var DOMElement $optionsElem */
        $optionsElem = $this->reader->getXpathNode($fieldPath . '/options');
        if ($optionsElem) {
            if ($optionsElem->hasAttribute('source')) {
                $data['option_class'] = $optionsElem->getAttribute('source');
            }
            $optionElems = $this->reader->getXpathNodeList($fieldPath . '/options/option');
            $optionLabels = $optionValues = [];
            /** @var DOMElement $optionElem */
            foreach ($optionElems as $optionElem) {
                $optionLabels[] = $optionElem->nodeValue;
                $optionValues[] = $optionElem->getAttribute('value');
            }
            $data['option_labels'] = implode(',', $optionLabels);
            $data['option_values'] = implode(',', $optionValues);
        }

        return $this->pifaFieldColl->createNewItem($data);
    }

    /**
     * @throws PifaDatabaseException
     * @throws cDbException
     */
    private function checkTableName(): void
    {
        $db = cRegistry::getDb();
        $sql = "-- _checkTableName()
            SHOW TABLES LIKE '%s';";
        $db->query($sql, $this->tableName);
        if (0 < $db->numRows()) {
            throw new PifaDatabaseException("table $this->tableName already exists");
        }
    }

    /**
     * Map a PIFA field name to a numeric ID that is used to identify the
     * appropriate database record.
     *
     * @param string $fieldTypeName to map
     */
    private function getPifaFieldTypeId(string $fieldTypeName): ?int
    {
        $fieldTypeName = cString::toUpperCase($fieldTypeName);

        return PifaField::FIELD_TYPE_ID_MAP[$fieldTypeName] ?? null;
    }

    /**
     * Remove CDATA syntax from a string using a regular expression.
     *
     * @param string $str to handle
     * @return string
     * @throws PifaException
     */
    private function _unCdata(string $str): string
    {
        $regex = '/<\!\[CDATA\[(.*)\]\]>/is';
        $match = preg_replace($regex, '$1', $str);
        if (is_null($match)) {
            throw new PifaException("could not _unCdata() '$str'");
        }
        return (string) $match;
    }
}
