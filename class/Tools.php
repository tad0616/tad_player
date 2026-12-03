<?php
namespace XoopsModules\Tad_player;

use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\VideoJs;

class Tools
{
    const _TAD_PLAYER_UPLOAD_DIR = XOOPS_ROOT_PATH . '/uploads/tad_player/';
    const _TAD_PLAYER_FLV_DIR    = XOOPS_ROOT_PATH . '/uploads/tad_player/flv/';
    const _TAD_PLAYER_IMG_DIR    = XOOPS_ROOT_PATH . '/uploads/tad_player/img/';
    const _TAD_PLAYER_FLV_URL    = XOOPS_URL . '/uploads/tad_player/flv/';
    const _TAD_PLAYER_IMG_URL    = XOOPS_URL . '/uploads/tad_player/img/';
    public static $ok_video_ext  = ['flv', 'mp4', 'm4v', 'f4v', 'mov', 'mp3', 'webm', 'ogv', 'ogg', '3gp', '3g2', 'aac', 'm4a'];
    public static $ok_image_ext  = ['jpg', 'png', 'gif'];
    public static $ok_image_mime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    //以流水號取得某筆tad_player資料
    public static function get_tad_player($psn = '')
    {
        global $xoopsDB;
        if (empty($psn)) {
            return;
        }
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `psn`=?';
        $result = Utility::query($sql, 'i', [(int) $psn]) or Utility::web_error($sql, __FILE__, __LINE__);

        $data = $xoopsDB->fetchArray($result);

        return $data;
    }

//以流水號取得某筆tad_player_cate資料
    public static function get_tad_player_cate($pcsn = '')
    {
        global $xoopsDB;
        if (empty($pcsn)) {
            return;
        }
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_player_cate') . '` WHERE `pcsn`=?';
        $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);
        $data   = $xoopsDB->fetchArray($result);
        return $data;
    }

//播放語法($mode=single or playlist)
    public static function play_code_player($id = 'tp', $file = '', $sn = '', $mode = '', $autostart = false, $repeat = false, $position = 'bottom')
    {

        if ('playlist' === $mode) {
            // 直接產生清單，不再經 HTTP 抓公開 JSON（受限分類已不寫檔）；呼叫端須先檢查分類觀看權
            $media = (string) self::mk_list_json($sn);
            if ('null' === trim($media)) {
                return;
            }
        } else {
            if (empty($file['location']) and !empty($file['youtube'])) {
                // 原本在此抓 YouTube oembed，但 json_decode 回物件、is_array 永不成立，結果從未使用；移除以免每次播放都對外連線
                $media = $file['youtube'];
            } elseif (0 === mb_strpos($file['location'], 'http')) {
                $media = $file['location'];
            } else {
                $media = self::_TAD_PLAYER_FLV_URL . "{$sn}_{$file['location']}";
            }
        }

        if (isset($file['image']) and 0 === mb_strpos($file['image'], 'http')) {
            $image = $file['image'];
        } else {
            $image = self::_TAD_PLAYER_IMG_URL . "{$sn}.png";
        }

        if ('' == $mode) {
            $mode = 'single';
        }

        if ('' == $autostart) {
            $autostart = 'false';
        }
        if ('' == $repeat) {
            $repeat = 'false';
        }
        if ('' == $position) {
            $position = 'bottom';
        }

        $id_name = "{$id}{$mode}{$sn}";

        $VideoJs = new VideoJs($id_name, $media, $image, $mode, $autostart, $repeat, $position);

        $main = $VideoJs->render();

        return $main;
    }

    //抓取 Youtube ID
    public static function getYTid($ytURL = '')
    {
        // youtu.be/ID、watch?v=ID、/embed/ID、/shorts/ID、/live/ID，或直接貼 11 碼 ID；?si= 等分享參數自動略過
        // 只會回傳 [A-Za-z0-9_-]{6,20} 或 ''：tp_youtube() 與 VideoJs（ID 原樣進 JS 字串）依賴這點，放寬前要先補跳脫
        $ytURL = trim((string) $ytURL);
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $ytURL)) {
            return $ytURL;
        }
        // /embed/videoseries?list=... 是播放清單，不是影片 ID
        if (preg_match('~(?:youtu\.be/|[?&]v=|/embed/|/shorts/|/live/)(?!videoseries\b)([A-Za-z0-9_-]{6,20})~', $ytURL, $m)) {
            return $m[1];
        }

        return '';
    }

    //製作播放清單
    public static function mk_list_json($pcsn = '')
    {
        global $xoopsDB;
        $pcsn = (int) $pcsn; // 會組進檔案路徑，擋 ../

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_player') . '` WHERE `pcsn`=? AND `enable_group`=\'\' ORDER BY `sort`';
        $result = Utility::query($sql, 'i', [$pcsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        $i = 0;
        $json = null; // 無資料時維持輸出 "null"，play_code_player() 依此判斷
        while (false !== ($midia = $xoopsDB->fetchArray($result))) {
            $psn      = $midia['psn'];
            // 純文字出口：VideoJs 播放清單以 textContent 顯示，標題存入時已跳脫，這裡要還原，否則 & 會顯示成 &amp;
            $title    = htmlspecialchars_decode((string) $midia['title'], ENT_QUOTES);
            $image    = (string) $midia['image'];
            $location = (string) $midia['location'];
            $youtube  = (string) $midia['youtube'];
            $content  = (string) $midia['content'];
            $type     = '';

            if (0 === mb_strpos($image, 'http')) {
                $image = basename($image);
            }

            //整理影片圖檔
            if (empty($image) or !file_exists(self::_TAD_PLAYER_IMG_DIR . "s_{$psn}.png")) {
                $ext = mb_substr($location, -3);
                if ('mp3' === $ext) {
                    $pic = 'mp3.png';
                } else {
                    $pic = 'flv.png';
                }
                $pic = "images/$pic";
            } else {
                $pic = self::_TAD_PLAYER_IMG_URL . "s_{$psn}.png";
            }

            if (empty($location) and !empty($youtube)) {
                $YTid  = self::getYTid($youtube);
                $media = "https://youtu.be/{$YTid}";
                $type  = 'video/youtube';
            } elseif (0 === mb_strpos($location, 'http')) {
                $media = $location;
                $ext   = substr($media, -3);
                if ('mp4' === $ext) {
                    $type = 'video/mp4';
                } elseif ('ebm' === $ext) {
                    $type = 'video/webm';
                } elseif ('mp3' === $ext) {
                    $type = 'audio/mp3';
                } elseif ('ogg' === $ext) {
                    $type = 'video/ogg';
                } elseif ('flv' === $ext) {
                    $type = 'video/x-flv';
                }
            } else {
                $media = self::_TAD_PLAYER_FLV_URL . "{$psn}_{$location}";
                $ext   = substr($media, -3);
                if ('mp4' === $ext) {
                    $type = 'video/mp4';
                } elseif ('ebm' === $ext) {
                    $type = 'video/webm';
                } elseif ('mp3' === $ext) {
                    $type = 'audio/mp3';
                } elseif ('ogg' === $ext) {
                    $type = 'video/ogg';
                } elseif ('flv' === $ext) {
                    $type = 'video/x-flv';
                }
            }

            $json[$i]['name']        = $title;
            $json[$i]['description'] = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $json[$i]['sources'][]   = ['src' => $media, 'type' => $type];
            $json[$i]['poster']      = $pic;
            $json[$i]['thumbnail'][] = ['src' => $pic];
            $i++;
        }

        // JSON_HEX_TAG：VideoJs 會把清單直接嵌進 <script>，防 </script> 跳脫
        $content = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        $main = Utility::to_utf8($content);

        $filename = self::_TAD_PLAYER_UPLOAD_DIR . "{$pcsn}_list.json";

        // 公開 JSON 含影片真實位址，訪客看不到的分類不寫檔（並清掉舊檔），播放時改由 PHP 依權限直接嵌入
        $cate = self::get_tad_player_cate($pcsn);
        if (!empty($cate['enable_group']) and !in_array((string) XOOPS_GROUP_ANONYMOUS, explode(',', $cate['enable_group']), true)) {
            is_file($filename) && unlink($filename);

            return $main;
        }

        if (!$handle = fopen($filename, 'wb')) {
            redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MD_TADPLAYER_CANT_OPEN, basename($filename)));
        }

        if (false === fwrite($handle, $main)) {
            redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MD_TADPLAYER_CANT_WRITE, basename($filename)));
        }
        fclose($handle);

        return $main;
    }

    // 目前使用者能否觀看影片：所屬分類有觀看權，且影片的 enable_group 為空或與使用者群組有交集（訪客以群組 3 比對）
    public static function can_view($file = [])
    {
        global $xoopsUser;

        if (empty($file)) {
            return false;
        }
        if (!empty($file['pcsn']) and !in_array($file['pcsn'], self::chk_cate_power())) {
            return false;
        }
        if (empty($file['enable_group'])) {
            return true;
        }
        $user_group = $xoopsUser ? $xoopsUser->getGroups() : [XOOPS_GROUP_ANONYMOUS];

        return (bool) array_intersect(explode(',', $file['enable_group']), $user_group);
    }

    // AJAX 寫入：限 POST 且 Origin／Referer 須與 XOOPS_URL 同源（scheme+host+port），擋 CSRF
    // $token=true 時另驗 XOOPS token，且不清除（排序／拖曳會連續送出多次）
    public static function chk_same_origin_post($token = false)
    {
        $origin = function ($url) {
            $p = parse_url((string) $url) ?: [];

            return strtolower(($p['scheme'] ?? '') . '://' . ($p['host'] ?? '') . ':' . ($p['port'] ?? ''));
        };
        $from = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
        if ('POST' !== $_SERVER['REQUEST_METHOD'] or '' === $from or $origin($from) !== $origin(XOOPS_URL)) {
            exit;
        }
        if ($token and !$GLOBALS['xoopsSecurity']->check(false)) {
            exit;
        }
    }

    //判斷某人在哪些類別中有觀看或發表(upload)的權利
    public static function chk_cate_power($kind = '')
    {
        global $xoopsDB, $xoopsUser, $tad_player_adm;
        // can_view() 逐筆影片呼叫、分類選單遞迴呼叫，同一請求內權限不變，快取結果避免每次掃整個分類表
        // ponytail: 同一請求內新增分類後再查權限會拿到舊結果；目前新增後都會 redirect，沒有這種流程
        static $cache = [];
        $key = ('upload' === $kind) ? 'upload' : 'view';
        if (isset($cache[$key])) {
            $tad_player_adm = $cache['adm'];

            return $cache[$key];
        }
        $ok_cat = [];
        if (!empty($xoopsUser)) {
            // 一律取 tad_player 自己的 mid：全域 $xoopsModule 在其他模組頁面指向別的模組，不能拿來判斷管理員，也不可改寫它
            $module_id      = xoops_getHandler('module')->getByDirname('tad_player')->mid();
            $tad_player_adm = $xoopsUser->isAdmin($module_id);
            if ($tad_player_adm) {
                $ok_cat[] = '0';
            }
            $user_array = $xoopsUser->getGroups();
        } else {
            $user_array     = [3];
            $tad_player_adm = 0;
        }

        $col = ('upload' === $kind) ? 'enable_upload_group' : 'enable_group';

        $sql    = 'SELECT `pcsn`, `' . $col . '` FROM `' . $xoopsDB->prefix('tad_player_cate') . '`';
        $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($pcsn, $power) = $xoopsDB->fetchRow($result) ?: null) {

            if ($tad_player_adm or (empty($power) && 'upload' != $kind)) {
                $ok_cat[] = $pcsn;
            } else {
                $power_array = explode(',', $power);
                foreach ($power_array as $gid) {
                    if (in_array($gid, $user_array)) {
                        $ok_cat[] = $pcsn;
                        break;
                    }
                }
            }
        }
        $cache[$key]  = $ok_cat;
        $cache['adm'] = $tad_player_adm;

        return $ok_cat;
    }
}
