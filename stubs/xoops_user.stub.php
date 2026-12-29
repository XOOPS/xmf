<?php

/**
 * PHPStan stub for XOOPS user and permission classes
 */

class XoopsUser extends XoopsObject
{
    /**
     * @return int
     */
    public function uid() {}

    /**
     * @return string
     */
    public function uname() {}

    /**
     * @return bool
     */
    public function isAdmin($module_id = null) {}

    /**
     * @return array
     */
    public function getGroups() {}
}

class XoopsGroupPermHandler extends XoopsObjectHandler
{
    /**
     * @param string $gperm_name
     * @param int $gperm_itemid
     * @param int|array $gperm_groupid
     * @param int $gperm_modid
     * @param bool $trueifadmin
     * @return bool
     */
    public function checkRight($gperm_name, $gperm_itemid, $gperm_groupid, $gperm_modid = 1, $trueifadmin = true) {}

    /**
     * @param string $gperm_name
     * @param int $gperm_itemid
     * @param int $gperm_groupid
     * @param int $gperm_modid
     * @return bool
     */
    public function addRight($gperm_name, $gperm_itemid, $gperm_groupid, $gperm_modid = 1) {}

    /**
     * @param int $gperm_modid
     * @param string|null $gperm_name
     * @param int|null $gperm_itemid
     * @return bool
     */
    public function deleteByModule($gperm_modid, $gperm_name = null, $gperm_itemid = null) {}

    /**
     * @param string $gperm_name
     * @param int $gperm_itemid
     * @param int $gperm_modid
     * @return array
     */
    public function getGroupIds($gperm_name, $gperm_itemid, $gperm_modid = 1) {}

    /**
     * @param string $gperm_name
     * @param int|array $gperm_groupid
     * @param int $gperm_modid
     * @return array
     */
    public function getItemIds($gperm_name, $gperm_groupid, $gperm_modid = 1) {}
}
