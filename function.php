<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;

//判斷是否對該模組有管理權限
if (!isset($tad_player_adm)) {
    $tad_player_adm = isset($xoopsUser) && \is_object($xoopsUser) ? $xoopsUser->isAdmin() : false;
}

//路徑導覽
function tad_player_breadcrumb($pcsn = '0', $array = [])
{
    $item = '';
    if (is_array($array)) {
        foreach ($array as $cate) {
            $url    = ($pcsn == $cate['pcsn']) ? "<a href='index.php?pcsn={$cate['pcsn']}' style='color: gray;'>{$cate['title']}</a>" : "<a href='index.php?pcsn={$cate['pcsn']}'>{$cate['title']}</a>";
            $active = ($pcsn == $cate['pcsn']) ? " class='active'" : '';

            if (!empty($cate['sub']) and is_array($cate['sub']) and ($pcsn != $cate['pcsn'] or 0 == $pcsn)) {
                $item .= "
                <li class='dropdown'>
                <a class='dropdown-toggle' data-toggle='dropdown' href='index.php?pcsn={$cate['pcsn']}'>
                    {$cate['title']} <span class='caret'></span>
                </a>
                <ul class='dropdown-menu' role='menu'>";
                foreach ($cate['sub'] as $sub_pcsn => $sub_title) {
                    $item .= "<li><a href='index.php?pcsn={$sub_pcsn}'>{$sub_title}</a></li>\n";
                }
                $item .= '
                </ul>
                </li>';
            } else {
                $item .= "<li{$active}>{$url} </li>";
            }
        }
    }

    $main = "
        <ul class='breadcrumb'>
            $item
        </ul>
    ";

    return $main;
}

//底下影片數
function count_video_num($pcsn = '0')
{
    global $xoopsDB;
    //其底下所有子目錄的影片數
    $sql    = 'SELECT `pcsn` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn` = ?';
    $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sub_count = 0;
    while (list($sub_pcsn) = $xoopsDB->fetchRow($result) ?: null) {
        $sub = count_video_num($sub_pcsn);
        $sub_count += $sub['num'];
    }

    $pic = '';

    //該目錄影片數
    $sql    = 'SELECT `psn`, `image`, `location`, `enable_group` FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `pcsn` = ? ORDER BY RAND()';
    $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $count = $xoopsDB->getRowsNum($result);
    while (list($psn, $image, $location, $enable_group) = $xoopsDB->fetchRow($result) ?: null) {
        if ('' !== (string) $enable_group) {
            continue; // 受限影片不拿來當分類封面
        }
        if (0 === mb_strpos($image, 'http')) {
            $pic = $image;
            break;
        } elseif (!empty($image) and file_exists(Tools::_TAD_PLAYER_IMG_DIR . "{$psn}.png")) {
            $pic = Tools::_TAD_PLAYER_IMG_URL . "{$psn}.png";
            break;
        }
        $ext = mb_substr($location, -3);
        if ('mp3' === $ext) {
            $pic = 'mp3.png';
        } else {
            $pic = 'flv.png';
        }
        $pic = "images/$pic";
        break;
    }
    $counter['num']     = $count + $sub_count;
    $counter['rel_num'] = $count;
    $counter['img']     = empty($pic) ? get_cate_image($pcsn) : $pic;

    return $counter;
}

//隨機取得底下影片的縮圖
function get_cate_image($pcsn = '0')
{
    global $xoopsDB;
    $sql    = 'SELECT `psn`, `image` FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `pcsn` = ? AND `image` != "" AND `enable_group` = "" ORDER BY RAND() LIMIT 0,1';
    $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    list($psn, $image) = $xoopsDB->fetchRow($result) ?: null;
    if (empty($image)) {
        $sql    = 'SELECT `pcsn` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn` =? ORDER BY RAND()';
        $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($pcsn) = $xoopsDB->fetchRow($result) ?: null) {
            $image = get_cate_image($pcsn);
            if ($image) {
                return $image;
            }
        }
    } else {
        return $image;
    }
}

// 寫入型動作共用：限 POST 並驗 token
function chk_post_token()
{
    if ('POST' !== $_SERVER['REQUEST_METHOD']) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }
    Utility::xoops_security_check();
}

