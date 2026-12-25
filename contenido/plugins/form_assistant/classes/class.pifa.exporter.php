<?php

/**
 * This file contains the PifaExporter class.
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
 * Optionally the export file may contain the forms gathered data from its data
 * table.
 *
 * Example usage:
 * <code>plugin_include('form_assistant', 'classes/class.pifa.exporter.php');
 * $exp = new PifaExporter(new PifaForm($idform));
 * $xml = $exp->export(false);
 * Util::logDump($xml);</code>
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
class PifaExporter
{
    /**
     * The PIFA form to export.
     */
    private PifaForm $form;

    /**
     * The XML writer that is used to create the export XML file.
     */
    private cXmlWriter $writer;

    /**
     * Create an instance.
     * Creates PIFA form and XML writer member instances.
     *
     * @param PifaForm $pifaForm to export
     */
    public function __construct(PifaForm $pifaForm)
    {
        // aggregate PIFA form
        $this->form = $pifaForm;

        // build XML writer
        $this->writer = new cXmlWriter();
        $this->writer->getDomDocument()->formatOutput = true;
    }

    /**
     * Create and return export XML of PIFA form and its fields.
     * Optionally includes gathered form data.
     *
     * @param bool $addData if form data should be included in export
     * @return string created XML
     * @throws DOMException
     * @throws PifaException
     * @throws cDbException
     */
    public function export(bool $addData): string
    {
        // add pifa (root) element
        $pifa = $this->writer->addElement('pifa');

        // add form & fields structure
        $this->addForm($pifa, $this->form);

        // optionally add gathered data
        if ($addData) {
            $this->addData($pifa, $this->form);
        }

        // create XML and return
        return $this->writer->saveToString();
    }

    /**
     * Adds a "form" element containing one "field" elements for each defined
     * PIFA field.
     *
     * @param DOMElement $parent to add element to
     * @param PifaForm $pifaForm to create XML for
     * @throws DOMException
     */
    private function addForm(DOMElement $parent, PifaForm $pifaForm): void
    {
        // build attributes
        $attr = [];
        $attr['name'] = $pifaForm->get('name');
        $attr['table'] = $pifaForm->get('data_table');
        $attr['method'] = cString::toLowerCase($pifaForm->get('method'));
        if ($pifaForm->get('with_timestamp')) {
            $attr['timestamp'] = 'true';
        } else {
            $attr['timestamp'] = 'false';
        }
        $attr = array_filter($attr);

        // add element
        $formElem = $this->writer->addElement('form', '', $parent, $attr);

        // add child elements
        foreach ($this->form->getFields() as $pifaField) {
            $this->addField($formElem, $pifaField);
        }
    }

    /**
     * Adds a "field" element optionally containing "label", "help", "error",
     * "rule", "classes" and "options" elements.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addField(DOMElement $parent, PifaField $pifaField): void
    {
        // build attributes
        $attr = [];
        $attr['rank'] = $pifaField->get('field_rank');
        $attr['type'] = $this->getFieldTypeName((int) $pifaField->get('field_type'));
        $attr['column'] = $pifaField->get('column_name');
        $attr['default'] = $pifaField->get('default_value');
        if ($pifaField->get('obligatory')) {
            $attr['obligatory'] = 'true';
        } else {
            $attr['obligatory'] = 'false';
        }
        $attr = array_filter($attr);

        // add element
        $fieldElem = $this->writer->addElement('field', '', $parent, $attr);

        // add child elements
        $this->addLabel($fieldElem, $pifaField);
        $this->addHelp($fieldElem, $pifaField);
        $this->addError($fieldElem, $pifaField);
        $this->addRule($fieldElem, $pifaField);
        $this->addClasses($fieldElem, $pifaField);
        $this->addOptions($fieldElem, $pifaField);
    }

    /**
     * Adds an optional "label" element.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addLabel(DOMElement $parent, PifaField $pifaField): void
    {
        // get value
        $value = strip_tags($pifaField->get('label'));
        if (cString::getStringLength(trim($value)) === 0) {
            return;
        }

        // build attributes
        $attr = [];
        if ($pifaField->get('display_label')) {
            $attr['display'] = 'true';
        } else {
            $attr['display'] = 'false';
        }
        $attr = array_filter($attr);

        // add element
        $this->writer->addElement('label', $value, $parent, $attr);
    }

    /**
     * Adds an optional "help" element.
     * As the help text is free text it will be stored as CDATA.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addHelp(DOMElement $parent, PifaField $pifaField): void
    {
        // get value
        $value = $pifaField->get('help_text');
        if (cString::getStringLength(trim($value)) === 0) {
            return;
        }

        // add element
        $this->writer->addElement('help', $value, $parent, [], true);
    }

    /**
     * Adds an optional "error" element.
     * As the error message is free text it will be stored as CDATA.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addError(DOMElement $parent, PifaField $pifaField): void
    {
        // get value
        $value = $pifaField->get('error_message');
        if (cString::getStringLength(trim($value)) === 0) {
            return;
        }

        // add element
        $this->writer->addElement('error', $value, $parent, [], true);
    }

    /**
     * Adds an optional "rule" element.
     * As the rule is a regular expression it will be stored as CDATA.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addRule(DOMElement $parent, PifaField $pifaField): void
    {
        // get value
        $value = $pifaField->get('rule');
        if (cString::getStringLength(trim($value)) === 0) {
            return;
        }

        // add element
        $this->writer->addElement('rule', $value, $parent, [], true);
    }

    /**
     * Adds an optional "classes" element containing one "class" element for
     * each defined class.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addClasses(DOMElement $parent, PifaField $pifaField): void
    {
        $cssClasses = $pifaField->get('css_class');
        $cssClasses = trim($cssClasses);
        $cssClasses = explode(',', $cssClasses);
        $cssClasses = array_filter($cssClasses);

        // skip classes element if no classes were defined
        if (empty($cssClasses)) {
            return;
        }

        // add element
        $classesElem = $this->writer->addElement('classes', '', $parent);

        // add child elements
        foreach ($cssClasses as $value) {
            $this->writer->addElement('class', $value, $classesElem);
        }
    }

    /**
     * Adds an optional "options" element containing one "option" element for
     * each defined option.
     *
     * @param DOMElement $parent to add element to
     * @param PifaField $pifaField to create XML for
     * @throws DOMException
     */
    private function addOptions(DOMElement $parent, PifaField $pifaField): void
    {
        // add child elements
        $optionLabels = $pifaField->get('option_labels');
        $optionLabels = trim($optionLabels);
        $optionLabels = explode(',', $optionLabels);
        $optionLabels = array_filter($optionLabels);

        $optionValues = $pifaField->get('option_values');
        $optionValues = trim($optionValues);
        $optionValues = explode(',', $optionValues);
        $optionValues = array_filter($optionValues);

        $count = min([
            count($optionLabels),
            count($optionValues),
        ]);

        // build attributes
        $attr = [];
        $attr['source'] = $pifaField->get('option_class');
        $attr = array_filter($attr);

        if (0 === $count + count($attr)) {
            return;
        }

        // add element
        $optionsElem = $this->writer->addElement('options', $pifaField->get('rule'), $parent, $attr);

        for ($i = 0; $i < $count; $i++) {
            // build attributes
            $attr = [];
            $attr['value'] = $optionValues[$i];
            $attr = array_filter($attr);

            // add element
            $this->writer->addElement('option', $optionLabels[$i], $optionsElem, $attr);
        }
    }

    /**
     * Adds an optional "data" element containing one "row" element for each
     * record in the forms data table (gathered data).
     * If the for has either no fields or its data table has no records, no
     * "data" element will be added.
     *
     * @param DOMElement $parent to add element to
     * @param PifaForm $pifaForm to create XML for
     * @throws DOMException
     * @throws PifaException
     * @throws cDbException
     */
    private function addData(DOMElement $parent, PifaForm $pifaForm): void
    {
        // get fields from form
        $fields = $pifaForm->getFields();
        if (empty($fields)) {
            return;
        }

        // get all column names as array
        $columns = [];
        foreach ($fields as $pifaField) {
            $columns[] = $pifaField->get('column_name');
        }
        $columns = array_filter($columns);

        // get data from form
        $data = $pifaForm->getData();
        if (empty($data)) {
            return;
        }

        // add element (if form has fields and data)
        $dataElem = $this->writer->addElement('data', '', $parent);

        // add data rows
        foreach ($data as $row) {
            // build attributes
            $attr = [];
            if (cSecurity::toBoolean($pifaForm->get('with_timestamp'))) {
                $attr['timestamp'] = $row['pifa_timestamp'];
            }
            $attr = array_filter($attr);

            // add element
            $rowElem = $this->writer->addElement('row', '', $dataElem, $attr);

            // append value
            foreach ($columns as $columnName) {
                // build attributes
                $attr = [];
                $attr['name'] = $columnName;
                $attr = array_filter($attr);

                // add element
                $this->writer->addElement('col', $row[$columnName], $rowElem, $attr, true);
            }
        }
    }

    /**
     * Map a numeric PIFA field ID to a name that may be used as translatable token (i18n).
     */
    private function getFieldTypeName(int $fieldTypeId): string
    {
        $fieldTypeNames = [
            PifaField::INPUTTEXT => 'INPUTTEXT',
            PifaField::TEXTAREA => 'TEXTAREA',
            PifaField::INPUTPASSWORD => 'INPUTPASSWORD',
            PifaField::INPUTRADIO => 'INPUTRADIO',
            PifaField::INPUTCHECKBOX => 'INPUTCHECKBOX',
            PifaField::SELECT => 'SELECT',
            PifaField::SELECTMULTI => 'SELECTMULTI',
            PifaField::DATEPICKER => 'DATEPICKER',
            PifaField::INPUTFILE => 'INPUTFILE',
            PifaField::PROCESSBAR => 'PROCESSBAR',
            PifaField::SLIDER => 'SLIDER',
            // PifaField::CAPTCHA => 'CAPTCHA',
            PifaField::BUTTONSUBMIT => 'BUTTONSUBMIT',
            PifaField::BUTTONRESET => 'BUTTONRESET',
            PifaField::BUTTON => 'BUTTON',
            PifaField::MATRIX => 'MATRIX',
            PifaField::PARA => 'PARAGRAPH',
            PifaField::INPUTHIDDEN => 'INPUTHIDDEN',
            PifaField::FIELDSET_BEGIN => 'FIELDSET_BEGIN',
            PifaField::FIELDSET_END => 'FIELDSET_END',
            PifaField::BUTTONIMAGE => 'BUTTONIMAGE',
        ];

        return cString::toLowerCase($fieldTypeNames[$fieldTypeId]);
    }
}
