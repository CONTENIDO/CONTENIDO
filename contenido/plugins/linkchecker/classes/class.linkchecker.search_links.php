<?php

/**
 * @package    Plugin
 * @subpackage Linkchecker
 * @author     Mario Diaz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class searchLinks
 */
class cLinkcheckerSearchLinks
{
    private string $mode = '';

    /**
     * Link type mode, 1 = intern, 2 = extern, 3 = intern/extern
     */
    private int $linkTypeMode = 0;

    /**
     * cLinkcheckerSearchLinks constructor.
     */
    public function __construct(string $mode = 'text', int $linkTypeMode = 3)
    {
        $this->setMode($mode);
        $this->setLinkTypeMode($linkTypeMode);
    }

    /**
     * Setter method for mode, feasible value are:
     * - text (standard)
     * - redirect
     */
    public function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    /**
     * Setter method Link type mode, feasible value are:
     * - 1 = intern
     * - 2 = extern
     * - 3 = intern/extern
     */
    public function setLinkTypeMode(int $linkTypeMode): void
    {
        $this->linkTypeMode = $linkTypeMode;
    }

    /**
     * Searches extern and intern links.
     *
     * @todo Optimize this function!
     * @todo Do not use global!
     */
    public function search(
        string $value,
        int $articleId,
        string $articleTitle,
        int $categoryId,
        string $categoryName,
        int $languageId,
        int $articleLanguageId,
        int $contentId = 0
    ): array {
        global $aUrl, $aSearchIDInfosNonID;

        $whitelist = cRegistry::getAppVar('pluginLinkcheckerWhitelist', []);

        // Extern URL
        if (
            preg_match_all('~(?:(?:action|data|href|src)=["\']((?:file|ftp|http|ww)[^\s]*)["\'])~i', $value, $aMatches)
            && $this->linkTypeMode !== 1
        ) {
            for ($i = 0; $i < count($aMatches[1]); $i++) {
                if (!in_array($aMatches[1][$i], $whitelist)) {
                    $aSearchIDInfosNonID[] = [
                        'url' => $aMatches[1][$i],
                        'idart' => $articleId,
                        'nameart' => $articleTitle,
                        'idcat' => $categoryId,
                        'namecat' => $categoryName,
                        'idcontent' => $contentId,
                        'idartlang' => $articleLanguageId,
                        'lang' => $languageId,
                        'urltype' => 'extern',
                    ];
                }
            }
        }

        // Redirect
        if (
            $this->mode === 'redirect'
            && (
                preg_match('!(' . preg_quote($aUrl['cms']) . '[^\s]*)!i', $value, $aMatches)
                || (
                    preg_match('~(?:file|ftp|http|ww)[^\s]*~i', $value, $aMatches)
                    && $this->linkTypeMode !== 1
                )
            )
            && cString::findFirstPosCI($value, 'front_content.php') === false
            && !in_array($aMatches[0], $whitelist)
        ) {
            $aSearchIDInfosNonID[] = [
                'url' => $aMatches[0],
                'idart' => $articleId,
                'nameart' => $articleTitle,
                'idcat' => $categoryId,
                'namecat' => $categoryName,
                'idcontent' => 0,
                'idartlang' => $articleLanguageId,
                'lang' => $languageId,
                'urltype' => 'unknown',
                'redirect' => true,
            ];
        }

        // Internal URL
        if (
            preg_match_all(
                '~(?:(?:action|data|href|src)=["\'])(?!file://)(?!ftp://)(?!http://)(?!https://)(?!ww)(?!mailto)(?!\#)(?!/\#)([^"\']+)(?:["\'])~i',
                $value,
                $aMatches
            )
            && $this->linkTypeMode !== 2
        ) {
            for ($i = 0; $i < count($aMatches[1]); $i++) {
                if (cString::findFirstPos($aMatches[1][$i], 'front_content.php') === false
                    && !in_array(
                        $aMatches[1][$i],
                        $whitelist
                    )
                ) {
                    $aSearchIDInfosNonID[] = [
                        'url' => $aMatches[1][$i],
                        'idart' => $articleId,
                        'nameart' => $articleTitle,
                        'idcat' => $categoryId,
                        'namecat' => $categoryName,
                        'idcontent' => $contentId,
                        'idartlang' => $articleLanguageId,
                        'lang' => $languageId,
                        'urltype' => 'intern',
                    ];
                }
            }
        }

        return $aSearchIDInfosNonID;
    }
}
