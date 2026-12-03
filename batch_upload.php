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
            $idx = 0;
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

                $chk_id = 'batch_flv_' . $idx;
                $tr .= "<tr>
                <td><div class='form-check'><input type='checkbox' class='form-check-input' id='{$chk_id}' name='flv[{$name}]' value='{$file}' checked><label class='form-check-label' for='{$chk_id}'>{$name}</label></div></td>
                <td>{$file}</td>
                <td>{$image}{$image_form}</td>
                </tr>\n";
                $idx++;
            }
        }
    }

    if ($tr) {
        $caption = htmlspecialchars(_MD_TADPLAYER_BATCH_LIST_CAPTION, ENT_QUOTES, 'UTF-8');
        $main = "
        <form action='batch_upload.php' method='post' id='batchUploadForm' enctype='multipart/form-data'>
            <input type='hidden' name='op' value='import'>
            " . Utility::token_form('return') . "
            <div class='row mb-3 align-items-center'>
                <label class='col-sm-2 col-form-label text-sm-end' for='batch_pcsn'>" . _MD_TADPLAYER_BATCH_OF_CSN . "</label>
                <div class='col-sm-4'>
                    <select id='batch_pcsn' name='pcsn' size='1' class='form-select'>
                        $cate_select
                    </select>
                </div>
                <label class='col-sm-2 col-form-label text-sm-end' for='batch_new_pcsn'>" . _MD_TADPLAYER_BATCH_NEW_PCSN . "</label>
                <div class='col-sm-4'>
                    <input type='text' id='batch_new_pcsn' name='new_pcsn' class='form-control'>
                </div>
            </div>
            <div class='table-responsive' tabindex='0' aria-label='{$caption}'>
                <table class='table table-striped table-bordered table-hover'>
                    <caption style='caption-side: top;'>{$caption}</caption>
                    <thead>
                        <tr>
                            <th scope='col'>" . _MD_TADPLAYER_BATCH_COL_SELECT . "</th>
                            <th scope='col'>" . _MD_TADPLAYER_BATCH_COL_VIDEO . "</th>
                            <th scope='col'>" . _MD_TADPLAYER_BATCH_COL_IMAGE . "</th>
                        </tr>
                    </thead>
                    <tbody>
                        $tr
                    </tbody>
                </table>
            </div>
            <div class='text-center mt-3'>
                <button type='submit' class='btn btn-primary'>" . _MD_BATCH_SAVE . "</button>
            </div>
        </form>";
    } else {
        $main = "
        <div class='alert alert-info'>
        " . _MD_TADPLAYER_BATCH_UPLOAD_TO . "<code class='fw-bold text-danger-emphasis'>" . _TAD_PLAYER_BATCH_UPLOAD_DIR . '</code>
        </div>';
    }

    return $main;
}

//批次匯入
function tad_player_batch_import()
{
    global $xoopsDB, $xoopsUser, $xoopsModuleConfig;

    $pcsn = add_tad_player_cate();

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
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_player') . '` (`pcsn`, `title`, `creator`, `location`, `image`, `info`, `uid`, `post_date`, `enable_group`, `counter`, `content`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        // content 是 TEXT NOT NULL 無預設值，MySQL strict mode 下不給會 ERROR 1364
        Utility::query($sql, 'isssssissis', [$pcsn, tp_text($flv), $uid_name, $flv, '', tp_text($flv), $uid, $now, '', 0, '']) or Utility::web_error($sql, __FILE__, __LINE__);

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
