<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;

require_once dirname(dirname(__DIR__)) . '/mainfile.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_player\Tools')) {
    require __DIR__ . '/preloads/autoloader.php';
}

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

$op = Request::getString('op');
$psn = Request::getInt('psn');
$pcsn = Request::getInt('pcsn');

echo get_cate_options($pcsn, $psn);

function get_cate_options($pcsn = '', $def_psn = '')
{
    global $xoopsDB;

    if (!empty($pcsn) and !in_array($pcsn, Tools::chk_cate_power())) {
        return '';
    }

    $sql = 'SELECT `psn`, `title`, `enable_group` FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `pcsn` =? ORDER BY `sort`';
    $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $total = $xoopsDB->getRowsNum($result);

    $main = "<option value=''>" . _MD_TADPLAYER_PICK_A_VIDEO . '</option>';
    $sort = 1;
    while (list($psn, $title, $enable_group) = $xoopsDB->fetchRow($result) ?: null) {
        if (!Tools::can_view(['enable_group' => $enable_group])) {
            continue;
        }
        $selected = $def_psn == $psn ? 'selected' : '';
        $main .= "<option value='$psn' $selected>{$sort}. {$title}</option>";
        $sort++;
    }

    return $main;
}
