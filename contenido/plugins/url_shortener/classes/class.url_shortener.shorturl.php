<?php

/**
 * This file contains the Plugin Manager API classes.
 *
 * @package    Plugin
 * @subpackage UrlShortener
 * @author     Simon Sprankel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// assert CONTENIDO framework
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Plugin Manager API classes.
 *
 * @author Ingo van Peeren
 * @package    Plugin
 * @subpackage UrlShortener
 * @extends ItemCollection<cApiShortUrl>
 */
class cApiShortUrlCollection extends ItemCollection
{

    use cItemCollectionIdsByClientIdAndLanguageIdTrait;

    /** @var int */
    public const ERR_IS_NOT_VALID = 0;

    /** @var int */
    public const ERR_IS_CLIENT_FOLDER = 1;

    /** @var int */
    public const ERR_TOO_SHORT = 2;

    /** @var int */
    public const ERR_INVALID_CHARS = 3;

    /** @var int */
    public const ERR_IS_ARTICLE_ALIAS = 4;

    /** @var int */
    public const ERR_IS_CATEGORY_ALIAS = 5;

    /** @var int */
    public const ERR_ALREADY_EXISTS = 6;

    /**
     * @var string Client id foreign key field name
     * @since CONTENIDO 4.10.2
     */
    private $fkClientIdName = 'idclient';

    /**
     * @var string Language id foreign key field name
     * @since CONTENIDO 4.10.2
     */
    private $fkLanguageIdName = 'idlang';

    /**
     * @throws cInvalidArgumentException
     */
    public function __construct()
    {
        parent::__construct(cDb::getTableName('url_shortener_shorturl'), 'idshorturl');
        $this->_setItemClass('cApiShortUrl');
    }

    /**
     *
     * @param string $shortUrl
     * @param int|null $articleId
     * @param int|null $languageId
     * @param int|null $clientId
     * @return cApiShortUrl
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function create(string $shortUrl, int $articleId = null, int $languageId = null, int $clientId = null)
    {
        if (is_null($articleId)) {
            $articleId = cRegistry::getArticleId();
        }
        if (is_null($languageId)) {
            $languageId = cRegistry::getLanguageId();
        }
        if (is_null($clientId)) {
            $clientId = cRegistry::getClientId();
        }

        /** @var cApiShortUrl $item */
        $item = $this->createNewItem();
        $item->set('shorturl', $shortUrl);
        $item->set('idart', $articleId);
        $item->set('idlang', $languageId);
        $item->set('idclient', $clientId);
        $item->set('created', date('Y-m-d H:i:s'));
        $item->store();

        return $item;
    }

    /**
     * Checks whether the given short URL is valid with the following criteria:
     * - given url is not a directory in the client folder
     * - given url respects minimum length
     * - given url contains only valid characters
     * - given url is not an article or category alias
     *
     * @param string $shortUrl the short URL to check
     * @return int|bool Returns `true` in case of success, otherwise a numeric error value,
     *      see `cApiShortUrlCollection::ERR_*` constants.
     * @throws cDbException
     */
    public function isValidShortUrl(string $shortUrl): bool|int
    {
        $cfg = cRegistry::getConfig();

        if (cString::getStringLength(trim($shortUrl)) === 0) {
            return self::ERR_IS_NOT_VALID;
        }

        // check if given shorturl is a directory in the client folder
        $exclude = scandir(cRegistry::getFrontendPath());
        if (is_array($cfg['url_shortener']['exlude_dirs'])) {
            $exclude = array_merge($exclude, $cfg['url_shortener']['exlude_dirs']);
        }
        if (in_array($shortUrl, $exclude)) {
            return self::ERR_IS_CLIENT_FOLDER;
        }

        // check if given shorturl respects minimum length
        $minLength = 3;
        if (is_numeric($cfg['url_shortener']['minimum_length'])) {
            $minLength = $cfg['url_shortener']['minimum_length'];
        }
        if (cString::getStringLength($shortUrl) < $minLength) {
            return self::ERR_TOO_SHORT;
        }

        // check if given shorturl contains only valid characters
        if (isset($cfg['url_shortener']['allowed_chars'])) {
            if (!preg_match($cfg['url_shortener']['allowed_chars'], $shortUrl)) {
                return self::ERR_INVALID_CHARS;
            }
        }

        // check if there is an article or category alias with this name
        $artLangColl = new cApiArticleLanguageCollection();
        $artLangColl->select("urlname='" . $shortUrl . "'");
        if ($artLangColl->count() > 0) {
            return self::ERR_IS_ARTICLE_ALIAS;
        }
        $catLangColl = new cApiCategoryLanguageCollection();
        $catLangColl->select("urlname='" . $shortUrl . "'");
        if ($catLangColl->count() > 0) {
            return self::ERR_IS_CATEGORY_ALIAS;
        }

        return true;
    }
}

/**
 * @author Ingo van Peeren
 * @package    Plugin
 * @subpackage UrlShortener
 */
class cApiShortUrl extends Item
{
    /**
     * Constructor Function
     *
     * @param mixed $id The ID of item to load
     * @throws cDbException|cException
     */
    public function __construct($id = false)
    {
        parent::__construct(cDb::getTableName('url_shortener_shorturl'), 'idshorturl');
        if ($id !== false) {
            $this->loadByPrimaryKey($id);
        }
    }
}
