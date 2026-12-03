<?php
use Xmf\Request;
use XoopsModules\Tadtools\CkEditor;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\Wcag;
use XoopsModules\Tad_player\Tools;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'tad_player_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

if (count($upload_powers) <= 0 or empty($xoopsUser)) {
    redirect_header(XOOPS_URL . '/user.php', 3, _MD_TADPLAYER_NO_UPLOAD_POWER);
}

/*-----------執行動作判斷區----------*/
$op   = Request::getString('op');
$psn  = Request::getInt('psn');
$pcsn = Request::getInt('pcsn');

switch ($op) {
    //新增資料
    case 'insert_tad_player':
        chk_upload_write((int) ($_POST['pcsn'] ?? 0));
        $psn = insert_tad_player();
        header("location: play.php?psn=$psn");
        exit;

    //更新資料
    case 'update_tad_player':
        $file = chk_video_owner($psn);
        chk_upload_write((int) ($_POST['pcsn'] ?? 0), $file['pcsn']);
        update_tad_player($psn, $file);
        header("location: play.php?psn=$psn");
        exit;

    default:
        uploads_tabs($psn, $pcsn);
        $op = 'uploads_tabs';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------function區--------------*/
function uploads_tabs($psn = '', $pcsn = '')
{
    global $xoopsTpl;

    $op = (!isset($_REQUEST['op'])) ? '' : $_REQUEST['op'];
    if ('to_batch_upload' === $op) {
        $xoopsTpl->assign('show_to_batch_upload', true);
    } else {
        $xoopsTpl->assign('show_to_batch_upload', false);
    }
    tad_player_form($psn, $pcsn);
}

//tad_player編輯表單
function tad_player_form($psn = '', $pcsn = '')
{
    global $xoopsTpl;
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

    //抓取預設值
    if (!empty($psn)) {
        $DBV = chk_video_owner($psn);
    } else {
        $DBV = [];
    }

    //預設值設定

    $pcsn         = (!isset($DBV['pcsn'])) ? $pcsn : $DBV['pcsn'];
    $title        = (!isset($DBV['title'])) ? '' : $DBV['title'];
    $creator      = (!isset($DBV['creator'])) ? '' : $DBV['creator'];
    $location     = (!isset($DBV['location'])) ? '' : $DBV['location'];
    $image        = (!isset($DBV['image'])) ? '' : $DBV['image'];
    $enable_group = (!isset($DBV['enable_group'])) ? [] : explode(',', $DBV['enable_group']);
    $content      = (!isset($DBV['content'])) ? '' : $DBV['content'];
    $youtube      = (!isset($DBV['youtube'])) ? '' : $DBV['youtube'];

    $CkEditor = new CkEditor('tad_player', 'content', $content);
    $CkEditor->setHeight(200);
    $editor = $CkEditor->render();

    $cate_select = get_tad_player_cate_option(0, 0, $pcsn, 1, false, 'upload', $DBV['pcsn'] ?? 0);

    $logo_col = false;

    //可見群組
    $memberHandler = xoops_getHandler('member');
    $group_arr     = $memberHandler->getGroupList();
    $xoopsTpl->assign('group_arr', $group_arr);
    $xoopsTpl->assign('enable_group', $enable_group);
    // Smarty 5 不能把未註冊的 in_array 當修飾器，樣板改用鍵查詢
    $xoopsTpl->assign('enable_checked', array_flip($enable_group));

    $op = (empty($psn)) ? 'insert_tad_player' : 'update_tad_player';

    $selected_link = $selected_local = $selected_youtube = $selected_img_local = $selected_img_link = '';
    if (0 === mb_strpos($location, 'http')) {
        $hide = "$('#flv_youtube').hide();
        $('#flv_local').hide();";
        $selected_link = 'selected';
    } elseif (!empty($location) and empty($youtube)) {
        $hide = "$('#flv_youtube').hide();
        $('#flv_link').hide();";
        $selected_local = 'selected';
    } else {
        $hide = "$('#flv_local').hide();
        $('#flv_link').hide();
        $('#thumb_config').hide();
        ";
        $selected_youtube = 'selected';
    }

    if (0 === mb_strpos($image, 'http')) {
        $hide_img          = "$('#img_local').hide();";
        $selected_img_link = 'selected';
    } else {
        $hide_img           = "$('#img_link').hide();";
        $selected_img_local = 'selected';
    }

    $xoopsTpl->assign('cate_select', $cate_select);
    $xoopsTpl->assign('hide', $hide);
    $xoopsTpl->assign('hide_img', $hide_img);
    $xoopsTpl->assign('title', $title);
    $xoopsTpl->assign('selected_local', $selected_local);
    $xoopsTpl->assign('selected_link', $selected_link);
    $xoopsTpl->assign('selected_youtube', $selected_youtube);
    $xoopsTpl->assign('location', $location);
    $xoopsTpl->assign('youtube', $youtube);
    $xoopsTpl->assign('selected_img_local', $selected_img_local);
    $xoopsTpl->assign('selected_img_link', $selected_img_link);
    $xoopsTpl->assign('image', $image);
    $xoopsTpl->assign('logo_col', $logo_col);
    $xoopsTpl->assign('creator', $creator);
    $xoopsTpl->assign('enable_group', $enable_group);
    $xoopsTpl->assign('editor', $editor);
    $xoopsTpl->assign('next_op', $op);
    $xoopsTpl->assign('psn', $psn);
    Utility::token_form();
}

//新增資料到tad_player中
function insert_tad_player()
{
    global $xoopsDB, $xoopsUser;

    // 先驗證 YouTube 網址，不合法時在建立任何資料（含新分類）之前就中止
    $youtube = tp_youtube($_POST['youtube'] ?? '');

    if (!empty($_FILES['location']['name'])) {
        tp_chk_video_ext($_FILES['location']['name']);
    }
    $pcsn = add_tad_player_cate();

    $uid          = $xoopsUser->uid();
    $enable_group = empty($_POST['enable_group']) ? '' : implode(',', (array) $_POST['enable_group']);

    //$now=xoops_getUserTimestamp(time());

    if (empty($_FILES['location']['name']) and !empty($_POST['location'])) {
        $location = tp_location($_POST['location']);
    } else {
        $location = basename((string) ($_FILES['location']['name'] ?? ''));
    }
    $location = mb_strtolower($location);

    $image_url = tp_public_url($_POST['image'] ?? '');

    if ('' !== $image_url) {
        $image = $image_url;
    } elseif ('' !== $youtube) {
        $youtube_id = Tools::getYTid($youtube);

        $url      = "https://www.youtube.com/oembed?url=https://www.youtube.com/watch?v={$youtube_id}&format=json";
        $contents = Utility::vita_get_url_content($url);

        $ytb = $contents ? json_decode($contents, true) : [];
        /*
        $thumbnail_width = 480;
        $title = 王心凌 Cyndi Wang 變成陌生人 官方HD MV;
        $type = video;
        $provider_name = YouTube;
        $provider_url = https://www.youtube.com/;
        $thumbnail_height = 360;
        $width = 480;
        $height = 270;
        $html = <iframe width="480" height="270" src="https://www.youtube.com/embed/3B4fyi-xXzo?feature=oembed" frameborder="0" allowfullscreen></iframe>;
        $author_name = universaltwn;
        $version = 1.0;
        $author_url = https://www.youtube.com/user/universaltwn;
        $thumbnail_url = https://i4.ytimg.com/vi/3B4fyi-xXzo/hqdefault.jpg;
         */
        // $_POST['height'] = round(($ytb['height'] / $ytb['width']) * $_POST['width']);
        // oEmbed 失敗（影片不公開、連不上）時 $ytb 是空陣列
        $image = $ytb['thumbnail_url'] ?? '';
        if (empty($_POST['title'])) {
            $_POST['title'] = $ytb['title'] ?? '';
        }

        if (empty($_POST['creator'])) {
            $_POST['creator'] = $ytb['author_name'] ?? '';
        }
    } else {
        $image = '';
    }

    if (!empty($_POST['title'])) {
        $title = tp_text($_POST['title']);
    } else {
        $title = tp_text(basename($location));
    }

    $creator   = tp_text($_POST['creator'] ?? '');
    $content   = (string) ($_POST['content'] ?? '');
    $content   = removeEmoji($content);
    $content   = tp_purify(Wcag::amend($content));
    $logo_name = basename((string) ($_POST['logo_name'] ?? ''));
    $image     = $image ? $image : '';

    $now = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_player') . '` (`pcsn`, `title`, `creator`, `location`, `image`, `info`, `uid`, `post_date`, `enable_group`, `counter`, `content`, `youtube`, `logo`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)';
    Utility::query($sql, 'isssssisssss', [$pcsn, $title, $creator, $location, $image, tp_text($location), $uid, $now, $enable_group, $content, $youtube, $logo_name]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $psn = $xoopsDB->getInsertId();

    //上傳影片
    if (!empty($_FILES['location']['name'])) {
        upload_flv($psn);
    }

    //上傳圖檔
    if (!empty($_FILES['image']['name'])) {
        upload_pic($psn, true);
    } elseif (!empty($youtube)) {
        $youtube_id = Tools::getYTid($youtube);
        $image      = "https://i3.ytimg.com/vi/{$youtube_id}/0.jpg";
        $pic_s_file = Tools::_TAD_PLAYER_IMG_DIR . 's_' . $psn . '.png';
        tp_remote_thumb($image, $pic_s_file);
    } elseif ('' !== $image_url) {
        $pic_s_file = Tools::_TAD_PLAYER_IMG_DIR . 's_' . $psn . '.png';
        tp_remote_thumb($image_url, $pic_s_file);
    }

    if (!empty($_FILES['logo']['name'])) {
        upload_logo($psn);
    }

    Tools::mk_list_json($pcsn);

    return $psn;
}

//更新tad_player某一筆資料
function update_tad_player($psn = '', $file = [])
{
    global $xoopsDB;

    $youtube = tp_youtube($_POST['youtube'] ?? '');

    if (!empty($_FILES['location']['name'])) {
        tp_chk_video_ext($_FILES['location']['name']);
    }
    $pcsn = add_tad_player_cate();

    // 封面預設沿用資料庫現值；表單回送的本機檔名（如 12.png）不是網址，不能因此清空
    $image        = (string) $file['image'];
    $posted_image = trim((string) ($_POST['image'] ?? ''));

    //上傳圖檔
    if (!empty($_FILES['image']['name'])) {
        upload_pic($psn, true);
        $image = "{$psn}.png";
    } elseif ('' !== $youtube) {
        $youtube_id = Tools::getYTid($youtube);
        $image      = "https://i3.ytimg.com/vi/{$youtube_id}/0.jpg";
        $pic_s_file = Tools::_TAD_PLAYER_IMG_DIR . 's_' . $psn . '.png';
        tp_remote_thumb($image, $pic_s_file);
        // $image_sql = ", image = '{$image}'";
    } elseif ('' !== $posted_image && $posted_image !== $image && '' !== ($image_url = tp_public_url($posted_image))) {
        // 只有使用者改了圖片網址才重新抓取（並做 SSRF 檢查）
        $pic_s_file = Tools::_TAD_PLAYER_IMG_DIR . 's_' . $psn . '.png';
        tp_remote_thumb($image_url, $pic_s_file);
        $image = $image_url;
    }

    // if (!empty($_POST['location'])) {
    //     $location_sql = ", location = '{$_POST['location']}', youtube=''";
    // } elseif (!empty($_POST['youtube'])) {
    //     $location_sql = ", location = '', youtube='{$_POST['youtube']}'";
    // } else {
    //     $location_sql = '';
    // }

    // 有換新檔時先保留舊位址，upload_flv() 成功後才改成實際存檔名並刪除舊檔
    $new_file = !empty($_FILES['location']['name']);
    $posted   = trim((string) ($_POST['location'] ?? ''));
    // 沒改位址就保留原值（舊資料可能是 rtmp:// 等現已不接受的格式）
    $location = ($new_file or $posted === (string) $file['location']) ? (string) $file['location'] : tp_location($posted);

    if (!empty($_POST['title'])) {
        $title = tp_text($_POST['title']);
    } else {
        $title = tp_text(basename($new_file ? (string) $_FILES['location']['name'] : $location));
    }

    $enable_group = empty($_POST['enable_group']) ? '' : (string) implode(',', (array) $_POST['enable_group']);

    $creator   = tp_text($_POST['creator'] ?? '');
    $content   = (string) ($_POST['content'] ?? '');
    $content   = removeEmoji($content);
    $content   = tp_purify(Wcag::amend($content));
    $logo_name = basename((string) ($_POST['logo_name'] ?? ''));
    $width     = (int) ($_POST['width'] ?? 0);
    $height    = (int) ($_POST['height'] ?? 0);

    //$now=xoops_getUserTimestamp(time());
    $now = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `pcsn`=?, `title`=?, `creator`=?, `location`=?, `youtube`=?, `image`=?, `post_date`=?, `enable_group`=?, `width`=?, `height`=? , `content`=?, `logo`=? WHERE `psn`=?';
    Utility::query($sql, 'isssssssiissi', [$pcsn, $title, $creator, $location, $youtube, $image, $now, $enable_group, $width, $height, $content, $logo_name, $psn]) or Utility::web_error($sql);

    //上傳影片（在主 UPDATE 之後，才不會被覆寫回舊位址）
    if ($new_file) {
        upload_flv($psn, (string) $file['location']);
    }

    if (!empty($_FILES['logo']['name'])) {
        upload_logo($psn);
    }

    Tools::mk_list_json($pcsn);

    return $psn;
}

//上傳影片；$old_location 為 null 表示新增，字串表示更新（成功後刪除舊檔）
function upload_flv($psn = '', $old_location = null)
{
    global $xoopsDB;
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';
    set_time_limit(0);
    ini_set('memory_limit', '50M');
    $flv_handle = new \Verot\Upload\Upload($_FILES['location'], 'zh_TW');
    if ($flv_handle->uploaded) {
        // 副檔名長度不固定（webm、m4a…），用 pathinfo 取主檔名
        $name                           = pathinfo((string) $_FILES['location']['name'], PATHINFO_FILENAME);
        $flv_handle->file_safe_name     = false;
        $flv_handle->auto_create_dir    = true;
        $flv_handle->file_new_name_body = mb_strtolower("{$psn}_{$name}");
        $flv_handle->process(Tools::_TAD_PLAYER_FLV_DIR);
        if ($flv_handle->processed) {
            // location 存實際檔名去掉 "{psn}_" 前綴，與播放、刪除時組出的路徑一致
            $location = mb_substr((string) $flv_handle->file_dst_name, mb_strlen("{$psn}_"));
            $flv_handle->clean();

            $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `location`=? WHERE `psn`=?';
            Utility::query($sql, 'si', [$location, $psn]) or Utility::web_error($sql, __FILE__, __LINE__);

            $old_location = basename((string) $old_location);
            if ('' !== $old_location && $old_location !== $location) {
                $old_file = Tools::_TAD_PLAYER_FLV_DIR . "{$psn}_{$old_location}";
                is_file($old_file) && unlink($old_file);
            }

            return true;
        }
        // 只有新增失敗才刪掉剛建立的資料列；更新失敗保留原紀錄
        if (null === $old_location) {
            $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `psn`=?';
            Utility::query($sql, 'i', [$psn]) or Utility::web_error($sql, __FILE__, __LINE__);
        }
        redirect_header($_SERVER['PHP_SELF'], 3, 'Error:' . $flv_handle->error);

    }
}

//上傳圖檔
function upload_pic($psn = '', $update_sql = false)
{
    global $xoopsDB;
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';
    set_time_limit(0);
    ini_set('memory_limit', '50M');

    if (file_exists(Tools::_TAD_PLAYER_IMG_DIR . "/{$psn}.png")) {
        unlink(Tools::_TAD_PLAYER_IMG_DIR . "/{$psn}.png");
    }

    if (file_exists(Tools::_TAD_PLAYER_IMG_DIR . "/s_{$psn}.png")) {
        unlink(Tools::_TAD_PLAYER_IMG_DIR . "/s_{$psn}.png");
    }

    $img_handle = new \Verot\Upload\Upload($_FILES['image'], 'zh_TW');
    if ($img_handle->uploaded) {
        //$name=substr($_FILES['image']['name'],0,-4);
        $img_handle->allowed            = Tools::$ok_image_mime;
        $img_handle->file_safe_name     = false;
        $img_handle->file_new_name_body = (string) ($psn);
        $img_handle->image_convert      = 'png';
        $img_handle->image_resize       = true;
        $img_handle->image_x            = 1024;
        $img_handle->image_ratio_y      = true;
        $img_handle->process(Tools::_TAD_PLAYER_IMG_DIR);
        if (!$img_handle->processed) {
            redirect_header($_SERVER['PHP_SELF'], 3, 'Error:' . $img_handle->error);
        }

        //製作縮圖（process() 結束會 init() 重設所有設定，白名單要重設，否則縮圖會放行 SVG 等 image/*）
        $img_handle->allowed            = Tools::$ok_image_mime;
        $img_handle->file_safe_name     = false;
        $img_handle->file_new_name_body = "s_{$psn}";
        $img_handle->image_convert      = 'png';
        $img_handle->image_resize       = true;
        $img_handle->image_x            = 480;
        $img_handle->image_ratio_y      = true;
        $img_handle->process(Tools::_TAD_PLAYER_IMG_DIR);
        $img_handle->auto_create_dir = true;
        if ($img_handle->processed) {
            if ($update_sql) {
                $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '`
                SET `image` = ?
                WHERE `psn` = ?';
                $params = ["{$psn}.png", $psn];

                Utility::query($sql, 'si', $params) or Utility::web_error($sql, __FILE__, __LINE__);

            }

            $img_handle->clean();

            return true;
        }
        redirect_header($_SERVER['PHP_SELF'], 3, 'Error:' . $img_handle->error);
    }
}

