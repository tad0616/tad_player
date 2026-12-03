<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;

require_once __DIR__ . '/header.php';
xoops_loadLanguage('batch', 'tad_player');

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

if (count($upload_powers) <= 0 or empty($xoopsUser)) {
    redirect_header(XOOPS_URL . '/user.php', 3, _MD_TADPLAYER_NO_UPLOAD_POWER);
}

$op = Request::getString('op');
$pcsn = Request::getInt('pcsn');

define('_TAD_PLAYER_BATCH_UPLOAD_DIR', XOOPS_ROOT_PATH . '/uploads/tad_player_batch_uploads/user_' . $xoopsUser->uid() . '/');

switch ($op) {
    case 'import':
        chk_upload_write((int) ($_POST['pcsn'] ?? 0));
        $pcsn = tad_player_batch_import();
        Tools::mk_list_json($pcsn);
        header("location:index.php?pcsn=$pcsn");
        break;

    default:
        echo tad_player_batch_upload_form();
        break;
}

//tad_player批次上傳表單
function tad_player_batch_upload_form()
{
    $cate_select = get_tad_player_cate_option(0, 0, 0, 1, false, 'upload');

    Utility::mk_dir(_TAD_PLAYER_BATCH_UPLOAD_DIR);
    $flv_arr = [];
    $tr      = '';
    if ($dh = opendir(_TAD_PLAYER_BATCH_UPLOAD_DIR)) {
        while (false !== ($file = readdir($dh))) {
            if (0 === mb_strpos($file, '.')) {
                continue;
            }

            $file = Utility::auto_charset($file, true);

            $f = explode('.', $file);
            //$filename=$f[0];
            foreach ($f as $ff) {
                $ext = mb_strtolower($ff);
            }
            $end = (mb_strlen($ext) + 1) * -1;
            $filename = mb_substr($file, 0, $end);

            if (in_array($ext, Tools::$ok_video_ext)) {
                $flv_arr['flv'][$filename] = $file;
            } elseif (in_array($ext, Tools::$ok_image_ext)) {
                $flv_arr['img'][$filename] = $file;
            }
        }
        closedir($dh);
        if (isset($flv_arr['flv'])) {
            foreach ($flv_arr['flv'] as $filename => $file) {
                // 檔名來自使用者放進批次目錄的檔案，輸出到 HTML 前一律跳脫
                $name = htmlspecialchars((string) $filename, ENT_QUOTES, 'UTF-8');
                $file = htmlspecialchars((string) $file, ENT_QUOTES, 'UTF-8');
                if (!empty($flv_arr['img'][$filename])) {
                    $image = htmlspecialchars((string) $flv_arr['img'][$filename], ENT_QUOTES, 'UTF-8');
                    $image_form = "<input type='hidden' name='img[{$name}]' value='{$image}'>";
                } else {
                    $image = $image_form = '';
                }

                $tr .= "<tr>
                <td class='title'><input type='checkbox' name='flv[{$name}]' value='{$file}' checked>{$name}</td>
                <td class='col'>$file</td>
                <td class='col'>{$image}{$image_form}</td>
                </tr>\n";
            }
        }
    }

    if ($tr) {
        $main = "
        <form action='batch_upload.php' method='post' id='myForm' enctype='multipart/form-data'>
        <input type='hidden' name='op' value='import'>
        " . Utility::token_form('return') . "
        <table class='table table-striped table-bordered table-hover'>
        <tr>
            <td class='title' nowrap>" . _MD_TADPLAYER_BATCH_OF_CSN . "</td>
            <td class='col' colspan=2><select name='pcsn' size=1 title='select category'>
            $cate_select
            </select>" . _MD_TADPLAYER_BATCH_NEW_PCSN . "<input type='text' name='new_pcsn' size='10'></td></tr>
            $tr
        <tr><td colspan=3 class='bar'><button type='submit' class='btn btn-primary'>" . _MD_BATCH_SAVE . '</button></td></tr>
        </table>
        </form>';
    } else {
        $main = "
        <div class='alert alert-info'>
        " . _MD_TADPLAYER_BATCH_UPLOAD_TO . "<span style='color:red;'>" . _TAD_PLAYER_BATCH_UPLOAD_DIR . '</span>
        </div>';
    }

    return $main;
}

//批次匯入
function tad_player_batch_import()
{
    global $xoopsDB, $xoopsUser, $xoopsModuleConfig;

    if (!empty($_POST['new_pcsn'])) {
        $pcsn = add_tad_player_cate();
    } else {
        $pcsn = (int) $_POST['pcsn'];
    }

    $uid = $xoopsUser->uid();
    $uid_name = tp_text(htmlspecialchars_decode(\XoopsUser::getUnameFromId($uid, 1), ENT_QUOTES)); // getUnameFromId 已跳脫過

    $now = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));
    foreach ((array) ($_POST['flv'] ?? []) as $filename => $flv) {
        // 只接受批次目錄內、副檔名在白名單的檔名，擋 ../ 路徑穿越
        $flv = basename((string) $flv);
        $ext = mb_strtolower(pathinfo($flv, PATHINFO_EXTENSION));
        if ('' === $flv or !in_array($ext, Tools::$ok_video_ext)) {
            continue;
        }
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_player') . '` (`pcsn`, `title`, `creator`, `location`, `image`, `info`, `uid`, `post_date`, `enable_group`, `counter`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'isssssissi', [$pcsn, tp_text($flv), $uid_name, $flv, '', tp_text($flv), $uid, $now, '', 0]) or Utility::web_error($sql, __FILE__, __LINE__);

        //取得最後新增資料的流水編號
        $psn = $xoopsDB->getInsertId();

        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `image`=? WHERE `psn`=?';
        Utility::query($sql, 'si', [$psn . '.png', $psn]) or Utility::web_error($sql, __FILE__, __LINE__);

        set_time_limit(0);
        ini_set('memory_limit', '50M');

        $flv = Utility::auto_charset($flv, false);

        if (rename(_TAD_PLAYER_BATCH_UPLOAD_DIR . $flv, Tools::_TAD_PLAYER_FLV_DIR . $psn . '_' . $flv)) {
            if (!empty($_POST['img'][$filename])) {
                $pic_file = _TAD_PLAYER_BATCH_UPLOAD_DIR . basename((string) $_POST['img'][$filename]);
                $pic_s_file = Tools::_TAD_PLAYER_IMG_DIR . 's_' . $psn . '.png';

                Utility::generateThumbnail($pic_file, $pic_s_file, 480);
                unlink($pic_file);
            }
        }
    }

    //刪除其他多餘檔案
    Utility::rrmdir(_TAD_PLAYER_BATCH_UPLOAD_DIR);

    return $pcsn;
}
