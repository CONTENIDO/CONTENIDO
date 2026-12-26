<?php

/**
 *
 * @package    Module
 * @subpackage ContentUserForum
 * @author     claus.schunk@4fb.de
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

/**
 * @author claus.schunk
 */
class ContentUserForumModule
{
    protected bool $isQuoteEnabled = true;

    /** @var string[] */
    protected array $messageTexts = [];

    protected bool $isGenerated = true;

    protected bool $isDeletingAllowed;

    protected bool $isUserLoggedIn;

    protected bool $isForumEditingAllowed;

    protected bool $isModerationModeActive;

    protected cSmartyFrontend $template;

    /** Current users email */
    protected string $currentEmail = '';

    /** Current users real name */
    protected string $currentRealname = '';

    /**
     * Used by `checkCookie()` for validation if like/dislike feature was
     * already used from same user.
     */
    protected bool $isCounterUsed = false;

    protected int $articleId;

    protected int $categoryId;

    protected int $languageId;

    /** Current users id */
    protected int|string $userId;

    protected ArticleForumCollection $articleForumColl;

    /**
     * User forum action
     */
    protected string $action;

    /**
     * @var array<string, string> Translation list
     */
    protected array $mi18n;

    /**
     * @var array<string, string> Request array, superglobal $_REQUEST
     */
    private array $request;

    /**
     * @param array{
     *     template: cSmartyFrontend,
     *     idart: int,
     *     idcat: int,
     *     idlang: int,
     *     collection: ArticleForumCollection,
     *     request: array<string, string>,
     *     mi18n: array<string, string>,
     * } $options
     */
    public function __construct(array $options)
    {
        $this->template = $options['template'];
        $this->messageTexts = [];
        $this->isGenerated = true;
        $this->articleId = cSecurity::toInteger($options['idart']);
        $this->categoryId = cSecurity::toInteger($options['idcat']);
        $this->languageId = cSecurity::toInteger($options['idlang']);
        $this->articleForumColl = $options['collection'];
        $this->isQuoteEnabled = $this->articleForumColl->getQuoteState($this->articleId);
        $this->isModerationModeActive = $this->articleForumColl->getModModeActive($this->articleId);
        $this->request = $options['request'];
        $this->mi18n = $options['mi18n'];
        $this->action = $this->request['user_forum_action'] ?? '';
    }

    /**
     * main method for controlling different actions received from $_REQUEST[]
     */
    public function receiveData(): void
    {
        $this->checkCookie();

        $auth = cRegistry::getAuth();
        $this->isDeletingAllowed = !(cString::findFirstOccurrenceCI($auth->getPerms(), 'admin') === false);
        $allowAnonymousForum = getEffectiveSetting('user_forum', 'allow_anonymous_forum', '1') === '1';

        $this->loadUser($auth->getUserId());
        $this->isForumEditingAllowed = $allowAnonymousForum || $this->isUserLoggedIn && !$allowAnonymousForum;

        switch ($this->action) {
            // user interaction click on like button
            case 'like_forum':
                $this->incrementLike();
                $this->listForum();
                break;
            // user interaction click on dislike button
            case 'dislike_forum':
                $this->incrementDislike();
                $this->listForum();
                break;
            // user interaction click on new comment
            case 'new_forum':
                $this->newEntry();
                break;
            // user interaction click at save in input new comment dialog
            case 'save_new_forum':
                if ($this->isModerationModeActive && $this->saveForum()) {
                    $this->messageTexts[] = count($this->messageTexts)
                        ? $this->messageTexts[count($this->messageTexts) - 1] . ' ' . $this->mi18n['FEEDBACK']
                        : $this->mi18n['FEEDBACK'];
                }
                $this->listForum();
                break;
            default:
                $this->listForum();
                break;
        }
    }

    private function loadUser(string|int $userId): void
    {
        if (!empty($userId) && $userId !== cAuth::AUTH_UID_NOBODY) {
            $this->isUserLoggedIn = true;
            // TODO Fix this, `$this->_collection->selectUser()` selects user forum record by `$userId`.
            //      The return value is of type boolean!
            $user = $this->articleForumColl->selectUser($userId);
            if (is_array($user) && count($user)) {
                $this->currentEmail = $user['email'];
                $this->currentRealname = $user['realname'];
            } else {
                $this->currentEmail = '';
                $this->currentRealname = '';
            }
        } else {
            $this->isUserLoggedIn = false;
            $this->userId = '';
        }
    }