//上傳logo圖檔
function upload_logo($psn = '')
{
    global $xoopsDB;
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';
    set_time_limit(0);
    ini_set('memory_limit', '50M');

    if (file_exists(Tools::_TAD_PLAYER_UPLOAD_DIR . "/logo/{$psn}.png")) {
        unlink(Tools::_TAD_PLAYER_UPLOAD_DIR . "/logo/{$psn}.png");
    }

    $img_handle = new \Verot\Upload\Upload($_FILES['logo'], 'zh_TW');
    if ($img_handle->uploaded) {
        //$name=substr($_FILES['image']['name'],0,-4);
        $img_handle->allowed            = Tools::$ok_image_mime;
        $img_handle->file_safe_name     = false;
        $img_handle->file_new_name_body = (string) ($psn);
        $img_handle->image_convert      = 'png';
        $img_handle->process(XOOPS_ROOT_PATH . '/uploads/tad_player/logo');
        $img_handle->auto_create_dir = true;
        if ($img_handle->processed) {
            $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '`
            SET `logo` = ?
            WHERE `psn` = ?';
            $params = ["{$psn}.png", $psn];

            Utility::query($sql, 'si', $params) or Utility::web_error($sql, __FILE__, __LINE__);

            $img_handle->clean();

            return true;
        }
        redirect_header($_SERVER['PHP_SELF'], 3, 'Error:' . $img_handle->error);
    }
}

// 移除表情圖
function removeEmoji($text)
{

    $clean_text = "";

    // Match Emoticons
    $regexEmoticons = '/[\x{1F600}-\x{1F64F}]/u';
    $clean_text     = preg_replace($regexEmoticons, '', $text);

    // Match Miscellaneous Symbols and Pictographs
    $regexSymbols = '/[\x{1F300}-\x{1F5FF}]/u';
    $clean_text   = preg_replace($regexSymbols, '', $clean_text);

    // Match Transport And Map Symbols
    $regexTransport = '/[\x{1F680}-\x{1F6FF}]/u';
    $clean_text     = preg_replace($regexTransport, '', $clean_text);

    // Match Miscellaneous Symbols
    $regexMisc  = '/[\x{2600}-\x{26FF}]/u';
    $clean_text = preg_replace($regexMisc, '', $clean_text);

    // Match Dingbats
    $regexDingbats = '/[\x{2700}-\x{27BF}]/u';
    $clean_text    = preg_replace($regexDingbats, '', $clean_text);

    return $clean_text;
}
