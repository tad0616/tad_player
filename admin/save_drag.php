<?php
use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
require dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
// 寫入只接受本站送出、帶 token 的 POST（Ztree 由 TadTools 帶入 token，影片排序由後台樣板帶入）
\XoopsModules\Tad_player\Tools::chk_same_origin_post(true);
$of_csn = (int) (str_replace('node-_', '', $_POST['of_csn']));
$pcsn = (int) (str_replace('node-_', '', $_POST['pcsn']));

if ($of_csn == $pcsn) {
    die(_MA_TREETABLE_MOVE_ERROR1 . '(' . date('Y-m-d H:i:s') . ')');
} elseif (chk_cate_path($pcsn, $of_csn)) {
    die(_MA_TREETABLE_MOVE_ERROR2 . '(' . date('Y-m-d H:i:s') . ')');
}

$sql = 'UPDATE `' . $xoopsDB->prefix('tad_player_cate') . '` SET `of_csn`=? WHERE `pcsn`=?';
Utility::query($sql, 'ii', [$of_csn, $pcsn]) or die('Reset Fail! (' . date('Y-m-d H:i:s') . ')');

echo _MA_TREETABLE_MOVE_OK . ' (' . date('Y-m-d H:i:s') . ')';

//檢查目的地編號是否在其子目錄下
function chk_cate_path($pcsn, $to_csn)
{
    global $xoopsDB;
    //抓出子目錄的編號
    $sql = 'SELECT `pcsn` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn`=?';
    $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($sub_csn) = $xoopsDB->fetchRow($result) ?: null) {
        if (chk_cate_path($sub_csn, $to_csn)) {
            return true;
        }
        if ($sub_csn == $to_csn) {
            return true;
        }
    }

    return false;
}
