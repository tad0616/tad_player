<?php
use XoopsModules\Tadtools\Utility;
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
use XoopsModules\Tad_player\Tools;
if (!class_exists('XoopsModules\Tad_player\Tad_player')) {
    require XOOPS_ROOT_PATH . '/modules/tad_player/preloads/autoloader.php';
}

//區塊主函式 (影音播放器區塊1說明)
function tad_player($options)
{
    global $xoopsDB;

    if (empty($options[0])) {
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('tad_player') . ' ORDER BY rand() LIMIT 0,30';
    } elseif (0 === mb_strpos($options[0], 'pcsn')) {
        $sn = explode('_', $options[0]);
        $sql = 'select * from ' . $xoopsDB->prefix('tad_player') . " where pcsn='" . (int) ($sn[1] ?? 0) . "' order by rand() limit 0,30";
    } else {
        $psn = (int) $options[0];
        $sql = 'select * from ' . $xoopsDB->prefix('tad_player') . " where psn='$psn'";
    }

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    // ponytail: 隨機取 30 筆挑第一部可看的；受限影片占多數時可能回空，屆時改用 SQL 過濾
    do {
        $file = $xoopsDB->fetchArray($result);
    } while ($file and !Tools::can_view($file));
    if (empty($file)) {
        return ''; // 沒有影片（或指定的影片已刪除）
    }

    $autoplay = $options[1] !== 'true' ? 'false' : 'true';
    $loop = $options[2] !== 'true' ? 'false' : 'true';

    $block = Tools::play_code_player("block{$file['psn']}", $file, $file['psn'], 'single', $autoplay, $loop);
    return $block;
}

//區塊編輯函式
function tad_player_edit($options)
{
    global $xoopsDB;
    $seled0_0 = ('' == $options[0]) ? 'selected' : '';
    $chked1_0 = ('false' == $options[1]) ? 'checked' : '';
    $chked1_1 = ('true' == $options[1]) ? 'checked' : '';
    $chked2_0 = ('false' === $options[2]) ? 'checked' : '';
    $chked2_1 = ('true' === $options[2]) ? 'checked' : '';

    $sql = 'SELECT `a`.`psn`, `a`.`pcsn`, `a`.`title`, `b`.`title` FROM `' . $xoopsDB->prefix('tad_player') . '` AS `a` LEFT JOIN `' . $xoopsDB->prefix('tad_player_cate') . '` AS `b` ON `a`.`pcsn`=`b`.`pcsn` ORDER BY `a`.`post_date` DESC';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $select = "<select name='options[0]' class='my-input'>
    <option value='0'>" . _MB_TADPLAYER_RANDOM_PLAY . '</option>';
    $old_pcsn = 0;
    while (list($psn, $pcsn, $title, $cate_title) = $xoopsDB->fetchRow($result) ?: null) {
        $selected = ($options[0] == $psn) ? 'selected' : '';

        if ($old_pcsn != $pcsn) {
            $select .= "<option value='pcsn_{$pcsn}' $selected>[{$cate_title}] " . _MB_TADPLAYER_RANDOM_PLAY . "</option>\n";
            $old_pcsn = $pcsn;
        }
        $select .= "<option value='{$psn}' $selected>[{$cate_title}] {$title}</option>\n";
    }
    $select .= '</select>';

    $form = "
    <ol class='my-form'>
        <li class='my-row'>
            <lable class='my-label'>" . _MB_TADPLAYER_CATE . "</lable>
            <div class='my-content'>
                $select
            </div>
        </li>
        <li class='my-row'>
            <lable class='my-label'>" . _MB_TADPLAYER_AUTOPLAY . "</lable>
            <div class='my-content'>
                <input type='radio' $chked1_1 name='options[1]' value='true'>" . _MB_TADPLAYER_AUTOPLAY . "
                <input type='radio' $chked1_0 name='options[1]' value='false'>" . _MB_TADPLAYER_DONT_AUTOPLAY . "
            </div>
        </li>
        <li class='my-row'>
            <lable class='my-label'>" . _MB_TADPLAYER_REPEAT . "</lable>
            <div class='my-content'>
                <input type='radio' $chked2_1 name='options[2]' value='true'>" . _MB_TADPLAYER_REPEAT . "
                <input type='radio' $chked2_0 name='options[2]' value='false'>" . _MB_TADPLAYER_DONT_REPEAT . '
            </div>
        </li>
    </ol> ';

    return $form;
}
