<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;
/*-----------引入檔案區--------------*/
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
require_once dirname(__DIR__) . '/function.php';
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
// 寫入只接受本站送出、帶 token 的 POST（Ztree 由 TadTools 帶入 token，影片排序由後台樣板帶入）
\XoopsModules\Tad_player\Tools::chk_same_origin_post(true);
$sort = 1;
foreach ((array) ($_POST['psn'] ?? []) as $sn) {
    $sn = (int) $sn;
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `sort`=? WHERE `psn`=?';
    Utility::query($sql, 'ii', [$sort, $sn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')');

    $sort++;
}

Tools::mk_list_json((int) ($_GET['pcsn'] ?? 0));

echo _TAD_SORTED . '(' . date('Y-m-d H:i:s') . ')';
