<?php

/**
 * This file contains the html validator class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     timo.hummel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * This class validates HTML.
 *
 * @package    Core
 * @subpackage Backend
 */
class cHTMLValidator
{
    protected array $doubleTags = [
        'form',
        'head',
        'body',
        'html',
        'td',
        'tr',
        'table',
        'a',
        'tbody',
        'title',
        'container',
        'span',
        'div',
    ];

    /**
     * @deprecated [2024-02-11] Since CONTENIDO 4.10.2, use {@see cHTMLValidator::getMissingNodes()} instead
     */
    public array $missingNodes = [];

    /**
     * @deprecated [2024-02-11] Since CONTENIDO 4.10.2, use {@see cHTMLValidator::getMissingTags()} instead
     */
    public array $missingTags = [];

    protected array $_missingNodes = [];

    protected array $_missingTags = [];

    /**
     * @deprecated [2019-10-30] not used anymore
     * @var string
     */
    public $iNodeName;

    protected string $html = '';

    protected array $nestingLevel = [];

    protected array $nestingNodes = [];

    protected array $existingTags = [];

    /**
     * @param mixed $html Passed values should be of type string
     * @todo parameter $html should be of type string
     */
    public function validate(mixed $html): void
    {
        if (!is_string($html)) {
            try {
                cDeprecated('Parameter $html is not of type string');
            } catch (cInvalidArgumentException $e) {
            }
            return;
        }

        $this->_reset();

        // Clean up HTML first from any PHP scripts, and clean up line breaks
        $this->html = $this->cleanHTML($html);

        $this->_parseHTML();

        // Collect all missing nodes and tags
        foreach ($this->nestingLevel as $key => $value) {
            // One or more missing tags found
            if ($value > 0) {
                // Step through all missing tags
                for ($i = 0; $i < $value; $i++) {
                    $node = $this->nestingNodes[$key][$i];

                    list($line, $char) = $this->getLineAndCharPos((int) $node['char']);
                    $this->_missingNodes[] = [
                        'tag' => $key,
                        'id' => $node['id'],
                        'name' => $node['name'],
                        'line' => $line,
                        'char' => $char,
                    ];

                    $this->_missingTags[$line][$char] = true;
                }
            }
        }

        // Fallback in case the old public properties are still accessed somewhere
        $this->missingTags = $this->_missingTags;
        $this->missingNodes = $this->_missingNodes;
    }

    public function tagExists(string $tag): bool
    {
        return in_array($tag, $this->existingTags);
    }

    /**
     * @since CONTENIDO 4.10.2
     */
    public function getMissingNodes(): array
    {
        return $this->_missingNodes;
    }

    /**
     * @since CONTENIDO 4.10.2
     */
    public function getMissingTags(): array
    {
        return $this->_missingTags;
    }

    protected function cleanHTML(string $html): string
    {
        // Remove all php code from layout
        $resultingHTML = preg_replace('/<\?(php)?((.)|(\s))*?\?>/i', '', $html);

        // We respect only \n, but we need to take care of windows (\n\r) and other systems (\r)
        $resultingHTML = str_replace("\r\n", "\n", $resultingHTML);
        return str_replace("\r", "\n", $resultingHTML);
    }

    /**
     * @deprecated not used anymore
     */
    protected function _returnErrorMap(): string
    {
        $html = '<pre>';

        $chunks = explode("\n", $this->html);

        foreach ($chunks as $key => $value) {
            $html .= ($key + 1) . ' ';

            for ($i = 0; $i < cString::getStringLength($value); $i++) {
                $char = cString::getPartOfString($value, $i, 1);

                if (is_array($this->_missingTags[$key + 1])) {
                    if (array_key_exists($i + 2, $this->_missingTags[$key + 1])) {
                        $html .= '<u><b>' . conHtmlSpecialChars($char) . '</b></u>';
                    } else {
                        $html .= conHtmlSpecialChars($char);
                    }
                } else {
                    $html .= conHtmlSpecialChars($char);
                }
            }

            $html .= '<br>';
        }

        return $html;
    }

    /**
     * @return array<int, int>
     */
    protected function getLineAndCharPos(int $charPos): array
    {
        $mangled = cString::getPartOfString($this->html, 0, $charPos);
        $line = cString::countSubstring($mangled, "\n") + 1;
        $char = $charPos - intval(cString::findLastPos($mangled, "\n"));

        return [$line, $char];
    }

    /**
     * Resets instance properties.
     */
    protected function _reset(): void
    {
        $this->_missingNodes = [];
        $this->_missingTags = [];
        $this->html = '';
        $this->nestingLevel = [];
        $this->nestingNodes = [];
        $this->existingTags = [];
    }

    protected function _parseHTML(): void
    {
        $nestingLevel = 0;

        $htmlParser = new HtmlParser($this->html);

        while ($htmlParser->parse()) {
            $nodeName = $htmlParser->getNodeName();
            $this->existingTags[] = $nodeName;

            // Check if we found a double tag
            if (in_array($nodeName, $this->doubleTags)) {
                if (!isset($this->nestingLevel[$nodeName])) {
                    $this->nestingLevel[$nodeName] = 0;
                }
                $nestingLevelIndex = intval($this->nestingLevel[$nodeName]);

                if (!isset($this->nestingNodes[$nodeName][$nestingLevelIndex])) {
                    $this->nestingNodes[$nodeName][$nestingLevelIndex] = [];
                }

                // Check if it's a start tag
                if ($htmlParser->getNodeType() === HtmlParser::NODE_TYPE_ELEMENT) {
                    // Push the current element to the stack, remember ID and Name, if possible
                    $nestingLevel++;

                    $this->nestingNodes[$nodeName][$nestingLevelIndex] = [
                        'name' => $htmlParser->getNodeAttributes('name'),
                        'id' => $htmlParser->getNodeAttributes('id'),
                        'level' => $nestingLevel,
                        'char' => $htmlParser->getHtmlTextIndex(),
                    ];
                    $this->nestingLevel[$nodeName]++;
                }

                if ($htmlParser->getNodeType() === HtmlParser::NODE_TYPE_ENDELEMENT) {
                    // Check if we've an element of this type on the stack
                    if ($this->nestingLevel[$nodeName] > 0) {
                        unset($this->nestingNodes[$nodeName][$this->nestingLevel[$nodeName]]);
                        $this->nestingLevel[$nodeName]--;

                        // TODO check for the wrong nesting level
                        // if ($this->nestingNodes[$nodeName][$nestingLevelIndex]['level'] != $nestingLevel) {
                        // }

                        $nestingLevel--;
                    }
                }
            }
        }
    }
}