    /**
     * increments the current number of likes
     */
    private function incrementLike(): void
    {
        $userForumId = cSecurity::toInteger($this->request['user_forum_id'] ?? '0');
        if ($userForumId > 0 && $this->isCounterUsed) {
            try {
                $this->articleForumColl->incrementLike($userForumId);
            } catch (cDbException|cException $e) {
                cLogError($e->getMessage());
            }
        }
    }

    /**
     * increments the current number of dislikes
     */
    private function incrementDislike(): void
    {
        $userForumId = cSecurity::toInteger($this->request['user_forum_id'] ?? '0');
        if ($userForumId > 0 && $this->isCounterUsed) {
            try {
                $this->articleForumColl->incrementDislike($userForumId);
            } catch (cDbException|cException $e) {
                cLogError($e->getMessage());
            }
        }
    }

    /**
     * submit for new entry will be called after click at new comment
     */
    private function saveForum(): bool
    {
        $bInputOK = false;

        if ($this->isForumEditingAllowed) {
            $this->userId = $this->request['userid'] ?? '';
            $this->isDeletingAllowed = (bool) ($this->request['deleting'] ?? '0');
            $contenido = $this->request['contenido'] ?? '';
            $bInputOK = true;

            $email = trim($this->request['email'] ?? '');
            $realname = trim($this->request['realname'] ?? '');
            $forum = trim($this->request['forum'] ?? '');
            $parentUserForumId = cSecurity::toInteger($this->request['user_forum_parent'] ?? '0');
            $forumQuote = trim($this->request['forum_quote'] ?? '');

            $this->loadUser($this->userId);

            // error validation for user inputs
            if ($forum == '') {
                $this->messageTexts[] = $this->mi18n['enterYourArticle'];
                $bInputOK = false;
            }
            if (!$this->isUserLoggedIn) {
                if (empty($email)) {
                    $this->messageTexts[] = $this->mi18n['enterYourMail'];
                    $bInputOK = false;
                } else {
                    $emailValidator = cValidatorFactory::getInstance('email');
                    if (!$emailValidator->isValid($email)) {
                        $this->messageTexts[] = $this->mi18n['enterValidMail'];
                        $bInputOK = false;
                    }
                }

                if ($realname == '') {
                    $this->messageTexts[] = $this->mi18n['enterYourName'];
                    $bInputOK = false;
                }
            }

            if ($bInputOK) {
                // build array for language synchronisation
                $ar = [
                    'NEWENTRY' => $this->mi18n['NEWENTRY'],
                    'NEWENTRYTEXT' => $this->mi18n['NEWENTRYTEXT'],
                    'COMMENT' => $this->mi18n['COMMENT'],
                    'USER' => $this->mi18n['USER'],
                    'EMAIL' => $this->mi18n['EMAILADR'],
                    'ARTICLE' => $this->mi18n['INARTICLE']
                ];
                $this->articleForumColl->languageSync($ar);
                // persist comment
                $this->articleForumColl->insertValues(
                    $parentUserForumId,
                    $this->articleId,
                    $this->categoryId,
                    $this->languageId,
                    $this->userId,
                    $email,
                    $realname,
                    $forum,
                    $forumQuote
                );

                $this->messageTexts[] = $this->mi18n['yourArticleSaved'];
            } else {

                $this->template->assign('MESSAGES', $this->messageTexts);

                if ($this->isUserLoggedIn) {
                    // CON-2164 escape values
                    $this->currentEmail = conHtmlSpecialChars($this->currentEmail);
                    $this->currentRealname = conHtmlSpecialChars($this->currentRealname);
                    $this->template->assign('INPUT_EMAIL', $this->currentEmail . "<input type=\"hidden\" name=\"email\" value=\"$this->currentEmail\" />");
                    $this->template->assign('INPUT_REALNAME', $this->currentRealname . "<input type=\"hidden\" name=\"realname\" value=\"$this->currentRealname\" />");
                    $this->template->assign('INPUT_FORUM', $forum);
                } else {
                    // CON-2164 escape values
                    $email = conHtmlSpecialChars($email);
                    $realname = conHtmlSpecialChars($realname);
                    $this->template->assign('INPUT_EMAIL', "<input type=\"text\" name=\"email\" value=\"$email\" />");
                    $this->template->assign('INPUT_REALNAME', "<input type=\"text\" name=\"realname\" value=\"$realname\" />");
                    $this->template->assign('INPUT_FORUM', $forum);
                    $this->template->assign('INPUT_FORUM_QUOTE', $forumQuote);
                }

                if (cString::getStringLength($forumQuote) > 0) {
                    $this->template->assign('DISPLAY', 'display:block');
                    $this->template->assign('INPUT_FORUM_QUOTE', $forumQuote);
                } else {
                    $this->template->assign('DISPLAY', 'display:none');
                    $this->template->assign('INPUT_FORUM_QUOTE', '');
                }

                $this->template->assign('REALNAME', $this->mi18n['yourName']);
                $this->template->assign('EMAIL', $this->mi18n['yourMailAddress']);
                $this->template->assign('FORUM', $this->mi18n['yourArticle']);
                $this->template->assign('FORUM_QUOTE', $this->mi18n['quote']);
                $this->template->assign('IDCAT', $this->categoryId);
                $this->template->assign('IDART', $this->articleId);
                $this->template->assign('SAVE_FORUM', $this->mi18n['saveArticle']);
                $this->template->assign('USER_FORUM_PARENT', $parentUserForumId);

                $this->template->assign('CANCEL_FORUM', $this->mi18n['cancel']);
                $this->template->assign('CANCEL_LINK', "front_content.php?idart=$this->articleId");

                $this->template->assign('USERID', $this->userId);
                $this->template->assign('CONTENIDO', $contenido);

                // check for replied comments
                if ($parentUserForumId > 0) {
                    $content = $this->articleForumColl->selectNameAndNameByForumId($parentUserForumId);
                    $empty = !(count($content) > 0);

                    if (!$empty) {
                        $transTemplate = $this->mi18n['answerToQuote'];
                        $transTemplateAfter = $this->mi18n['from'];
                        $this->template->assign('FORUM_REPLYMENT', conHtmlSpecialChars($transTemplate) . '<br/>' . conHtmlSpecialChars($content['forum']) . "<br/><br/>" . conHtmlSpecialChars($transTemplateAfter) . ' ' . conHtmlSpecialChars($content['realname']));
                    } else {
                        $this->template->assign('FORUM_REPLYMENT', '');
                    }
                } else {
                    $this->template->assign('FORUM_REPLYMENT', '');
                }

                $this->isGenerated = false;
                // template for new entry
                $this->template->display('user_forum_new.tpl');
            }
        }
        return $bInputOK;
    }