// 前台寫入前檢查：限 POST、驗 token、目標分類需有發表權限（0＝未分類，維持原本可存）
// $pcsn 必須取自 $_POST，與寫入函式用同一個值（Request::getInt 讀 $_REQUEST，Cookie 可能覆蓋）
// $keep_pcsn：編輯時影片目前所在分類，即使擁有者已無該分類發表權也可維持不動，但不能在其下建新分類（new_pcsn）
function chk_upload_write($pcsn = 0, $keep_pcsn = 0)
{
    global $upload_powers, $tad_player_adm;

    chk_post_token();

    $pcsn    = (int) $pcsn;
    $new_sub = '' !== tp_new_cate_name();
    $keep    = $pcsn === (int) $keep_pcsn && !$new_sub;
    // 新分類掛在根層級（pcsn=0）只限模組管理員
    if (0 === $pcsn && $new_sub && !$tad_player_adm) {
        redirect_header('index.php', 3, _MD_TADPLAYER_NO_UPLOAD_POWER);
    }
    if (0 !== $pcsn && !$keep && !in_array($pcsn, (array) $upload_powers)) {
        redirect_header('index.php', 3, _MD_TADPLAYER_NO_UPLOAD_POWER);
    }
}

// 純文字欄位（標題、作者、分類名）存入前完整跳脫；編輯表單以 value 原樣輸出，瀏覽器解碼後回送，來回一致
// ponytail: 入口跳脫一次涵蓋所有樣板／區塊輸出點；既有舊資料不會被回溯清理。
// 純文字出口（JSON、meta、核心搜尋）要先 htmlspecialchars_decode()
function tp_text($str = '')
{
    return htmlspecialchars(trim((string) $str), ENT_QUOTES, 'UTF-8');
}

// 影片說明（CKEditor HTML）以 XOOPS 內建 HTMLPurifier 過濾：
// 保留常見內嵌（YouTube／Vimeo／Google 文件與雲端硬碟／Facebook，含 http 與 // 開頭）、
// allowfullscreen、target、id、貼上的 data: 圖片，以及 HTML5 video／audio
function tp_purify($html = '')
{
    // XOOPS 2.5.x 不一定會自動載入 HTMLPurifier，先找 xoops_lib 內的套件
    if (!class_exists('HTMLPurifier_Config')) {
        foreach (['XOOPS_PATH', 'XOOPS_TRUST_PATH'] as $const) {
            $auto = defined($const) ? constant($const) . '/vendor/ezyang/htmlpurifier/library/HTMLPurifier.auto.php' : '';
            if ('' !== $auto && is_file($auto)) {
                require_once $auto;
                break;
            }
        }
    }
    // 仍沒有 HTMLPurifier 時，改用 Xmf 的 FilterInput 白名單模式：只保留基本排版標籤與屬性（內嵌 iframe、style 會被移除）
    if (!class_exists('HTMLPurifier_Config')) {
        $tags  = ['p', 'br', 'hr', 'b', 'strong', 'i', 'em', 'u', 's', 'sub', 'sup', 'span', 'div', 'blockquote', 'pre', 'code', 'ul', 'ol', 'li', 'a', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'figcaption'];
        $attrs = ['href', 'src', 'alt', 'title', 'width', 'height', 'colspan', 'rowspan', 'target', 'class'];

        return \Xmf\FilterInput::getInstance($tags, $attrs, 0, 0, 1)->process((string) $html);
    }

    $config = \HTMLPurifier_Config::createDefault();
    $config->set('Cache.DefinitionImpl', null);
    $config->set('HTML.DefinitionID', 'tad_player_content');
    $config->set('HTML.DefinitionRev', 1);
    $config->set('HTML.SafeIframe', true);
    $config->set('URI.SafeIframeRegexp', '%^(https?:)?//(www\.)?(youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/|docs\.google\.com/|drive\.google\.com/|(www\.)?facebook\.com/plugins/)%');
    $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'data' => true]);
    $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
    $config->set('Attr.EnableID', true);
    if ($def = $config->maybeGetRawHTMLDefinition()) {
        $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
        $media = ['src' => 'URI', 'controls' => 'Bool', 'width' => 'Length', 'height' => 'Length', 'preload' => 'Enum#auto,metadata,none', 'loop' => 'Bool', 'muted' => 'Bool'];
        $def->addElement('video', 'Block', 'Optional: (source, Flow) | (Flow, source) | Flow', 'Common', $media + ['poster' => 'URI']);
        $def->addElement('audio', 'Block', 'Optional: (source, Flow) | (Flow, source) | Flow', 'Common', $media);
        $def->addElement('source', 'Block', 'Flow', 'Common', ['src' => 'URI', 'type' => 'Text']);
    }

    return (new \HTMLPurifier($config))->purify((string) $html);
}

