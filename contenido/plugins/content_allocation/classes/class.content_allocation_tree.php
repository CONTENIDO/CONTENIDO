<?php

/**
 * This file contains the tree class for the plugin content allocation.
 *
 * @package    Plugin
 * @subpackage ContentAllocation
 * @author     Marco Jahn
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

plugin_include('repository', 'custom/FrontendNavigation.php');

/**
 * Tree class for content allocation
 *
 * @package    Plugin
 * @subpackage ContentAllocation
 */
class pApiTree
{
    /**
     * CONTENIDO Database
     */
    protected cDb $db;

    protected bool $isDebug = false;

    protected int $languageId = 1;

    protected int $clientId = 1;

    protected cApiUser $user;

    /**
     * @var array<int, bool> Key is idpica_alloc, and value is boolean (`true`).
     */
    protected array $treeStatus = [];

    protected string $uuid = '';

    protected array $_arrInFilters = ['htmlspecialchars', 'addslashes'];

    protected array $_arrOutFilters = ['stripslashes', 'htmldecode'];

    /**
     * pApiTree constructor
     *
     * @throws cDbException|cException
     */
    public function __construct(string $uuid)
    {
        $auth = cRegistry::getAuth();

        $this->db = cRegistry::getDb();
        $this->languageId = cRegistry::getLanguageId();
        $this->clientId= cRegistry::getClientId();
        $this->uuid = $uuid;
        $this->user = new cApiUser($auth->getUserId());
        $this->loadTreeStatus();
    }

    /**
     * Fetch tree
     *
     * @param bool $useTreeStatus (if true use expand/collapsed status of the tree, otherwise not)
     * @throws cDbException
     */
    public function fetchTree(mixed $parentId = false, int $level = 0, bool $useTreeStatus = true): bool|array
    {
        $parentId = $parentId === false ? 0 : cSecurity::toInteger($parentId);

        // fetch current lang category
        $sql = "SELECT * FROM `%s` WHERE `parentid` = %d ORDER BY `sortorder` ASC";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $parentId);

        $result_tmp = []; // tmp result array
        while ($this->db->nextRecord()) { // walk resultset
            $item = $this->fetchItemNameLang($this->db->f('idpica_alloc'));

            // If no translation founded, continue
            if ($item === false) {
                continue;
            }

            $itemStatus = 'expanded';

            if ($useTreeStatus) { # modified 27.10.2005
                if (array_key_exists($this->db->f('idpica_alloc'), $this->treeStatus)) {
                    $itemStatus = 'collapsed';
                }
            }

            $rs = [
                'idpica_alloc' => $this->db->f('idpica_alloc'),
                'parentid' => ($this->db->f('parentid') == null) ? false : $this->db->f('parentid'),
                'sortorder' => $this->db->f('sortorder'),
                'name' => $this->_outFilter($item['name']),
                'idlang' => $item['idlang'],
                'level' => $level,
                'status' => $itemStatus,
                'online' => $item['online'],
                'children' => [],
            ];

            $result_tmp[] = $rs; // append recordset
        }

