<?php

/**
 * This file defines the CodeMirror editor integration class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     Unknown
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class for handling and displaying CodeMirror
 *
 * @package    Core
 * @subpackage Backend
 */
class CodeMirror
{
    /**
     * @var array Mapping of supported sytax types to their corredponding mime type.
     */
    private const SYNTAX_MIME_TYPE_MAP = [
        'php' => 'application/x-httpd-php',
        'html' => 'text/html',
        'css' => 'text/css',
        'js' => 'text/javascript',
    ];

    /**
     * @var array Mapping of sytax to the CodeMirror mnodes.
     */
    private const SYNTAX_MODE_MAP = [
        'js' => ['javascript'],
        'css' => ['css'],
        'html' => ['javascript', 'css', 'xml', 'htmlmixed'],
        'php' => ['javascript', 'css', 'xml', 'php', 'clike'],
    ];

    /**
     * @var string
     */
    private const DEFAULT_MIME_TYPE = 'text/plain';

    /**
     * @var string Path to CodeMirror sources within the contenido folder.
     */
    private string $selfPath = 'external/codemirror';

    /**
     * Properties which were used to init CodeMirror
     */
    private array $properties = [];

    /**
     * HTML-ID of textarea which is replaced by CodeMirror
     */
    private string $textareaId;

    /**
     * Defines if textarea is used or not (by system/client/user property)
     */
    private bool $activated = true;

    /**
     * defines if js-script for CodeMirror is included on rendering process
     */
    private bool $addScript;

    /**
     * Language of CodeMirror, a two letter language code like 'en', 'de', etc.
     */
    private string $languageCode;

    /**
     * Syntax of CodeMirror
     */
    private string $syntax;

    /**
     * Constructor of CodeMirror initializes class variables
     *
     * @param string $id - The id of textarea which is replaced by editor
     * @param string $syntax - Name of syntax highlighting which is used (html, css, js, php, ...)
     * @param string $languageCode - The two-letter language ('en', 'de', etc.) code of the CONTENIDO backend language.
     * @param bool $addScript - defines if CodeMirror script is included or not
     *        interesting when there is more than only one editor on page
     * @param bool $editable - Optional defines if content is editable or not
     */
    public function __construct(
        string $id,
        string $syntax,
        string $languageCode,
        bool $addScript,
        bool $editable = true
    ) {
        // init class variables
        $this->addScript  = $addScript;
        $this->textareaId = $id;
        $this->languageCode = $languageCode;
        $this->syntax = $syntax;

        // make content not editable if not allowed
        if (!$editable) {
            $this->setProperty('readOnly', 'true', true);
        }

        $this->setProperty('lineNumbers', 'true', true);
        $this->setProperty('lineWrapping', 'true', true);
        $this->setProperty('matchBrackets', 'true', true);
        $this->setProperty('indentUnit', 4, true);
        $this->setProperty('indentWithTabs', 'true', true);
        $this->setProperty('enterMode', 'keep');
        $this->setProperty('tabMode', 'shift');

        // internal function which appends more properties to $this->setProperty
        // which where defined by user or sysadmin in system-properties /
        // client settings / user settings ...
        $this->getSystemProperties();
    }

    /**
     * Function gets properties from CONTENIDO for CodeMirror and stores it into
     * $this->setProperty so user is able to overwrite standard settings or
     * append other settings.
     * Function also checks if CodeMirror is activated or deactivated
     * by user.
     */
    private function getSystemProperties(): void
    {
        // check if editor is disabled or enabled by user/admin
        if (getEffectiveSetting('codemirror', 'activated', 'true') == 'false') {
            $this->activated = false;
        }

        $userSettings = getEffectiveSettingsByType('codemirror');
        foreach ($userSettings as $key => $value) {
            if ($key !== 'activated') {
                if ($value === 'true' || $value === 'false' || is_numeric($value)) {
                    $this->setProperty($key, $value, true);
                } else {
                    $this->setProperty($key, $value);
                }
            }
        }
    }

