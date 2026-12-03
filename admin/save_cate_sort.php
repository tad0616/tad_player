<?php
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
require dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
// 寫入只接受本站送出的 POST（排序、拖曳都由 TadTools 的 JS 以 $.post 送出，不帶 token）
\XoopsModules\Tad_player\Tools::chk_same_origin_post();
$pcsn = (int) $_POST['pcsn'];
$sort = (int) $_POST['sort'];
$sql = 'UPDATE `' . $xoopsDB->prefix('tad_player_cate') . '` SET `sort`=? WHERE `pcsn`=?';
Utility::query($sql, 'ii', [$sort, $pcsn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')');

echo _TAD_SORTED . "(" . date("Y-m-d H:i:s") . ")";