    /**
     * displays all existing comments
     */
    private function listForum(): void
    {
        $deleting = (int) $this->isDeletingAllowed;
        $linkText = "$this->userId&deleting=$deleting&idart=$this->articleId";
        if ($this->isGenerated) {
            // fetch all comments for this article from db.
            $arrUserforum = $this->articleForumColl->getExistingForumFrontend($this->categoryId, $this->articleId, $this->languageId, true);

            if (count($arrUserforum) == 0) {
                $this->template->assign('MESSAGES', [$this->mi18n['noCommentsYet']]);
                $this->template->assign('FORUM_TEXT', $this->mi18n['articles']);
                $this->template->assign(conHtmlSpecialChars($this->mi18n['writeNewEntry']));
                if ($this->isForumEditingAllowed) {
                    $link = $linkText;
                    $this->template->assign('LINK_NEW_FORUM', $link);
                } else {
                    $this->template->assign('LINK_NEW_FORUM', $this->mi18n['noPosibleInputForArticle']);
                }
                $this->template->assign('LINKTEXT', $this->mi18n['writeNewEntry']);
                $this->template->display('user_forum_list_empty.tpl');
            } else {
                $this->template->assign('MESSAGES', $this->messageTexts);
                $this->template->assign('AMOUNT_forum', count($arrUserforum));
                $this->template->assign('FORUM_TEXT', $this->mi18n['articlesLabel']);

                $number = 1;
                $tplData = [];

                // build array for smarty
                foreach ($arrUserforum as $key => $value) {
                    $record = [];
                    $record['REALNAME'] = str_replace('\\', '', $value['realname']);
                    #$record['EMAIL'] = str_replace('\\', '', $value['email']);
                    $record['NUMBER'] = $number;
                    $number++;

                    // string manipulation for time
                    $arrTmp = explode(' ', $value['timestamp']);
                    $arrTmp2 = explode('-', $arrTmp[0]);
                    $ts = $arrTmp2[2] . '.' . $arrTmp2[1] . '.' . $arrTmp2[0] . ' ' . $this->mi18n['about'] . ' ';
                    $ts .= cString::getPartOfString($arrTmp[1], 0, 5) . ' ' . $this->mi18n['clock'];

                    $record['AM'] = $this->mi18n['AM'];
                    $record['WROTE_ON'] = $this->mi18n['wroteAt'];
                    $record['WRITE_EMAIL'] = $this->mi18n['emailToAuthor'];
                    $record['TIMESTAMP'] = $ts;

                    if (cString::getStringLength($value['forum_quote']) > 0) {
                        $record['FORUM_QUOTE'] = '<div class="forum_quote">' . $value['forum_quote'] . '</div>';
                    } else {
                        $record['FORUM_QUOTE'] = '';
                    }

                    $record['FORUM'] = str_replace('\\', '', $value['forum']);

                    if (($value['editedby'] != '') && ($value['editedat'] != '0000-00-00 00:00:00')) {
                        // string manipulation for edittime
                        $arrTmp = explode(' ', $value['editedat']);
                        $edittime = cString::getPartOfString($arrTmp[1], 0, 5);
                        $arrTmp2 = explode('-', $arrTmp[0]);
                        $editdate = $arrTmp2[2] . '.' . $arrTmp2[1] . '.' . $arrTmp2[0];

                        // displays information if the comment was edited in
                        // backend mode.
                        $tmp = $this->mi18n['articleWasEditAt'];

                        $userColl = new cApiUserCollection();
                        $user = $userColl->loadItem($value['editedby'])->get('username');

                        $edit_information = sprintf($tmp, $editdate, $edittime, conHtmlSpecialChars($user));
                        $record['EDIT_INFORMATION'] = "<br /><br /><em>$edit_information</em>";
                    }

                    // answers allowed or not.
                    if ($this->isQuoteEnabled) {
                        $record['REPLY'] = sprintf($linkText, $key);
                    } else {
                        $record['REPLY'] = NULL;
                    }

                    $record['REPLY_QUOTE'] = sprintf($linkText, $key, $key);
                    $record['LIKE'] = sprintf($linkText, $key, $value['like']);
                    $record['DISLIKE'] = sprintf($linkText, $key, $value['dislike']);
                    $record['FROM'] = $this->mi18n['from'];
                    $record['OPINION'] = $this->mi18n['sameOpinion'];
                    $record['LIKE_COUNT'] = $value['like'];
                    $record['DISLIKE_COUNT'] = $value['dislike'];
                    $record['PADDING'] = $value['level'] * 20;
                    $record['LINKTEXT'] = $this->mi18n['writeNewEntry'];
                    $record['REPLYTEXT'] = $this->mi18n['answers'];
                    $record['QUOTETEXT'] = $this->mi18n['replyQuote'];
                    $record['FORMID'] = $value['id_user_forum'];
                    $record['LINKBEGIN'] = '';
                    $record['LINKEND'] = '';
                    $record['MAILTO'] = '#';
                    $record['EMAIL'] = '';

                    $tplData[] = $record;
                }

                $this->template->assign('POSTS', $tplData);

                $sTemp = $this->mi18n['showHideArticles'];
                $sTemp = str_replace('___', count($arrUserforum), $sTemp);

                if ($this->isForumEditingAllowed) {
                    $tplOptionList = new cTemplate();
                    $tplOptionList->set('s', 'SHOW_forum', $sTemp);

                    $this->template->assign('SHOW_FORUM_OPTION', $tplOptionList->generate('templates/user_forum_option_list.tpl', 1));
                    $this->template->assign('LINKTEXT', $this->mi18n['writeNewEntry']);
                    $this->template->assign('LINK_NEW_FORUM', $linkText);
                } else {
                    $this->template->assign('LINK_NEW_FORUM', $this->mi18n['noPosibleInputForArticle']);
                }

                $this->template->assign('NUM_FORUM', count($arrUserforum));
                // template : list all entries
                $this->template->display('user_forum_list.tpl');
            }
        }
    }