// 只接受 http(s) 網址，且主機是本站或解析後全為公網 IP，擋 SSRF（file://、內網、169.254.x.x 等）
// ponytail: 檢查與實際請求間仍有 DNS rebinding 空窗；要完全封住需改由檢查過的 IP 直連。
// 校內其他內網主機的圖片網址會被擋；需要時再加白名單設定
function tp_public_url($url = '')
{
    $url    = trim((string) $url);
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host   = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (!in_array($scheme, ['http', 'https'], true) || '' === $host || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $port = parse_url($url, PHP_URL_PORT);
    if ($host === strtolower((string) parse_url(XOOPS_URL, PHP_URL_HOST))) {
        return parse_url(XOOPS_URL, PHP_URL_PORT) === $port ? $url : '';
    }
    if (null !== $port && !in_array($port, [80, 443], true)) {
        return '';
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    if (empty($ips)) {
        return '';
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return '';
        }
    }

    return $url;
}

// 抓遠端圖片做縮圖（取代 Utility::generateThumbnail() 直接抓網址）：
// 只接受 tp_public_url() 通過的網址，連線釘在當下驗證過的 IPv4（擋轉址、DNS rebinding、IPv6 繞道），
// 不跟隨轉址、驗 TLS、限 10MB，暫存檔一定刪除
function tp_remote_thumb($url = '', $dest = '', $width = 480)
{
    $url = tp_public_url($url);
    if ('' === $url || !function_exists('curl_init')) {
        return false;
    }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    $port = parse_url($url, PHP_URL_PORT) ?: ('https' === strtolower((string) parse_url($url, PHP_URL_SCHEME)) ? 443 : 80);
    $ip   = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
    $self = $host === strtolower((string) parse_url(XOOPS_URL, PHP_URL_HOST));
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) or (!$self and !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
        return false;
    }

    $max = 10 * 1024 * 1024;
    $tmp = tempnam(sys_get_temp_dir(), 'tp_');
    $fp  = fopen($tmp, 'wb');
    $ch  = curl_init($url);
    $opt = [
        CURLOPT_RESOLVE          => ["{$host}:{$port}:{$ip}"],
        CURLOPT_PROTOCOLS        => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION   => false,
        CURLOPT_FILE             => $fp,
        CURLOPT_CONNECTTIMEOUT   => 5,
        CURLOPT_TIMEOUT          => 20,
        CURLOPT_MAXFILESIZE      => $max,
        CURLOPT_NOPROGRESS       => false,
        CURLOPT_PROGRESSFUNCTION => function ($ch, $total, $now) use ($max) {
            return $now > $max ? 1 : 0;
        },
    ];
    if (defined('CURLSSLOPT_NATIVE_CA')) {
        $opt[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA; // Windows 未設 curl.cainfo 時改用系統憑證庫
    }
    curl_setopt_array($ch, $opt);
    $ok = curl_exec($ch) && 200 === curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($fp);
    try {
        if ($ok and false !== @getimagesize($tmp)) {
            Utility::generateThumbnail($tmp, $dest, $width);
        } else {
            $ok = false;
        }
    } finally {
        is_file($tmp) && unlink($tmp);
    }

    return $ok;
}

// 影片位址：外部連結限 http(s)，其餘視為本機檔名只取 basename
// 不合法的網址（rtmp://、// 開頭等）中止並提示，不默默改寫
function tp_location($location = '')
{
    $location = trim((string) $location);
    if (false !== strpos($location, '://') or 0 === strpos($location, '//')) {
        $scheme = strtolower((string) parse_url($location, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) or !filter_var($location, FILTER_VALIDATE_URL)) {
            redirect_header('uploads.php', 5, _MD_TADPLAYER_LOCATION_INVALID);
        }

        return $location;
    }

    return basename($location);
}

// YouTube 網址：取出 ID 並重組成標準網址（VideoJs 會把 ID 原樣放進 JS 字串）
// 有填卻解析不出 ID 時中止並提示，不默默存成空值
function tp_youtube($url = '')
{
    $url = trim((string) $url);
    if ('' === $url) {
        return '';
    }
    $id = Tools::getYTid($url);
    if ('' === $id) {
        redirect_header('uploads.php', 5, _MD_TADPLAYER_YOUTUBE_INVALID);
    }

    return "https://www.youtube.com/watch?v={$id}";
}

// 影片是否可由目前使用者修改、刪除：上傳者本人或模組管理員
function can_edit_video($file = [])
{
    global $xoopsUser, $tad_player_adm;

    return $tad_player_adm or (is_object($xoopsUser) and !empty($file) and (int) $file['uid'] === (int) $xoopsUser->uid());
}

// 目前使用者能否觀看影片：所屬分類有觀看權，且影片的 enable_group 為空或與使用者群組有交集
function can_view_video($file = [])
{
    return Tools::can_view($file);
}

// 影片只限上傳者本人或模組管理員修改、刪除；回傳該筆資料
function chk_video_owner($psn = 0)
{
    $file = Tools::get_tad_player((int) $psn);
    if (empty($file) or !can_edit_video($file)) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }

    return $file;
}

