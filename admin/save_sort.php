<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;
/*-----------引入檔案區--------------*/
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/function.php';
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
// 寫入只接受本站送出的 POST（排序、拖曳都由 TadTools 的 JS 以 $.post 送出，不帶 token）
\XoopsModules\Tad_player\Tools::chk_same_origin_post();
$sort = 1;
foreach ((array) ($_POST['psn'] ?? []) as $sn) {
    $sn = (int) $sn;
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `sort`=? WHERE `psn`=?';
    Utility::query($sql, 'ii', [$sort, $sn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')');

    $sort++;
}

Tools::mk_list_json((int) ($_GET['pcsn'] ?? 0));

echo _TAD_SORTED . '(' . date('Y-m-d H:i:s') . ')';