    /**
     * Function for setting a property for CodeMirror to $this->setProperty
     * existing properties were overwritten
     *
     * @param string $name - Name of CodeMirror property
     * @param mixed $value - Value of CodeMirror property (scalar value like string, int, bool, etc.)
     * @param bool $isNumeric - Defines if value is numeric or not
     *        in case of a numeric value, there is no need to use
     *        quotes
     */
    public function setProperty(string $name, mixed $value, bool $isNumeric = false): void
    {
        // datatype check
        $value = (string) $value;

        // generate a new array for new property
        $record = [
            'name'       => $name,
            'value'      => $value,
            'is_numeric' => $isNumeric,
        ];

        // append it to class variable $this->aProperties
        // when key already exists, overwrite it
        $this->properties[$name] = $record;
    }

    private function getSyntaxScripts(): string
    {
        $modes = self::SYNTAX_MODE_MAP[$this->syntax] ?? [];

        $js = '';
        $conUrl = cRegistry::getBackendUrl();
        $pathTemplate = $this->getSelfPath() . '/mode/%s/%s.js';

        foreach ($modes as $mode) {
            $path = sprintf($pathTemplate, $mode, $mode);
            $js .= cHTMLScript::external($conUrl . cAsset::backend($path)) . PHP_EOL;
        }

        return $js;
    }

    private function getSyntaxName(): string
    {
        if (array_key_exists($this->syntax, self::SYNTAX_MIME_TYPE_MAP)) {
            return self::SYNTAX_MIME_TYPE_MAP[$this->syntax];
        } else {
            return self::DEFAULT_MIME_TYPE;
        }
    }

    /**
     * Function renders js_script for inclusion into a header of a html file
     *
     * @return string - js_script for CodeMirror
     */
    public function renderScript(): string
    {
        // if editor is disabled, there is no need to render this script
        if (!$this->activated) {
            return '';
        }

        $template = new cTemplate();

        // if asset files (js-, or css-files) for editor should be included, do this here
        $assets = '';
        if ($this->addScript) {
            $conUrl = cRegistry::getBackendUrl();
            $selfPath = $this->getSelfPath();

            $languageCode = $this->languageCode;

            if (!file_exists(cRegistry::getBackendPath() . $selfPath . '/lib/lang/' . $languageCode . '.js')) {
                $languageCode = 'en';
            }

            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/lang/' . $languageCode . '.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/codemirror.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/util/foldcode.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/util/dialog.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/util/searchcursor.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/util/search.js')) . PHP_EOL;
            $assets .= cHTMLScript::external($conUrl . cAsset::backend($selfPath . '/lib/contenido_integration.js')) . PHP_EOL;
            $assets .= $this->getSyntaxScripts();
            $assets .= cHTMLLinkTag::stylesheet($conUrl . cAsset::backend($selfPath . '/lib/codemirror.css')) . PHP_EOL;
            $assets .= cHTMLLinkTag::stylesheet($conUrl . cAsset::backend($selfPath . '/lib/util/dialog.css')) . PHP_EOL;
            $assets .= cHTMLLinkTag::stylesheet($conUrl . cAsset::backend($selfPath . '/lib/contenido_integration.css')) . PHP_EOL;
        }

        $this->setProperty('mode', $this->getSyntaxName());
        $this->setProperty('theme', 'default ' . $this->textareaId);

        // Get all stored properties and convert it in order to insert it into CodeMirror js template
        $properties = '';
        foreach ($this->properties as $property) {
            if ($property['is_numeric']) {
                $properties .= sprintf(', %s: %s', $property['name'], $property['value']);
            } else {
                $properties .= sprintf(', %s: "%s"', $property['name'], $property['value']);
            }
        }

        // Generate the template
        $template->set('s', 'ASSETS', $assets);
        $template->set('s', 'ID', $this->textareaId);
        $template->set('s', 'PROPERTIES', $properties);

        try {
            return $template->generate(__DIR__ . '/template.codemirror.html', true);
        } catch (cInvalidArgumentException $e) {
            cError($e->getMessage());
            return '';
        }
    }

    private function getSelfPath(): string
    {
        return $this->selfPath;
    }
}