// 表單「新增分類」欄位：去空白並排除預設提示字；回傳 '' 表示不建新分類
// chk_upload_write() 與 add_tad_player_cate() 都靠它判斷，兩邊才不會不一致
function tp_new_cate_name()
{
    $name = trim((string) ($_POST['new_pcsn'] ?? ''));

    return _MD_TADPLAYER_NEW_PCSN === $name ? '' : $name;
}

// 上傳影片檔副檔名須在白名單內（擋 .svg、.html 等同源可執行檔）
function tp_chk_video_ext($name = '')
{
    if (!in_array(mb_strtolower(pathinfo((string) $name, PATHINFO_EXTENSION)), Tools::$ok_video_ext, true)) {
        redirect_header('uploads.php', 5, _MD_TADPLAYER_FILE_TYPE_INVALID);
    }
}

//新增資料到tad_player_cate中；沒填新分類時回傳表單選的分類
function add_tad_player_cate()
{
    global $xoopsDB;
    $name = tp_new_cate_name();
    if ('' === $name) {
        return (int) ($_POST['pcsn'] ?? 0);
    }

    // 權限沿用上層分類；根層（chk_upload_write() 只放行管理員）留空：所有人可看、僅管理員可發表
    $of_csn = (int) ($_POST['pcsn'] ?? 0);
    $parent = Tools::get_tad_player_cate($of_csn) ?: [];
    $sql    = 'INSERT INTO `' . $xoopsDB->prefix('tad_player_cate') . '` (`of_csn`, `title`, `enable_group`, `enable_upload_group`, `sort`) VALUES (?, ?, ?, ?, ?)';
    Utility::query($sql, 'isssi', [$of_csn, tp_text($name), (string) ($parent['enable_group'] ?? ''), (string) ($parent['enable_upload_group'] ?? ''), 0]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $pcsn = $xoopsDB->getInsertId();

    return $pcsn;
}

//取得所有類別標題
function tad_player_get_all_news_cate($of_csn = 0, $code = 'big5')
{
    global $xoopsDB;
    $sql    = 'SELECT `pcsn`, `title`, `enable_group` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn`=? ORDER BY `sort`';
    $result = Utility::query($sql, 'i', [$of_csn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $option = '';
    while (list($pcsn, $title, $enable_group) = $xoopsDB->fetchRow($result) ?: null) {
        $have_sub = tad_player_chk_cate_have_sub($pcsn);
        if ('utf8' === $code) {
            $title = Utility::to_utf8($title);
        }
        $option .= "<li><a href='index.php?pcsn=$pcsn'>$title</a>";
        if ($have_sub) {
            $option .= "\n<ul>\n";
            $option .= "<li parentId='$pcsn'><a href='#'>Loading</a></li>";
            $option .= "\n</ul>\n";
        }
        $option .= '</li>';
    }

    return $option;
}

//檢查有無子選項
function tad_player_chk_cate_have_sub($pcsn = 0)
{
    global $xoopsDB;
    $sql    = 'SELECT `pcsn` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn`=?';
    $result = Utility::query($sql, 'i', [$pcsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADPLAYER_DB_SELECT_ERROR1);

    while (list($sub_pcsn) = $xoopsDB->fetchRow($result) ?: null) {
        if (!empty($sub_pcsn)) {
            return true;
        }
    }

    return false;
}

//刪除tad_player某筆資料資料
function delete_tad_player($psn = '')
{
    global $xoopsDB;

    // 查不到（例如已被其他分頁刪除）就略過，避免批次刪除中斷；權限不符才擋
    $file = Tools::get_tad_player((int) $psn);
    if (empty($file)) {
        return;
    }
    if (!can_edit_video($file)) {
        redirect_header('index.php', 3, _TAD_PERMISSION_DENIED);
    }
    $psn = (int) $file['psn'];

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `psn`=?';
    Utility::query($sql, 'i', [$psn]) or Utility::web_error($sql, __FILE__, __LINE__);

    //刪除檔案（location／image 皆來自資料庫，取 basename 避免路徑穿越）
    $location = basename(Utility::auto_charset((string) $file['location'], false));
    $paths    = [
        Tools::_TAD_PLAYER_IMG_DIR . "s_{$psn}.png",
        Tools::_TAD_PLAYER_IMG_DIR . "{$psn}.png",
        Tools::_TAD_PLAYER_UPLOAD_DIR . "logo/{$psn}.png",
        Tools::_TAD_PLAYER_FLV_DIR . "{$psn}_{$location}",
    ];
    foreach ($paths as $path) {
        is_file($path) && unlink($path);
    }
    Tools::mk_list_json($file['pcsn']);
}

//取得分類下拉選單
// $keep_pcsn：編輯中影片所在分類，發表模式下即使沒權限也列出並可選
function get_tad_player_cate_option($of_csn = 0, $level = 0, $v = '', $show_dot = '1', $optgroup = true, $kind = 'view', $keep_pcsn = 0)
{
    global $xoopsDB;
    $dot = ('1' == $show_dot) ? str_repeat(_MD_TADPLAYER_BLANK, $level) : '';
    $level += 1;

    // 遞迴每層都會進來，各分類影片數只查一次
    static $cate_count = null;
    if (null === $cate_count) {
        $cate_count = [];
        $sql        = 'SELECT COUNT(*), `pcsn` FROM `' . $xoopsDB->prefix('tad_player') . '` GROUP BY `pcsn`';
        $result     = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        while (list($count, $pcsn) = $xoopsDB->fetchRow($result) ?: null) {
            $cate_count[$pcsn] = $count;
        }
    }

    $option = ($of_csn) ? '' : "<option value='0'>" . _MD_TADPLAYER_CATE_SELECT . '</option>';

    $sql    = 'SELECT `pcsn`, `title` FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `of_csn`=? ORDER BY `sort`';
    $result = Utility::query($sql, 'i', [$of_csn]) or Utility::web_error($sql, __FILE__, __LINE__);

    if ($kind) {
        $ok_cat = Tools::chk_cate_power($kind);
    }
    while (list($pcsn, $title) = $xoopsDB->fetchRow($result) ?: null) {
        // 發表模式下，目前選定的分類（編輯中影片所在分類）一律可選，避免無權限時被默默改成未分類
        $is_current = ('upload' === $kind && $keep_pcsn && $keep_pcsn == $pcsn);
        if ($kind && !$is_current && !in_array($pcsn, $ok_cat)) {
            // 發表模式：上層沒權限仍要列出可發表的子分類，上層本身設為不可選
            if ('upload' === $kind) {
                $sub = get_tad_player_cate_option($pcsn, $level, $v, $show_dot, $optgroup, $kind, $keep_pcsn);
                if ('' !== $sub) {
                    $option .= "<option value='{$pcsn}' disabled>{$dot}{$title}</option>" . $sub;
                }
            }
            continue;
        }

        $selected = ($v == $pcsn) ? 'selected' : '';
        $counter  = (empty($cate_count[$pcsn])) ? 0 : $cate_count[$pcsn];
        $option .= "<option value='{$pcsn}' $selected >{$dot}{$title} ($counter)</option>";
        $option .= get_tad_player_cate_option($pcsn, $level, $v, $show_dot, $optgroup, $kind, $keep_pcsn);

    }

    return $option;
}

//取得tad_player_cate所有資料陣列
function get_tad_player_cate_all()
{
    global $xoopsDB;
    $sql    = 'SELECT `pcsn`, `title` FROM `' . $xoopsDB->prefix('tad_player_cate') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = [];
    while (list($pcsn, $title) = $xoopsDB->fetchRow($result) ?: null) {
        $data[$pcsn] = $title;
    }

    return $data;
}

//計數器
function add_counter($psn = '')
{
    global $xoopsDB;
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_player') . '` SET `counter` = `counter` + 1 WHERE `psn` = ?';
    Utility::query($sql, 'i', [$psn]) or Utility::web_error($sql, __FILE__, __LINE__);

}
