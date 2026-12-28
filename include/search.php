<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_player\Tools;
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_player\Tools')) {
    require dirname(__DIR__) . '/preloads/autoloader.php';
}

function tad_player_search($queryarray, $andor, $limit, $offset, $userid)
{
    global $xoopsDB;

    $arr    = [];
    $andor  = in_array(strtoupper((string) $andor), ['AND', 'OR'], true) ? strtoupper($andor) : 'AND';
    $userid = (int) $userid;
    if (is_array($queryarray)) {
        foreach ($queryarray as $k => $v) {
            // title、creator 以 HTML 實體存入，關鍵字比照轉換再比對
            $arr[$k] = $xoopsDB->escape(htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'));
        }
        $queryarray = $arr;
    } else {
        $queryarray = [];
    }

    $sql = 'SELECT psn,pcsn,enable_group,title,post_date,uid FROM ' . $xoopsDB->prefix('tad_player') . ' WHERE 1';
    if (0 != $userid) {
        $sql .= ' AND uid=' . $userid . ' ';
    }
    if (is_array($queryarray) && $count = count($queryarray)) {
        $sql .= " AND ((title LIKE '%$queryarray[0]%' OR creator LIKE '%$queryarray[0]%')";
        for ($i = 1; $i < $count; $i++) {
            $sql .= " $andor ";
            $sql .= "( title LIKE '%$queryarray[$i]%' OR creator LIKE '%$queryarray[$i]%')";
        }
        $sql .= ') ';
    }
    $sql .= 'ORDER BY post_date DESC';
    $result = $xoopsDB->query($sql, $limit, $offset) or Utility::web_error($sql, __FILE__, __LINE__);
    $ret = [];
    $i = 0;
    while (false !== ($myrow = $xoopsDB->fetchArray($result))) {
        // ponytail: 分頁後才過濾，受限影片多時單頁筆數會少於 $limit
        if ($myrow['title'] and Tools::can_view($myrow)) {
            $ret[$i]['image'] = 'images/video.png';
            $ret[$i]['link'] = 'play.php?psn=' . $myrow['psn'];
            // 核心 search.php 會再跳脫，先還原存入時的 HTML 實體
            $ret[$i]['title'] = htmlspecialchars_decode((string) $myrow['title'], ENT_QUOTES);
            // post_date 新資料是 datetime 字串，舊資料可能是時間戳記
            $ret[$i]['time'] = is_numeric($myrow['post_date']) ? (int) $myrow['post_date'] : (int) strtotime((string) $myrow['post_date']);
            $ret[$i]['uid'] = $myrow['uid'];
            $i++;
        }
    }

    return $ret;
}