    /**
     * generate view for new entries
     */
    private function newEntry()
    {
        if ($this->isForumEditingAllowed) {
            $this->template->assign('MESSAGES', $this->messageTexts);
            $idquote = cSecurity::toInteger($this->request['user_forum_quote'] ?? '0');

            if ($idquote > 0) {
                $content = $this->articleForumColl->selectNameAndNameByForumId($idquote);
                $empty = !(count($content) > 0);
                if (!$empty) {
                    $ar = $this->articleForumColl->getCommentContent($idquote);
                    $transTemplate = $this->mi18n['quoteFrom'];
                    $this->template->assign('INPUT_FORUM_QUOTE', $transTemplate . ' ' . $ar['name'] . "\n" . $ar['content']);
                } else {
                    $this->template->assign('INPUT_FORUM_QUOTE', '');
                }
            } else {
                $this->template->assign('INPUT_FORUM_QUOTE', '');
            }

            $replyId = cSecurity::toInteger($this->request['user_forum_parent'] ?? '0');

            if ($replyId > 0) {
                $content = $this->articleForumColl->selectNameAndNameByForumId($replyId);
                $empty = !(count($content) > 0);

                if (!$empty) {
                    // Quote answer content
                    $ar = $this->articleForumColl->getCommentContent($replyId);
                    $transTemplate = $this->mi18n['answerToQuote'];
                    $transTemplateContent = $ar['content'];
                    $transTemplateAfter = $this->mi18n['from'];
                    $transTemplateName = $ar['name'];
                    $this->template->assign('FORUM_REPLYMENT', conHtmlSpecialChars($transTemplate) . '<br/>' . $transTemplateContent . "<br/><br/>" . conHtmlSpecialChars($transTemplateAfter) . ' ' . conHtmlSpecialChars($transTemplateName));
                } else {
                    $this->template->assign('FORUM_REPLYMENT', '');
                }
            } else {
                $this->template->assign('FORUM_REPLYMENT', '');
            }

            if ($this->isModerationModeActive) {
                $this->template->assign('MODEMODETEXT', $this->mi18n['MODEMODETEXT']);
            }

            $this->template->assign('INPUT_EMAIL', "<input type=\"text\" name=\"email\" value=\"\" tabindex=\"2\" />");
            $this->template->assign('INPUT_REALNAME', "<input type=\"text\" name=\"realname\" value=\"\" tabindex=\"1\" />");
            $this->template->assign('INPUT_FORUM', '');
            $this->template->assign('REALNAME', $this->mi18n['yourName']);
            $this->template->assign('EMAIL', $this->mi18n['yourMailAddress']);
            $this->template->assign('FORUM', $this->mi18n['yourArticle']);
            $this->template->assign('FORUM_QUOTE', $this->mi18n['quote']);
            $this->template->assign('IDCAT', $this->categoryId);
            $this->template->assign('IDART', $this->articleId);
            $this->template->assign('SAVE_FORUM', $this->mi18n['saveArticle']);
            $this->template->assign('CANCEL_FORUM', $this->mi18n['cancel']);
            $this->template->assign('CANCEL_LINK', "front_content.php?idart=$this->articleId");
            $this->template->assign('USERID', $this->request['userid'] ?? '');
            $this->template->assign('DELETING', $this->request['deleting'] ?? '');
            $this->template->assign('CONTENIDO', $this->request['contenido'] ?? '');
            $this->template->assign('USER_FORUM_PARENT', $replyId);
            $this->template->display('user_forum_new.tpl');
        }
    }