        if (count($result_tmp) > 0) {
            $result = []; // result array

            foreach ($result_tmp as $rs) { // run results
                $children = $this->fetchTree(cSecurity::toInteger($rs['idpica_alloc']), ($level + 1), $useTreeStatus);
                if ($children !== false && $rs['status'] == 'expanded') {
                    $rs['children'] = $children;
                }
                $result[] = $rs;
            }
            return $result;
        } else {
            return false;
        }
    }

    /**
     * Fetch ContentAllocation tree
     * Consider offline/online status
     *
     * @created 21.11.2005 Willi Man
     *
     * @return array with ContentAllocation id's
     * @throws cDbException
     */
    public function fetchTreeIds(mixed $parentId = false, int $level = 0, bool $showOffline = false): array
    {
        $parentIdSql = $parentId === false ? 'IS NULL' : '= ' . cSecurity::toInteger($parentId);

        // fetch current lang category
        $sql = "SELECT * FROM `%s` WHERE `parentid` %s ORDER BY `sortorder` ASC";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $parentIdSql);

        if ($this->isDebug) {
            print "<!-- $sql -->";
        }

        $this->db->query($sql);

        $result_tmp = []; // tmp result array
        while ($this->db->nextRecord()) { // walk resultset
            $idPicaAlloc = cSecurity::toInteger($this->db->f('idpica_alloc'));
            $item = $this->fetchItemNameLang($idPicaAlloc);

            if ($showOffline || $item['online'] == 1) {
                $result_tmp[] = [
                    'idpica_alloc' => $idPicaAlloc
                ];
            }
        }

        if (count($result_tmp) > 0) {
            $result = []; // result array
            foreach ($result_tmp as $rs) { // run results
                $children = $this->fetchTreeIds($rs['idpica_alloc'], $level + 1, $showOffline);
                if (count($children)) {
                    $rs['children'] = $children;
                }
                $result[] = $rs;
            }
            return $result;
        }

        return [];
    }

    /**
     * Set tree status
     *
     * @param int $idpica_alloc
     * @throws cDbException|cException|cInvalidArgumentException
     */
    public function setTreeStatus($idpica_alloc): void
    {
        $idpica_alloc = cSecurity::toInteger($idpica_alloc);
        if (array_key_exists($idpica_alloc, $this->treeStatus)) { // expand
            unset($this->treeStatus[$idpica_alloc]);
        } else { // collapse
            $this->treeStatus[$idpica_alloc] = true;
        }
        $this->user->setProperty('expandstate', $this->uuid, serialize($this->treeStatus));
    }

    /**
     * Load tree status
     *
     * @throws cDbException|cException
     */
    public function loadTreeStatus(): void
    {
        $status = $this->user->getProperty('expandstate', $this->uuid);
        if ($status !== false) {
            $treeStatus = unserialize($status);
            $this->treeStatus = is_array($treeStatus) ? $treeStatus : [];
        }
    }

    /**
     * Fetch parent via idpica_alloc variable
     *
     * @param int $idpica_alloc
     * @return array|bool
     * @throws cDbException
     */
    public function fetchParent($idpica_alloc): bool|array
    {
        $sql = "SELECT `idpica_alloc` FROM `%s` WHERE `parentId` = %d";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $idpica_alloc);

        if ($this->db->nextRecord()) {
            return $this->fetchItem($this->db->f('idpica_alloc'));
        }

        return false;
    }

    /**
     * Old unused function
     */
    public function fetchParents()
    {
    }

    /**
     * Fetch level
     *
     * @throws cDbException
     */
    protected function fetchLevel(bool $parentId = false, bool $showOffline = false): array
    {
        // fetch current lang category
        $sql = "SELECT
                    tree.idpica_alloc, tree.parentid, tree.sortorder
                FROM
                    " . cDb::getTableName('pica_alloc') . " AS tree
                LEFT JOIN " . cDb::getTableName('pica_lang') . " AS treelang USING (idpica_alloc)";

        if ($parentId === false) { // fetch from root node
            $sql .= " WHERE tree.parentid IS NULL";
        } else { // fetch by given id
            $sql .= " WHERE tree.parentid = " . cSecurity::toInteger($parentId);
        }

        if ($showOffline === false) {
            $sql .= " AND treelang.online = 1";
        }

        $sql .= " ORDER BY sortorder ASC";

        $this->db->query($sql);

        $result_tmp = []; // tmp result array
        while ($this->db->nextRecord()) { // walk resultset
            $item = $this->fetchItemNameLang($this->db->f('idpica_alloc'));

            $itemStatus = 'expanded';
            if (array_key_exists($this->db->f('idpica_alloc'), $this->treeStatus)) {
                $itemStatus = 'collapsed';
            }

            $result_tmp[] = [
                'idpica_alloc' => $this->db->f('idpica_alloc'),
                'parentid' => ($this->db->f('parentid') == null) ? false : $this->db->f('parentid'),
                'sortorder' => $this->db->f('sortorder'),
                'name' => $this->_outFilter($item['name']),
                'idlang' => $item['idlang'],
                'level' => 0,
                'status' => $itemStatus,
                'online' => $item['online']
            ];
        }

        return $result_tmp;
    }

    /**
     * Store item into database
     *
     * @throws cDbException
     */
    public function storeItem(array $treeItem): array
    {
        $treeItem['idpica_alloc'] = cSecurity::toInteger($treeItem['idpica_alloc'] ?? '0');
        $treeItem['parentid'] = cSecurity::toInteger($treeItem['parentid'] ?? '0');
        $treeItem['name'] = $treeItem['name'] ?? '';

        if (!$treeItem['idpica_alloc']) { // insert
            $treeItem['sortorder'] = $this->fetchMaxOrder($treeItem['parentid']) + 1;

            if ($treeItem['parentid'] <= 0 || $treeItem['parentid'] == 'root') {
                $treeItem['parentid'] = 'NULL';
            }

            $treeItem['name'] = $this->_inFilter($treeItem['name']);

            $sql = $this->db->buildInsert(cDb::getTableName('pica_alloc'), [
                'parentid' => $treeItem['parentid'],
                'sortorder' => $treeItem['sortorder'],
            ]);
            $this->db->query($sql);

            $treeItem['idpica_alloc'] = cSecurity::toInteger($this->db->getLastInsertedId());
            $sql = $this->db->buildInsert(cDb::getTableName('pica_lang'), [
                'idpica_alloc' => $treeItem['idpica_alloc'],
                'idlang' => $this->languageId,
                'name' => $treeItem['name'],
            ]);
            $this->db->query($sql);

        } else { // update
            $treeItem['name'] = $this->_inFilter($treeItem['name']);

            $sql = "SELECT `idpica_alloc` FROM `%s` WHERE `idpica_alloc` = %d AND `idlang` = %d";
            $this->db->query($sql, cDb::getTableName('pica_lang'), $treeItem['idpica_alloc'], $this->languageId);

            if ($this->db->numRows() > 0) {
                // Update existing translation
                $sql = "UPDATE `%s` SET `name` = '%s' WHERE `idpica_alloc` = %d AND `idlang` = %d";
                $this->db->query($sql, cDb::getTableName('pica_lang'), $treeItem['name'], $treeItem['idpica_alloc'], $this->languageId);
            } else {
                // Get current online status for item
                $sql = "SELECT `online` FROM `%s` WHERE `idpica_alloc` = %d ORDER BY `idlang`";
                $this->db->query($sql, cDb::getTableName('pica_lang'), $treeItem['idpica_alloc']);

                if ($this->db->nextRecord()) {
                    $online_status = cSecurity::toInteger($this->db->f('online'));
                } else {
                    $online_status = 0;
                }

                // Insert new translation
                $sql = $this->db->buildInsert(cDb::getTableName('pica_lang'), [
                    'idpica_alloc' => $treeItem['idpica_alloc'],
                    'idlang' => $this->languageId,
                    'name' => $treeItem['name'],
                    'online' => $online_status
                ]);
                $this->db->query($sql);
            }
        }

        return $treeItem;
    }

    /**
     * Set status to online
     *
     * @param int $idpica_alloc
     * @throws cDbException
     */
    public function setOnline($idpica_alloc): void
    {
        $this->_switchOnOffline($idpica_alloc, 1);
    }

    /**
     * Set status to offline
     *
     * @param int $idpica_alloc
     * @throws cDbException
     */
    public function setOffline($idpica_alloc): void
    {
        $this->_switchOnOffline($idpica_alloc, 0);
    }

    /**
     * Set status to online or offline
     *
     * @param int $idpica_alloc
     * @param int $status 1 or 0
     * @throws cDbException
     */
    protected function _switchOnOffline($idpica_alloc, int $status): void
    {
        $status = in_array($status, [0, 1]) ? $status : 0;
        $sql = "UPDATE `%s` SET `online` = %d WHERE `idpica_alloc` = %d AND `idlang` = %d";
        $this->db->query($sql, cDb::getTableName('pica_lang'), $status, $idpica_alloc, $this->languageId);
    }

    /**
     * Move item up
     *
     * @param int $idpica_alloc
     * @throws cDbException
     */
    public function itemMoveUp($idpica_alloc): void
    {
        $treeItem = $this->fetchItem($idpica_alloc);
        $treeItem_old = $treeItem;
        $treeItem['sortorder']--;

        if ($treeItem['sortorder'] < $treeItem_old['sortorder']) {
            if ($treeItem['sortorder'] >= 1) {
                $this->decreaseOrder($treeItem['parentid'], (int) $treeItem_old['sortorder']);
                $this->increaseOrder($treeItem['parentid'], (int) $treeItem['sortorder']);
            } else {
                $treeItem['sortorder'] = $treeItem_old['sortorder'];
            }
        }

        $sql = "UPDATE `%s` SET `sortorder` = %d WHERE `idpica_alloc` = %d";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $treeItem['sortorder'], $idpica_alloc);
    }

    /**
     * Old unused function
     */
    public function itemMoveDown()
    {
    }

    /**
     * Delete content allocation item
     *
     * @param int $idpica_alloc
     * @throws cDbException
     */
    public function deleteItem($idpica_alloc): bool
    {
        $sql = "DELETE FROM `%s` WHERE `idpica_alloc` = %d";

        $this->db->query($sql, cDb::getTableName('pica_alloc'), $idpica_alloc);
        $this->db->query($sql, cDb::getTableName('pica_lang'), $idpica_alloc);
        $this->db->query($sql, cDb::getTableName('pica_alloc_con'), $idpica_alloc);

        return true;
    }

    /**
     * Get parentid and sort order
     *
     * @param int $idpica_alloc
     * @return array|bool
     * @throws cDbException
     */
    function fetchItem($idpica_alloc): bool|array
    {
        $sql = "SELECT `parentid`, `sortorder` FROM `%s` WHERE `idpica_alloc` = %d";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $idpica_alloc);

        $item = $this->fetchItemNameLang($idpica_alloc);

        if ($this->db->nextRecord()) {
            return [
                'idpica_alloc' => $idpica_alloc,
                'parentid' => ($this->db->f('parentid') == null) ? false : $this->db->f('parentid'),
                'sortorder' => $this->db->f('sortorder'),
                'name' => $item['name'],
                'idlang' => $item['idlang'],
                'online' => $item['online']
            ];
        }

        return false;
    }

    /**
     * Get name, id of language and online/offline status
     *
     * @param int $idpica_alloc
     * @return array|bool
     * @throws cDbException
     */
    public function fetchItemNameLang($idpica_alloc): bool|array
    {
        // temporary new db instance
        $db = cRegistry::getDb();

        $sql = "SELECT `name`, `idlang`, `online` FROM `%s` WHERE `idpica_alloc` = %d AND `idlang` = %d";
        $db->query($sql, cDb::getTableName('pica_lang'), $idpica_alloc, $this->languageId);

        if ($db->nextRecord()) {
            return [
                'name' => $this->_outFilter($db->f('name')),
                'idlang' => $db->f('idlang'),
                'online' => $db->f('online'),
            ];
        }

        return false;
    }

    /**
     * Get maximal sort order
     *
     * @param int|false|mixed $parentId
     * @throws cDbException
     */
    protected function fetchMaxOrder(mixed $parentId = false): int
    {
        if ($parentId == 'root') {
            $parentId = false;
        }
        $parentId = $parentId === false ? 0 : $parentId;

        $sql = "SELECT MAX(sortorder) AS max FROM `%s` WHERE `parentid` = %d";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $parentId);
        if ($this->db->nextRecord()) {
            return cSecurity::toInteger($this->db->f('max'));
        }

        return 0;
    }

    /**
     * Decrease order (value at database - 1)
     *
     * @param int|false|mixed $parentId
     * @param int $fromOrder
     * @throws cDbException
     */
    protected function decreaseOrder(mixed $parentId = false, int $fromOrder = 1): void
    {
        $parentIdSql = $parentId === false ? 'IS NULL' : '= ' . cSecurity::toInteger($parentId);
        $sql = "UPDATE `%s` SET `sortorder` = `sortorder` - 1 WHERE `sortorder` >= %d AND `parentid` %s";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $fromOrder, $parentIdSql);
    }

    /**
     * Increase order (value at database + 1)
     *
     * @param int|false|mixed $parentId
     * @param int $fromOrder
     * @throws cDbException
     */
    protected function increaseOrder(mixed $parentId = false, int $fromOrder = 1): void
    {
        $parentIdSql = $parentId === false ? 'IS NULL' : '= ' . cSecurity::toInteger($parentId);
        $sql = "UPDATE `%s` SET `sortorder` = `sortorder` + 1 WHERE `sortorder` >= %d AND `parentid` %s";
        $this->db->query($sql, cDb::getTableName('pica_alloc'), $fromOrder, $parentIdSql);
    }

    /**
     * Set method for filters
     */
    public function setFilters(array $arrInFilters = [], array $arrOutFilters = []): void
    {
        $this->_arrInFilters = $arrInFilters;
        $this->_arrOutFilters = $arrOutFilters;
    }

    /**
     * Get data from filters
     */
    protected function _inFilter(mixed $data): mixed
    {
        foreach ($this->_arrInFilters as $_function) {
            if (function_exists($_function)) {
                $data = $_function($data);
            }
        }

        return $data;
    }

    /**
     * Get data from filters
     */
    protected function _outFilter(mixed $data): mixed
    {
        foreach ($this->_arrOutFilters as $_function) {
            if (function_exists($_function)) {
                $data = $_function($data);
            }
        }

        return $data;
    }
}
