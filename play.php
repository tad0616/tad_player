<?php
use Xmf\Request;
use XoopsModules\Tadtools\StarRating;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'tad_player_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

/*-----------執行動作判斷區----------*/
$op       = Request::getString('op');
$psn      = Request::getInt('psn');
$pcsn     = Request::getInt('pcsn');
$col_sn   = Request::getInt('col_sn');
$rank     = Request::getInt('rank');

switch ($op) {
    case 'delete_tad_player_file':
        chk_post_token();
        delete_tad_player($psn);
        header("location:index.php?pcsn=$pcsn");
        exit;

    case 'save_rating':
        // StarRating::save_rating() 會把 mod_name 串進資料表名、rank 原樣輸出，參數一律由模組固定
        // TadTools 的評分 $.post 不帶 token，先以同源檢查擋 CSRF
        Tools::chk_same_origin_post();
        if (!$xoopsUser or empty($xoopsModuleConfig['use_star_rating'])
            or $rank < 1 or $rank > 10 or !can_view_video(Tools::get_tad_player($col_sn))) {
            exit;
        }
        StarRating::save_rating('tad_player', 'psn', $col_sn, $rank);
        exit;

    default:
        if (empty($psn)) {
            header('location:index.php');
            exit;
        }
        play($psn);
        $op = 'play';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('tad_player_adm', $tad_player_adm);
$xoopsTpl->assign('isUploader', $isUploader);
$xoopsTpl->assign('psn', $psn);
$xoopsTpl->assign('select', get_cate_play($psn));
$xoopsTpl->assign('push', Utility::push_url($xoopsModuleConfig['use_social_tools']));

require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------function區--------------*/

//播放
function play($get_psn = '')
{
    global $xoopsModuleConfig, $xoopsTpl, $xoTheme;

    $file = Tools::get_tad_player($get_psn);
    if (!can_view_video($file)) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }

    add_counter($get_psn);

    $play_code = Tools::play_code_player("file{$get_psn}", $file, $get_psn, 'single');

    $all['pcsn'] = $file['pcsn'];

    $info = $file['info'];

    if (empty($info)) {
        $info = xoops_substr(strip_tags($file['content']), 0, 100);
    }

    if (empty($info)) {
        $info = $file['creator'] . ' ' . $file['post_date'];
    }

    Utility::get_jquery(true);

    // og meta 屬性值：舊資料可能未跳脫，輸出前再跳脫一次（不重複編碼）
    $info          = htmlspecialchars((string) $info, ENT_QUOTES, 'UTF-8', false);
    $file['title'] = htmlspecialchars((string) $file['title'], ENT_QUOTES, 'UTF-8', false);

    // 縮圖一律是 s_{psn}.png（upload_pic／generateThumbnail 產生），不拼 image 欄位，避免帶入上傳檔名；外部圖片用原網址
    $og_image = 0 === mb_strpos((string) $file['image'], 'http') ? $file['image'] : Tools::_TAD_PLAYER_IMG_URL . "s_{$get_psn}.png";
    $og_image = htmlspecialchars($og_image, ENT_QUOTES, 'UTF-8');
    $width    = (int) $file['width'];
    $height   = (int) $file['height'];

    $xoops_module_header = "
    <meta property=\"og:title\" content=\"{$file['title']}\">
    <meta property=\"og:description\" content=\"{$info}\">
    <meta property=\"og:image\" content=\"{$og_image}\">
    <meta property=\"og:video\" content=\"" . XOOPS_URL . "/modules/tad_player/play.php?psn=$get_psn\">
    <meta name=\"video_height\" content=\"{$height}\">
    <meta name=\"video_width\" content=\"{$width}\">
    <meta name=\"video_type\" content=\"application/x-shockwave-flash\">
    ";

    $star_rating = '';
    if ($xoopsModuleConfig['use_star_rating']) {
        $StarRating = new StarRating('tad_player', '10', '', 'simple');
        $StarRating->add_rating(XOOPS_URL . '/modules/tad_player/play.php', 'psn', $get_psn);
        $star_rating = $StarRating->render();
        $star_rating .= "<div id='rating_psn_{$get_psn}'></div>";
    }

    $xoopsTpl->assign('title', $file['title']);

    $xoopsTpl->assign('media', $play_code);
    $xoopsTpl->assign('content', $file['content']);
    if (is_object($xoTheme)) {
        // 佈景 renderMetas() 會自行跳脫，先還原實體避免顯示成 &amp;
        $xoTheme->addMeta('meta', 'keywords', htmlspecialchars_decode($file['title'], ENT_QUOTES));
        $xoTheme->addMeta('meta', 'description', htmlspecialchars_decode($info, ENT_QUOTES));
    } else {
        $xoopsTpl->assign('xoops_meta_keywords', $file['title']);
        $xoopsTpl->assign('xoops_meta_description', $info);
    }

    $xoopsTpl->assign('xoops_module_header', $xoops_module_header);
    $xoopsTpl->assign('xoops_pagetitle', $file['title']);
    $xoopsTpl->assign('star_rating', $star_rating);
    $xoopsTpl->assign('pcsn', $file['pcsn']);
    $xoopsTpl->assign('can_edit', can_edit_video($file));
    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->setVar('method', 'post');
    $token = $GLOBALS['xoopsSecurity']->createToken();
    $SweetAlert2->render("delete_tad_player_file_func", "play.php?op=delete_tad_player_file&pcsn={$file['pcsn']}&XOOPS_TOKEN_REQUEST={$token}&psn=", 'psn');

}

//找出選單
function get_cate_play($get_psn = '')
{
    global $xoopsDB, $xoopsTpl;
    $file = Tools::get_tad_player($get_psn);

    $sql    = 'SELECT `a`.`psn`, `a`.`title`, `b`.`title`, `a`.`enable_group` FROM `' . $xoopsDB->prefix('tad_player') . '` AS `a` LEFT JOIN `' . $xoopsDB->prefix('tad_player_cate') . '` AS `b` ON `a`.`pcsn` = `b`.`pcsn` WHERE `a`.`pcsn` = ? ORDER BY `a`.`sort`, `a`.`post_date` DESC';
    $result = Utility::query($sql, 'i', [$file['pcsn']]) or Utility::web_error($sql, __FILE__, __LINE__);

    $option = '';
    while (list($psn, $title, $cate_title, $enable_group) = $xoopsDB->fetchRow($result) ?: null) {
        if (!Tools::can_view(['enable_group' => $enable_group])) {
            continue;
        }
        $selected = ($psn == $get_psn) ? 'selected' : '';
        $option .= "<option value='{$psn}' $selected>$title</option>\n";
    }

    //$cate_arr=get_tad_player_cate_path($file['pcsn']);
    $cate_select = get_tad_player_cate_option(0, 0, $file['pcsn']);
    $xoopsTpl->assign('cate_select', $cate_select);

    $select = "
    <form action='' method='post'>
    <select id='main_opt' name='main_opt' onchange='getList(this)' style='width:150px;' title='select category'>
    $cate_select
    </select>
    <select id='sub_opt' name='sub_opt' size=1 onChange=\"window.location.href='play.php?psn=' + this.value\" title='select sub-category'>
    $option
    </select>
    </form>";

    return $select;
}