    /**
     * this function sets a cookie when receiving a click on like/dislike -
     * buttons.
     * After the first click the user can't add likes/dislikes for the same
     * comment for a fixed time interval (value in cookie).
     */
    private function checkCookie(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $time = time();
        $params = session_get_cookie_params();
        $userForumId = cSecurity::toInteger($this->request['user_forum_id'] ?? '0');

        if ($this->action === 'dislike_forum' && isset($_COOKIE['cookie'][$ip][$userForumId][$this->action])) {
            $this->isCounterUsed = false;
        } elseif ($this->action == 'dislike_forum' && !isset($_COOKIE['cookie'][$ip][$userForumId][$this->action])) {
            setcookie(
                "cookie[" . $ip . "][" . $userForumId . "][" . $this->action . "]",
                '1',
                $time + 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
            $this->isCounterUsed = true;
        }
        if ($this->action === 'like_forum' && isset($_COOKIE['cookie'][$ip][$userForumId][$this->action])) {
            $this->isCounterUsed = false;
        } elseif ($this->action === 'like_forum' && !isset($_COOKIE['cookie'][$ip][$userForumId][$this->action])) {
            setcookie(
                "cookie[" . $ip . "][" . $userForumId . "][" . $this->action . "]",
                '1',
                $time + 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
            $this->isCounterUsed = true;
        }
    }

}
