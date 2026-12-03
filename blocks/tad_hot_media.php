<?php

use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_player\Tools')) {
    require XOOPS_ROOT_PATH . '/modules/tad_player/preloads/autoloader.php';
}

//區塊主函式 (依人氣值挑出熱門影片)
function tad_hot_media($options)
{
    global $xoopsDB;

    $sql = 'SELECT `psn`, `pcsn`, `title`, `creator`, `location`, `image`, `info`, `uid`, `post_date`, `enable_group`, `counter` FROM `' . $xoopsDB->prefix('tad_player') . '` ORDER BY `counter` DESC LIMIT 0, ?';
    $result = Utility::query($sql, 'i', [$options[0]]) or Utility::web_error($sql, __FILE__, __LINE__);

    $i = 0;
    $block = [];

    $ok_cat = Tools::chk_cate_power();
    $mode   = in_array((string) ($options[1] ?? ''), ['0', '1', '2'], true) ? $options[1] : '0';
    // ponytail: 先 LIMIT 再過濾，受限影片多時顯示筆數會少於設定值
    while (list($psn, $pcsn, $title, $creator, $location, $image, $info, $uid, $post_date, $enable_group, $counter) = $xoopsDB->fetchRow($result) ?: null) {
        if ((!empty($pcsn) and !in_array($pcsn, $ok_cat)) or !Tools::can_view(['enable_group' => $enable_group])) {
            continue;
        }
        $block[$i]['psn'] = $psn;
        $block[$i]['title'] = $title;
        $block[$i]['location'] = $location;
        $block[$i]['creator'] = $creator;
        $block[$i]['mode'] = $mode;
        $block[$i]['info'] = $info;
        $block[$i]['uid'] = $uid;
        $block[$i]['post_date'] = $post_date;
        $block[$i]['enable_group'] = $enable_group;
        $block[$i]['counter'] = $counter;
        $i++;
    }

    return $block;
}

//區塊編輯函式
function tad_tad_hot_media_edit($options)
{
    $selected0 = '0' == $options[1] ? 'selected' : '';
    $selected1 = '1' == $options[1] ? 'selected' : '';
    $selected2 = '2' == $options[1] ? 'selected' : '';

    $form = "
    <ol class='my-form'>
        <li class='my-row'>
            <label class='my-label' for='thm_opt0'>" . _MB_TADPLAYER_DISPLAY_AMOUNT . "</label>
            <div class='my-content'>
                <input type='text' id='thm_opt0' class='my-input' name='options[0]' value='{$options[0]}' size='6'>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label' for='thm_opt1'>" . _MB_TADPLAYER_DISPLAY_MODE . "</label>
            <div class='my-content'>
                <select id='thm_opt1' name='options[1]' class='my-input'>
                    <option value='0' $selected0>" . _MB_TADPLAYER_DISPLAY_MODE_0 . "</option>
                    <option value='1' $selected1>" . _MB_TADPLAYER_DISPLAY_MODE_1 . "</option>
                    <option value='2' $selected2>" . _MB_TADPLAYER_DISPLAY_MODE_2 . '</option>
                </select>
            </div>
        </li>
    </ol>';

    return $form;
}
