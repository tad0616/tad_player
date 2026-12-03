# XOOPS 模組修補追蹤

## 目前問題清單

| 編號 | 嚴重度／分類 | 位置 | 問題與依據 | 狀態 | 下一步／驗證結果 |
|---|---|---|---|---|---|
| MC-001 | 高／權限 | `batch_upload.php` `op=import`、`tad_player_batch_import()` | 入口沒有任何權限檢查：未登入者送出 `new_pcsn` 就能新增分類；已登入但沒有發表權的人能把影片寫進任意分類。`_TAD_PLAYER_BATCH_UPLOAD_DIR` 只在表單函式內定義，匯入時會因常數未定義而中斷，批次匯入功能本來就無法使用。常數修好後，`$_POST['flv']`／`img` 可用 `../` 搬動站內任意檔案，因此一併防堵 | 已驗證 | 補上和 `uploads.php` 相同的發表權檢查；`chk_upload_write()` 限定 POST、驗證 token、檢查分類發表權；常數移到入口定義；檔名先 `basename()` 再比對副檔名白名單；表單補上 token → **會員實測 2026-12-03**（一般會員 test，只有 PubCate 發表權）：批次匯入到 AdminCate 被拒 |
| MC-002 | 高／CSRF＋授權 | `uploads.php` `insert_tad_player`、`update_tad_player` | 寫入不限 POST，也沒有驗證 token；目標分類 `pcsn` 沒有對照 `$upload_powers`，只要在任一分類有發表權，就能寫進其他分類 | 已驗證 | 改呼叫 `chk_upload_write()`，表單補上 `token_form` → **會員實測 2026-12-03**（一般會員 test，只有 PubCate 發表權）：上傳到 AdminCate、在根層建新分類都被拒；上傳到 PubCate 成功 |
| MC-003 | 高／IDOR＋CSRF | `uploads.php` `update_tad_player()`；`play.php` `delete_tad_player_file` → `function.php` `delete_tad_player()` | 只要在任一分類有發表權，就能修改或刪除任何影片，程式不檢查擁有者 `uid` 或影片所屬分類。刪除走 `SweetAlert` GET，沒有 token | 已驗證 | 使用者選定：只限上傳者本人和模組管理員。新增 `chk_video_owner()`，套用在編輯表單、更新、`delete_tad_player()`（前後台共用）；`play.php` 刪除限定 POST 並驗證 token，`play.php` 與 `index.php` 改用 SweetAlert2 POST；`op_play.tpl` 改成依 `can_edit` 決定是否顯示編輯／刪除鈕 → **會員實測 2026-12-03**（一般會員 test，只有 PubCate 發表權）：開啟、更新、刪除管理員的影片都被拒；把自己的影片搬到 AdminCate 被拒；編輯、刪除自己的影片成功 |
| MC-004 | 中／資訊外洩 | `app_api.php` `get_videos()` | 無觀看權限的分類仍回傳影片的 `content`、`location`、`youtube`（原本算好的 `$url`／`$img_title` 沒有被用上） | 已驗證 | 無權限的項目清空內容與位址，標題改用「無權限」字樣，`url` 留空 → **補測 2026-12-03**：公開分類裡設為只有站長群組可看的影片，訪客呼叫 `app_api.php` 整筆不回傳（比清空內容更嚴），`ajax.php` 也不列出，播放頁導回首頁 |
| MC-005 | 中／SQL 注入 | `admin/main.php` `batch_add_title()` | `$_POST['video']` 直接串進 `IN(...)`，只有管理員能觸發 | 已驗證 | 新增 `video_ids()`，先 `intval` 再串接 → **後台實測 2026-12-03**：勾 3 部批次改標題，3 部都改到 |
| MC-006 | 中／Stored XSS | `templates/op_play.tpl` `<h1>`、`play.php` og meta、`admin/main.php` `list_tad_player_cate_tree()` ztree JS 字串、`function.php` 選單 option | 影片的 `title`／`creator` 和分類 `title`（前台 `new_pcsn` 也可寫入）存入時沒有跳脫，輸出時也沒有跳脫。有發表權的人可以注入，波及一般訪客和後台管理員 | 已驗證 | 新增 `tp_text()`，在寫入時統一跳脫（不重複編碼）：前台上傳、批次匯入、新增分類、後台分類與批次改標題／說明都套用；og meta 輸出時再跳脫；ztree 改用 `json_encode`；`mk_list_json` 不重複編碼。**殘留**：既有舊資料不會被清理；`location`／`youtube`／`image` 這幾個 URL 欄位沒有處理（待確認）；`app_api.php` 的標題改成以 HTML 實體輸出 → **後台實測 2026-12-03**：標題 `A&B "q" <i>x</i>`、分類名 `<b>b</b>&` 在後台列表、播放頁 `<title>`、分類樹都只跳脫一次。**新發現並已修正**：播放清單 JSON 的標題沒還原跳脫，VideoJs 以純文字顯示，`&` 變成 `&amp;`；`mk_list_json()` 改用 `htmlspecialchars_decode()`，說明欄位也還原 HTML 實體（`JSON_HEX_TAG` 仍防 `</script>`），實測顯示正確 |
| MC-007 | 中／CSRF（限管理員） | `admin/main.php` `delete_tad_player_cate`（SweetAlert GET）、`del`／`move`／`add_*`／`update_wh`；`admin/save_*.php` | 後台寫入沒有驗證 token | 已驗證 | `main.php` 的 8 種寫入 op 限定 POST 並驗證 token，表單補上 `token_form`，刪除分類改用 SweetAlert2 POST。**殘留**：`save_drag.php`／`save_cate_sort.php`／`save_sort.php` 的請求由 TadTools 的 Ztree／排序 JS 發出，模組端無法附帶 token，只影響排序 → **a188304 更新**：三支 `save_*.php` 改用 `Tools::chk_same_origin_post()`（限 POST，Origin／Referer 須與 `XOOPS_URL` 同源，比對 scheme＋host＋port），CSRF 已防堵；仍無 token → **TadTools 更新**：`Ztree` 的排序／拖曳 `$.post` 帶 `XOOPS_TOKEN_REQUEST`，後台影片排序由樣板帶 `ajax_token`；三支 `save_*.php` 改用 `chk_same_origin_post(true)`，同源＋token（`check(false)` 不清除）都要通過，殘留已解決 → **瀏覽器實測 2026-12-03**：排序（影片、分類）、拖曳有 token 成功、無 token 被拒；刪除分類走 POST 成功。`del`、`move`、`add_*`、`update_wh`、`mk_thumb` 未實測 → **後台實測 2026-12-03**：`del`、`move`、`add_title`、`add_info`、`update_wh`、`mk_thumb`、分類新增／修改／刪除都成功；GET 送 `del` 被拒；不帶 token、token 錯誤都不會改到資料 |
| MC-008 | 低／功能 | `admin/main.php` `batch_move()`、`batch_add_info()`、`update_wh()`、`delete_tad_player_cate()` | `IN (?)` 綁的是 `"1,2,3"` 字串，只會改到第一筆；刪除分類時沒有接 `$result`，`fetchRow(null)` 直接中斷；另外刪錯檔名（`{$psn}_list.xml`） | 已驗證 | 改用 `video_ids()`；接上 `$result`；改成刪除 `{$pcsn}_list.json` → **瀏覽器實測 2026-12-03**：刪除空分類成功，`{pcsn}_list.json` 一併刪除。`batch_move()`、`batch_add_info()`、`update_wh()` 的多筆 `IN` 未實測 → **後台實測 2026-12-03**：3 部影片的批次搬移、改標題、改寬高（播放頁 meta 為 640×360）都套用到全部；`add_info` 走同一段 `IN` 程式，畫面不顯示說明，未直接查 DB |
| MC-009 | 低／SQL 縱深 | `class/Tools.php` `get_tad_player()` | 以字串串接 `psn`（呼叫端目前都轉成整數） | 已驗證 | 改用 `Utility::query` 綁定參數 → **實測涵蓋 2026-12-03**：播放頁、編輯、刪除、權限檢查都經 `get_tad_player()` 取資料，全程正常 |
| MC-010 | 低／功能 | `ajax_menu.php` | 命名空間拼成 `Tad_plyer`，後台分類連動選單呼叫 `Tools::` 時中斷 | 已驗證 | 改回 `Tad_player` → **實測涵蓋 2026-12-03**：`ajax_menu.php` 實際呼叫，回傳分類選項正常 |
| MC-011 | 低／功能 | `function.php` `delete_tad_player()` | `$file['image']` 被 `location` 蓋掉；`unlink` 沒有先檢查檔案是否存在 | 已驗證 | 重寫刪檔流程：先刪 DB，再刪影片、圖、縮圖與 logo；用 `is_file` 檢查，`location` 先取 `basename` → **瀏覽器實測 2026-12-03**：刪除 3 部影片，資料列與 `flv/` 影片檔都清除（測試影片沒有封面，封面刪除走同一段程式） |
| MC-012 | 低／規範 | `class/Tools.php` `mk_list_json()`／`play_code_player()`、`admin/main.php` `list_tad_player()`／`mk_thumb()` | xlint `VAR-VAR`：使用 `$$k` | 已驗證 | 改成 `list()`／明確賦值；`play_code_player()` 的 oembed 對外請求結果從未使用，已移除（每次播放少一次對外連線） → **實測涵蓋 2026-12-03**：播放清單頁正常播放；`mk_list_json()` 產生的 JSON 正確 |
| MC-013 | 低／規範 | `class/Update.php`、`include/onUpdate.php` | xlint `SQL-NOCHECK`：沒有檢查查詢結果；`chk_tad_player_block()` 的多表 DELETE 語法錯誤，一直靜默失敗 | 已驗證 | 補上 `or Utility::web_error()`，DELETE 改成 `DELETE a, b FROM ...`；`xoops_module_update_tad_player()` 用 try/catch 呼叫 `setErrors`；`chk_chk*` 存在性探測維持原樣 → **實測涵蓋 2026-12-03**：模組更新 `onUpdate` 跑完無錯誤 |
| MC-014 | 低／效能 | `sql/mysql.sql` `tad_player` | 多處查詢用 `WHERE pcsn=? ORDER BY sort`，但只有主鍵索引 | 已驗證 | `sql/mysql.sql` 新增 `tad_player` `KEY pcsn_sort (pcsn, sort)`、`tad_player_cate` `KEY of_csn_sort (of_csn, sort)`；舊站由 `Update::add_index()`（`include/onUpdate.php` 呼叫，已存在就略過）補上。本機 MariaDB 11.8 實測 `EXPLAIN`：由 `ALL`＋`Using filesort` 改為 `ref`，filesort 消失（本機資料只有 11 筆）。未處理：區塊的 `ORDER BY post_date／counter DESC`，資料量大再評估 → **實測涵蓋 2026-12-03**：CLI 經 XOOPS 連線 `SHOW INDEX` 確認 `pcsn_sort(pcsn,sort)`、`of_csn_sort(of_csn,sort)` 都已建立 |
| MC-015 | 中／SSRF | `uploads.php` `insert_tad_player()`／`update_tad_player()` | `$_POST['image']` 直接交給 `Utility::generateThumbnail()`，可以讀取內網、雲端 metadata 或 `file://` | 已驗證 | `tp_public_url()`：只收 http(s)，且主機解析出的 IP 都必須是公網。**殘留**：DNS rebinding 的空窗沒有處理 → **a188304 更新**：新增 `tp_remote_thumb()`，連線釘住已驗證的 IP、不跟隨轉址、驗證 TLS、限制大小並清除暫存檔，DNS rebinding 已處理；`tp_public_url()` 加上埠號限制；`mk_thumb()` 也改走這支 → **會員實測 2026-12-03**（一般會員 test，只有 PubCate 發表權）：封面網址 `127.0.0.1`、`169.254.169.254`、`[::1]`、`2130706433` 都沒有產生縮圖；本站網址（與 `XOOPS_URL` 同主機）依設計放行 |
| MC-016 | 中／Stored XSS | `uploads.php` 的 `content`、`youtube`；TadTools `VideoJs` 把 `youtube_id` 原樣串進 JS | 說明只經過 `Wcag::amend`；YouTube ID 沒有驗證就進 JS 字串 | 已驗證 | `content` 改用 XOOPS 內建 HTMLPurifier 過濾（`tp_purify()`，保留 YouTube／Vimeo 內嵌）；`tp_youtube()` 驗證 ID 後重組成標準網址；`Tools::getYTid()` 改用 regex（支援 `?si=`、`/shorts/`，也消除 PHP 8 的 `parse_str(null)` 棄用警告）；`location` 經 `tp_location()` 處理。**殘留**：舊資料不會回溯清理 → **會員實測 2026-12-03**（一般會員 test，只有 PubCate 發表權）：`<script>`、`onerror`、`javascript:` 連結都被移除；YouTube iframe 保留，外站 iframe 的 `src` 被移除 |
| MC-017 | 低／資料遺失 | `uploads.php` `upload_flv()` | 編輯時換檔失敗會把該筆影片資料刪掉 | 已驗證 | 只有新增失敗才刪資料列；移除把檔名誤寫進 `image` 欄位的程式 → **實測涵蓋 2026-12-03**：直接上傳 mp4、批次匯入都正常建立資料與檔案 |
| MC-018 | 低／功能 | `uploads.php` `update_tad_player()` | 編輯時換檔後，`location` 仍沿用舊檔名，播放器指向舊檔 | 已驗證 | 有上傳新檔就以新檔名為準 → **補測 2026-12-03**：先上傳 `tiny.mp4` 再以 `tiny2.mp4` 更新，資料改用新檔、舊檔已刪 |
| MC-019 | 低／功能 | `admin/main.php` `list_tad_player()` | `width` 被指定成 `$height`（樣板沒有顯示這個欄位，目前看不出影響） | 已驗證 | 改成 `$width`，並另外補上 `height` → **補測 2026-12-03**：樣板不顯示寬高，無畫面可測；程式確認 `list_tad_player()` 的 `width` 已改用 `$width` |
| MC-020 | 中／資訊外洩 | `ajax_menu.php` | MC-010 修好命名空間後，這支端點才開始真的能運作。它直接採用請求帶的 `chk_view`／`chk_up`，未登入的人送 `chk_view=0&chk_up=0` 就能列出全部分類名稱 | 已驗證 | 只有模組管理員能關閉觀看權限過濾；其他人一律套用 → **瀏覽器實測 2026-12-03**：未登入送 `chk_view=0&chk_up=0`，只回傳公開分類 |
| MC-021 | 中／功能 | `language/english/main.php` | 常數拼成 `_TADPLAYER_NO_UPLOAD_POWER`（少 `_MD_`），英文介面下 `chk_upload_write()`、`uploads.php`、`batch_upload.php` 用到 `_MD_TADPLAYER_NO_UPLOAD_POWER` 時，會因常數未定義而出錯 | 已驗證 | 補上正確的常數，舊常數保留 → **實測涵蓋 2026-12-03**：比對中英文語系常數，英文齊全 |
| MC-022 | 高／SQL 注入＋XSS | `play.php` `op=save_rating` → TadTools `StarRating::save_rating()` | `mod_name`、`col_name`、`rank` 直接取自請求：`mod_name` 被串進資料表名稱，`rank` 由 `die()` 原樣輸出。任何已登入會員都能觸發。根本原因在 TadTools，其他使用 StarRating 的模組也有同樣問題 | 已驗證 | 模組入口固定傳 `tad_player`／`psn`；`rank` 轉整數並限 1～10；限 POST、需登入、需開啟評分設定；影片要存在且有觀看權限（新增共用的 `can_view_video()`，`play()` 也改用它）。**殘留**：TadTools 的評分 `$.post` 不帶 token，CSRF 要等 TadTools 支援；`StarRating::save_rating()` 本身的問題需回報 TadTools → **a188304 更新**：評分改用 `chk_same_origin_post()`，CSRF 已防堵；剩 TadTools 本身的問題待回報 → **TadTools 更新**：`StarRating::save_rating()` 本身驗證 `mod_name`／`col_name` 格式（`^[a-z0-9_]{1,50}$`）、`col_sn` 轉整數、`rank` 限 1～10 整數；未指定 `$uid` 時需通過 token（`add_rating()` 的 `$.post` 已帶入）；`play.php` 也改驗 token。其他模組使用 StarRating 的同一個問題一併修正 → **瀏覽器實測 2026-12-03**：點星寫入 DB；同 token 可連續評分；無 token、`rank=99` 被拒 |
| MC-023 | 高／上傳 Stored XSS | `uploads.php` `upload_flv()`／`upload_pic()`／`upload_logo()`、`insert_tad_player()` | 沒有設定 Verot 的 `allowed`；Verot 預設允許 `image/*`（含 svg）與 `application/xml`，可在公開目錄放入同源 SVG。`$_FILES['image']['name']` 未清洗就存進 DB，之後串進 `play.php` 的 `og:image` 屬性 | 已驗證 | 已移除 `swf`。`tp_chk_video_ext()` 依 `Tools::$ok_video_ext` 白名單檢查影片副檔名（a188304）；封面與 logo 的 Verot `allowed` 設為 `Tools::$ok_image_mime`（jpeg／png／gif／webp），擋 SVG；`process()` 後會重設設定，縮圖前再設一次白名單（fb2a0ea）；新增時 `image` 不再存原始檔名 → **瀏覽器實測 2026-12-03**：`.txt` 影片被擋且不建資料；SVG 封面沒有寫入檔案；swf 與偽裝 `.png` 的 SVG 被 Protector 先擋，改用 CLI 跑 Verot，兩次 `process()` 都拒絕。logo 上傳未實測 → **補測 2026-12-03**：logo 上傳 SVG 被 Verot 拒絕（`image/svg`）、PNG 正常；SVG 被拒時影片資料已先建立，與封面行為一致 |
| MC-024 | 高／權限繞過 | `playlist.php`、`Tools::mk_list_json()`、`admin/main.php` `mk_all_json`、`blocks/tad_player.php`、`blocks/tad_play_list.php` | `mk_list_json()` 不看分類的 `enable_group`，會替受限分類產生公開的 `uploads/tad_player/{pcsn}_list.json`，訪客可直接下載；`playlist.php` 在權限檢查前就產生檔案；兩個播放區塊沒有檢查權限 | 已驗證 | `mk_list_json()` 只收影片 `enable_group` 為空的項目；分類訪客看不到時不寫檔並刪除舊檔，回傳內容由 PHP 直接嵌入；`playlist.php` 先檢查權限、拒絕訊息不帶標題；`tad_play_list` 區塊檢查 `chk_cate_power()`，`tad_player` 區塊改用 `can_view()`（a188304、4ec691e）。**待確認**：部署後要在後台跑一次 `mk_all_json`，確認受限分類的舊 `*_list.json` 已刪除 → **瀏覽器實測 2026-12-03**：受限分類沒有產生 `{pcsn}_list.json`；未登入開受限分類的 `playlist.php` 導回首頁 |
| MC-025 | 中／路徑穿越（限管理員） | `admin/save_sort.php`、`admin/save_cate_sort.php`、`admin/save_drag.php`、`Tools::mk_list_json()` | `save_sort.php` 把未轉型的 `$_GET['pcsn']` 交給 `mk_list_json()` 組路徑，可以寫到目錄外的 `*_list.json`；錯誤訊息會外洩 SQL 與實體路徑 | 已驗證 | `mk_list_json()` 一開始就把 `pcsn` 轉成整數，錯誤訊息只顯示檔名；`save_sort.php` 拿掉錯誤訊息中的 SQL，`pcsn` 轉整數、`psn` 預設空陣列。三支 `save_*.php` 都限 POST（已核對：後台樣板與 TadTools Ztree 都用 `$.post`）。**殘留**：仍無 token（同 MC-007） → **a188304 更新**：改用 `chk_same_origin_post()`，CSRF 已防堵 → **TadTools 更新**：token 殘留已解決（同 MC-007） → **實測涵蓋 2026-12-03**：三支 `save_*.php` 實測成功與被拒兩種情況，回應不含 SQL |
| MC-026 | 低／縱深防禦 | `Tools::chk_cate_power()` | 全域 `$xoopsModule` 若指向其他模組，會把該模組的管理員誤判為 `$tad_player_adm`。目前只有 tad_player 自己的頁面會呼叫，觸發不到 | 已驗證 | 改用 `xoops_getHandler('module')->getByDirname('tad_player')->mid()`，不再讀寫全域 `$xoopsModule`；已確認模組內沒有程式依賴原本改寫全域變數的副作用（只有 `admin/header.php` 用到，而那裡的值由核心設定） → **實測涵蓋 2026-12-03**：管理員、會員、訪客三種身分的分類權限判斷都正確 |
| MC-027 | 中／資訊外洩 | `ajax.php`、`app_api.php`、`include/search.php`、`blocks/tad_new_media.php`、`blocks/tad_hot_media.php` | `ajax.php` 不檢查權限，訪客可以列出受限分類的影片 ID 和標題（原報告說語系常數未定義，這點不成立，核心會自動載入 `main.php`）；`app_api.php` 用 `LIKE '%3%'` 判斷訪客群組，會誤判；搜尋與最新／熱門區塊沒有過濾分類權限 | 已驗證 | `ajax.php` 依 `can_view()` 過濾；`app_api.php` 改用 `FIND_IN_SET('3', …)`，分類封面只取公開影片；`search.php` 改用 `can_view()`；最新／熱門區塊依 `chk_cate_power()` 與 `can_view()` 過濾；`play.php` 同分類選單、`count_video_num()` 分類封面也過濾；`index.php` 受限分類直接拒絕，訪客群組改以 `XOOPS_GROUP_ANONYMOUS` 比對（a188304） → **瀏覽器實測 2026-12-03**：未登入時 `ajax.php`、`app_api.php`（`cate=2`、`3`）不回傳受限內容。搜尋與兩個區塊未實測 → **後台實測 2026-12-03**：訪客搜尋受限分類的影片標題搜不到，公開影片搜得到。兩個區塊未實測 → **補測 2026-12-03**：CLI 以訪客執行最新、熱門影片區塊（三種模式），受限影片（psn 3、8、19）都不出現 |
| MC-028 | 低／功能＋權限 | `link_ajax.php`、`uploads.php`／`function.php` `add_tad_player_cate()`、`admin/main.php` `mk_thumb()` | ① `link_ajax.php` 沒有登入檢查，訪客可以讓伺服器對 YouTube 發出請求；主機寫死、ID 也驗證過，只能拿來放大流量。② 第四輪的 `$keep_pcsn` 讓已無發表權的擁有者能用 `new_pcsn` 在原分類下建立子分類（本專案回歸）。③ 新分類寫死 `enable_group='1'`，也沒有設定 `enable_upload_group`。④ `mk_thumb()` 對本機檔名少加目錄 | 已驗證 | ① 已修正但未驗證：`link_ajax.php` 限同源 POST、須有發表權，輸出 JSON 標頭並跳脫，移除 meta refresh 遞迴（a188304）。② 已修正但未驗證（第五輪）；新分類判斷統一由 `tp_new_cate_name()` 處理，空白或提示字不再繞過根分類限制。④ 已修正但未驗證：`mk_thumb()` 改用 `Tools::_TAD_PLAYER_IMG_DIR` 完整路徑，並需 token。③ 已修正但未驗證：`add_tad_player_cate()` 的 `enable_group`、`enable_upload_group` 沿用上層分類；根層（只有管理員能建）兩者留空，表示所有人可看、只有管理員可發表。**殘留**：先前用前台建立、`enable_group='1'` 的舊分類不會自動修正，要到後台逐一調整 → **瀏覽器實測 2026-12-03**：③ 已驗證：在 PubCate 下新增子分類，權限沿用上層（view 空、upload 1,2）。①②④ 未實測 → **後台實測 2026-12-03**：④ 已驗證：刪掉縮圖後 `mk_thumb` 重新產生。① ② 未實測 → **補測 2026-12-03**：① 同源 POST `link_ajax.php` 回傳 JSON（`application/json`），訪客呼叫回空；② 新分類欄位填空白或提示字都不會建立分類 |
| MC-029 | 低／殘餘 XSS | `play.php`、`batch_upload.php` 的 `PHP_SELF`；`index.php`／`play.php` 的 og meta；`op_uploads_tabs.tpl` 的屬性；`Tools::mk_list_json()` | `PHP_SELF` 未跳脫就輸出到屬性；批次上傳的檔名與 `uid_name` 沒有跳脫；og meta 未跳脫，屬性名拼成 `proprery`；播放清單 JSON 沒有 `JSON_HEX_TAG`（標題已跳脫，屬縱深防禦）。另外，`*.md` 檔放在網站目錄下，可能被直接下載 | 已驗證 | `play.php`、`batch_upload.php` 改用固定檔名；批次上傳的檔名、圖檔名跳脫，`uid_name` 經 `tp_text()`，修正未定義的 `$title`；og meta 改成 `property` 並跳脫，`og:image` 改用 `s_{psn}.png`（不再拼入上傳檔名），寬高對調修正；`op_uploads_tabs.tpl` 的 `location`、`image`、`youtube` 用 `escape:'html'`；`info` 存入前經 `tp_text()`；`mk_list_json()` 改用 `JSON_HEX_TAG`。**殘留**：`*.md` 需由部署流程排除或用伺服器設定擋掉 → **實測涵蓋 2026-12-03**：播放頁 `<title>`、og meta 顯示正確，只跳脫一次 |
| MC-030 | 中／相容性 | `op_uploads_tabs.tpl`、`tad_player_admin.tpl`、`admin/main.php` `insert_tad_player_cate()`、`blocks/tad_new_media.tpl` | jQuery 4.0.0 已經移除 `.size()`，jQuery UI 1.14 也沒有 `.tabs("select")`，所以「切到批次上傳分頁」現在就壞了。`\|in_array` 修飾器在 Smarty 4.5.8 可用，要到 Smarty 5 才會壞。後台有巢狀 `<form>`，`change` 事件重複綁定；表單送 `of_csn_menu`，程式卻讀 `of_csn`，新增的子分類一律變成根分類；`tad_new_media.tpl` 把模式 `'0'` 當成 false | 已驗證 | 改用 `li` 的 `.length` 與 `.tabs("option", "active", …)`；樣板改用 `isset($enable_checked[$group_id])`（PHP 傳入 `array_flip`）；分類表單模式不輸出外層 `<form>`；`.off('change').on(...)`；新增 `posted_of_csn()`，新增與更新分類共用；`cate_count` 補 `default:0`；`tad_new_media.tpl` 改用 isset 判斷 → **後台實測 2026-12-03**：後台以 `of_csn_menu[0]` 新增、修改分類，正確掛在上層分類下。巢狀表單、事件重複綁定、`tad_new_media.tpl` 模式 `'0'` 未實測 → **補測 2026-12-03**：後台列表、分類表單、上傳與編輯頁都沒有巢狀 `<form>`；分類選單觸發兩次 change 只送兩次請求（沒有重複綁定）；區塊樣板以 `!== ''` 判斷，模式 `'0'` 正確套用 |
| MC-031 | 中／PHP 8 執行期 | 多檔（見原報告） | 非上傳者沒有設定 `$isUploader`；關閉評分時 `$star_rating` 未定義；`playlist.php` 的 `$cate[$pcsn]` 鍵名錯誤；`app_api.php` 的 `$location` 未定義；`admin/index.php` 呼叫兩次 `xoops_cp_footer()`；英文語系缺兩個常數；`index.php` 的 `SELECT *` 欄位錯位，但那幾個變數沒用到。`list() = false` 只有 PHP 8.5 會警告；讀取 `false['x']` 在各版本都會警告 | 已驗證 | 全模組 41 處 `list() = fetchRow()` 改成 `fetchRow() ?: null`（PHP 8.5 下，連 `while` 迴圈的最後一次也會警告，已實測）；`$isUploader` 預設 false；`$star_rating` 預設空字串；`play()` 查無影片時改走無權限訊息；`playlist.php` 改讀 `$cate['title']`；`app_api.php` 傳入 `location`，外部連結不補目錄，`dir_count`／`file_count` 補預設值，分類標題 decode；`admin/index.php` 拿掉重複的 footer；`index.php` 改成明確欄位；`uploads.php` 補 `??`；`link_ajax.php` 空 ID 不連線、回應失敗給空字串；`blocks/tad_player.php` 空表直接回空字串，拿掉重複查詢，`pcsn` 轉整數；`search.php` 補 `$arr`，`andor`／`userid` 白名單與轉型，改用 `strtotime`（刪除 `tadplayer_tnsday2ts()`）；刪除沒人呼叫的 `hot_media()`；英文語系補兩個常數。**待確認四項已核對**：① N+1 成立：`can_view()` 每筆影片都呼叫 `chk_cate_power()` 掃整個分類表（搜尋、區塊、`ajax.php`、`play.php` 選單），`get_tad_player_cate_option()` 每層遞迴都重跑 `GROUP BY` 與 `chk_cate_power()` → 兩者改成請求內 static 快取。`count_video_num()` 每個分類仍是遞迴 2～3 次查詢，學校規模可接受，未改；② `chk_uid()` 成立：沒有限定 `TABLE_SCHEMA`，同主機其他資料庫有同名表時會誤判；另外只檢查 `tad_player`，但 `go_update4()` 以 `smallint` 建評分表，uid 超過 65535 會被截斷 → 加 `TABLE_SCHEMA = DATABASE()`，兩個表都檢查；③ `helpheader` 不成立：`modinfo.php` 有定義、`help.html` 有引用，只是說明內容是空白範本（「此模組為...」）；④ `col_name` 長度：`mysql.sql` 是 50，`go_update4()` 是 255，只是不一致，InnoDB 下建表正常（已實測）→ 改成 50，與 `mysql.sql` 及 StarRating 的格式限制一致 → **補測 2026-12-03**：今天實測的各頁面（播放、清單、搜尋、上傳、批次匯入、後台、`app_api.php`）除錯訊息都是 0 筆；區塊在 CLI 執行無警告 |
| MC-032 | 中／功能（MySQL 相容） | `batch_upload.php` `tad_player_batch_import()` | INSERT 沒有填 `content`，此欄為 `TEXT NOT NULL` 且無預設值；MySQL 8 預設的 strict mode 下會 `ERROR 1364`，批次匯入整個失敗 | 已驗證 | INSERT 補上 `content=''`。已在本機用 MySQL 8 預設 `sql_mode` 重現錯誤，修正後的 INSERT 成功；其他寫入 `tad_player`、`tad_player_cate` 的 INSERT 都有給齊無預設值的欄位 → **瀏覽器實測 2026-12-03**：批次匯入一部影片成功 |

## 稽核紀錄

### 2026-12-03｜瀏覽器實測（ego-browser，本機 admin 與未登入訪客）

- 新發現：TadTools `StarRating::get_avg_rank()` 沒人評分時 `round(null)` deprecated（列表頁每部影片一個）；中文語系缺 `_MD_TADPLAYER_DB_SELECT_ERROR1`（`function.php` 查詢失敗時 PHP 8 會 Undefined constant 致命錯誤）
- 已修正：上述兩項（TadTools e5da9a47；本模組 `language/tchinese_utf8/main.php`）
- 已驗證：
  - 模組更新 `onUpdate` 無錯誤
  - 評分：點星寫入 DB；token 可重複使用；無 token、rank=99 被拒（MC-007）
  - 後台影片排序、Ztree 分類排序／拖曳：有 token 成功，無 token 被拒；分類拖進自己底下被拒
  - 上傳：`.txt` 影片被 `tp_chk_video_ext()` 擋下、沒有建立資料；SVG 封面沒有寫入任何檔案；新增子分類沿用上層權限（view 空、upload 1,2）（MC-028 ③）；批次匯入成功（MC-032）
  - 未登入：受限分類的 `index.php`、`play.php`、`playlist.php` 都導回首頁；`ajax.php`、`ajax_menu.php`（含 `chk_view=0`）、`app_api.php`（`cate=2`、`3`）不回傳受限內容；受限分類沒有 `{pcsn}_list.json`
  - 測試資料（psn 12～14、分類 4）已透過介面刪除，檔案與 JSON 一併清除
- 重新開啟：無
- 未執行的驗證與原因：swf 與偽裝成 `.png` 的 SVG 在進模組前就被 XOOPS Protector 擋下（並登出），改用 CLI 直接跑 Verot 驗證兩次 `process()` 都拒絕（MIME `image/svg`，寫入 0 檔）；英文介面需要改全站語系，改以比對語系常數代替（英文齊全）
- 未處理（範圍外）：佈景 school2022 用 `|strpos`、`|intval` 修飾器，Smarty 5 會壞；TadTools Verot `class.upload.php` 有 dynamic property deprecated；本機 MemberSub（pcsn=3）是舊的根分類權限，需後台手動調整

### 2026-12-03｜MC-031 待確認四項核對

- 新發現：無新編號（都記在 MC-031）
- 已修正：`class/Tools.php` `chk_cate_power()` 請求內快取；`function.php` `get_tad_player_cate_option()` 影片數快取；`class/Update.php` `chk_uid()` 限定目前資料庫並檢查兩個表，`go_update4()` 的 `col_name`／`uid` 型別與 `mysql.sql` 一致
- 已驗證：PHP 8.3、8.5 `-l` 通過；`chk_uid()` 的查詢在本機 DB 實測（smallint 0 筆、mediumint 2 筆）；`varchar(255)` 主鍵在本機 InnoDB／utf8mb4 可建立；確認新增分類後都會 redirect，快取不會拿到過期權限
- 重新開啟：無
- 未執行的驗證與原因：沒有瀏覽器實測；沒有大量分類的資料可量測查詢數
- 建議接手順序：瀏覽器整體實測（見前幾筆）→ 依需要補 `help.html` 說明內容
- 補記：使用者說明正式環境是 MySQL（本機是 MariaDB 11.8）。改以 MySQL 角度重看：`rank` 在 MySQL 8 是保留字，SQL 內都有加反引號；`GROUP BY` 查詢都符合 `ONLY_FULL_GROUP_BY`；`SHOW INDEX ... WHERE`、`DATABASE()`、多表 UPDATE 自我 JOIN 都相容。新發現 MC-032（strict mode 下批次匯入失敗），已修正。前面的 `EXPLAIN` 與建表實測是在 MariaDB 上做的，MySQL 上的結果預期相同，但沒有實測

### 2026-12-03｜MC-014 索引；TadTools 端修正（MC-007、022、025 殘留）

- 新發現：無
- 已修正：MC-014（`sql/mysql.sql`、`class/Update.php`、`include/onUpdate.php`）；TadTools `class/StarRating.php`、`class/Ztree.php`；tad_player `admin/save_*.php`、`admin/main.php`、`templates/tad_player_admin.tpl`、`class/Tools.php`、`play.php`
- 已驗證：PHP 8.3、8.5 `-l` 通過；本機 DB 已套用兩個索引並跑 `EXPLAIN` 確認有用上；`save_rating()` 自我檢查 9 種情況（合法、字串數字、0、11、夾帶字元、資料表名注入、欄位名注入、無 token、指定 uid 免 token）在 PHP 8.3、8.5 通過（腳本在 scratchpad）
- 重新開啟：無
- **相依性**：tad_player 的排序、拖曳、評分現在需要新版 TadTools 送出 token；只更新 tad_player、TadTools 仍是舊版時，這三項會失效。兩個模組要一起部署
- 未執行的驗證與原因：沒有瀏覽器實測；`Update::add_index()` 沒有透過模組升級流程實際執行（本機索引是直接下 SQL 建的）
- 建議接手順序：瀏覽器實測評分、後台分類拖曳／排序、影片排序（連續多次）→ 在其他站跑一次模組升級確認 `add_index()`

### 2026-12-03｜MC-028 ③：前台新分類的預設權限

- 新發現：無
- 已修正：MC-028 ③（`function.php` `add_tad_player_cate()`）。使用者授權由我決定：沿用上層分類的觀看／發表群組，根層留空
- 已驗證：PHP 8.3、8.5 `-l` 通過
- 重新開啟：無
- 未執行的驗證與原因：沒有資料庫實測；前台、批次上傳新增子分類後，要確認子分類的權限跟上層一致
- 建議接手順序：實測新增子分類 → 後台把舊的 `enable_group='1'` 前台分類改回正確群組

### 2026-12-03｜回填：a188304、fb2a0ea、4ec691e 的修正

- 新發現：無
- 已修正（回填，程式已在先前 commit 完成）：MC-023（`uploads.php`、`class/Tools.php`）、MC-024（`class/Tools.php`、`playlist.php`、`blocks/`）、MC-027（`ajax.php`、`app_api.php`、`include/search.php`、`blocks/tad_new_media.php`、`blocks/tad_hot_media.php`、`play.php`、`index.php`、`function.php`）、MC-028 ①④（`link_ajax.php`、`admin/main.php`）；殘留更新：MC-007／025、MC-015、MC-022 改以同源檢查擋 CSRF，DNS rebinding 已處理
- 已驗證：只做靜態核對（對照 `git show` 與目前程式碼）
- 重新開啟：無
- 未執行的驗證與原因：沒有瀏覽器與資料庫實測
- 仍未修：MC-014（索引）、MC-022 TadTools 上游、MC-006／016 舊資料、MC-029 `*.md` 部署排除、MC-031 待確認四項
- 建議接手順序：實測上傳（含 SVG、swf 被擋）、受限分類播放清單、訪客瀏覽受限分類、`link_ajax`、評分 → 後台跑 `mk_all_json` 清除舊 JSON → MC-014

### 2026-12-03｜第五輪修正：不改變權限行為的項目（MC-022、025、026、029、030、031、MC-028 ②）

- 新發現：無（MC-031 補記：PHP 8.5 下，`while (list() = fetchRow())` 迴圈結束時也會警告，影響全模組 41 處）
- 已修正：MC-022（`play.php`、`function.php`）、MC-026（`class/Tools.php`，使用者追加）、MC-025（`admin/save_sort.php`、`admin/save_cate_sort.php`、`admin/save_drag.php`、`class/Tools.php`）、MC-028 ②（`function.php`）、MC-029（`play.php`、`index.php`、`batch_upload.php`、`uploads.php`、`templates/op_uploads_tabs.tpl`、`class/Tools.php`）、MC-030（`templates/op_uploads_tabs.tpl`、`templates/tad_player_admin.tpl`、`templates/blocks/tad_new_media.tpl`、`admin/main.php`、`uploads.php`）、MC-031（另含 `interface.php`、`playlist.php`、`app_api.php`、`link_ajax.php`、`blocks/tad_player.php`、`include/search.php`、`admin/index.php`、`language/english/main.php`，以及各檔的 `?: null`）
- 已驗證：PHP 8.3／8.4／8.5 `-l` 通過；verify.php 無問題；xlint 104 error／87 warn（原 106／88，沒有新的規則類型）；scratchpad 自我檢查擴充到 47 項，在 PHP 8.3、8.5 的 E_ALL 下通過（新增 `chk_upload_write()` 的 8 種情況、`can_view_video()` 6 種、`JSON_HEX_TAG`）；用站上 Smarty 4.5.8 實際渲染改過的 3 個樣板，12 項在 PHP 8.3、8.5 下通過（群組勾選、jQuery 4 分頁寫法、屬性跳脫、區塊模式 0、後台表單不巢狀、token 只有一個）
- 重新開啟：無
- 未執行的驗證與原因：沒有瀏覽器與資料庫實測；評分、排序、拖曳、批次上傳分頁切換、後台新增子分類都需要實際操作；Smarty 5 沒有實測環境
- 建議接手順序：實測「評分」「切到批次上傳分頁」「後台新增第二層子分類」「後台拖曳排序」「僅文字模式的最新影音區塊」「英文介面上傳頁」→ 另開 session 跑 `/code-review` → 由使用者決定 MC-023、024、027、028 的方向

### 2026-12-03｜第五輪：另一個 agent 的唯讀稽核報告，逐條核對

- 新發現：MC-022～MC-031
- 更正原報告：MC-027 的「語系常數未定義」不成立；MC-031 的 `list() = false` 只有 PHP 8.5 會警告；MC-026 觸發不到，降為低；MC-030 的 Smarty 部分現在可用，jQuery 部分現在就壞了，嚴重度由高降為中；MC-028 只能放大流量，降為低；MC-029 的 `JSON_HEX_TAG` 屬縱深防禦，降為低
- 已修正：無（本筆只記錄核對結果，修正記在下一筆）
- 已驗證：只做靜態核對；PHP 8.3、8.4、8.5 下實測 `list() = false` 的行為
- 重新開啟：無（MC-028 ② 是第四輪 MC-002 修正造成的回歸，另立新號追蹤）
- 未執行的驗證與原因：N+1 次數、`chk_uid()` 的 `TABLE_SCHEMA`、`helpheader` 殘留、StarRating 在嚴格 SQL 模式下的行為，都沒有逐一核對
- 建議接手順序：先修不改變權限行為的項目：MC-022、025、029、030、031，以及 MC-028 ② → 由使用者決定 MC-023、024、027、028 的方向

### 2026-12-03｜第四輪：外部 code review 意見逐條核對

- 新發現：MC-020、MC-021（MC-021 是本輪自行核對時發現）。其餘併入原編號：
  - MC-015 回歸：編輯影片會清空封面（本機檔名 `12.png` 被 SSRF 檢查擋下，存成空值）→ 封面預設沿用資料庫現值，只有網址被改過才重新檢查；本站主機的圖片網址放行
  - MC-016 回歸：HTMLPurifier 預設規則會刪掉 `//`、http、不含 www 的 YouTube 內嵌，以及 allowfullscreen、target、id、貼上的 base64 圖片、video／audio → 放寬白名單（多了 Google 雲端硬碟／文件、Facebook 內嵌）
  - MC-016 回歸：`getYTid()` 不認得 `/live/` 和 11 碼 ID，會默默存成空值；`/embed/videoseries` 被誤判成 ID → 補上支援；`tp_youtube()` 在網址有填卻無法辨識時會中止並提示（新增語系常數 `_MD_TADPLAYER_YOUTUBE_INVALID`），而且驗證時機移到建立任何資料之前
  - MC-018：`upload_flv()` 用 `mb_substr(-4)` 取主檔名，副檔名不是 3 碼（webm 等）時存檔名會錯；換檔後舊檔沒有刪除 → 改用 `pathinfo`，location 改存 Verot 實際的 `file_dst_name`，成功後刪除舊檔；檔案上傳移到主 UPDATE 之後執行
  - MC-008：批次刪除沒勾任何影片時，`foreach` 遇到 null 會出現警告 → 改走 `video_ids()`
  - MC-002：擁有者對影片目前所在分類已無發表權時，編輯會把影片改成未分類 → 選單一定列出目前分類，`chk_upload_write()` 也允許維持目前分類
  - MC-006：`tp_text()` 改成完整跳脫（double_encode 設為 true），使用者輸入的實體文字會照字面保存。註：review 描述的「Use <br> tag 原樣存入」不正確，`<` 一定會被轉成 `&lt;`；真正的問題在使用者直接輸入的實體文字
- 已修正：`function.php`、`uploads.php`、`class/Tools.php`、`admin/main.php`、`ajax_menu.php`、`language/english/main.php`、`language/tchinese_utf8/main.php`
- 已驗證：PHP 8.3／8.4／8.5 `-l` 通過；verify.php 無問題；自我檢查擴充到 32 項，在 PHP 8.3 與 8.5 的 E_ALL 下全部通過（涵蓋 live、videoseries、中止路徑、本站主機、本機檔名、完整跳脫、purify 白名單）；xlint 106 error／88 warn，多出的 1 個是 `upload_flv()` 新增的 location UPDATE，屬舊架構 ENTRY-SQL
- 重新開啟：無（都在原編號內修正）
- 未執行的驗證與原因：沒有瀏覽器與資料庫實測；Verot 的 `file_dst_name` 實際值與換檔流程需要上傳實測
- 建議接手順序：實測「只改標題不動封面」「換成 webm 檔」「YouTube live／短網址」「後台批次刪除不勾任何影片」「舊影片重存說明後內嵌仍在」→ 再跑一次 /code-review

### 2026-12-03｜第三輪：外部 code review 意見逐條核對

- 新發現：MC-015～MC-019。另有 4 項是第二輪修正引入的問題，已併入原編號：MC-002（檢查用 `$_REQUEST`、寫入用 `$_POST`，兩邊的值可能不同 → 統一改用 `$_POST`；未分類 pcsn=0 被擋 → 恢復允許）、MC-001（批次上傳的分類選單看不到有權限的子分類 → 上層改成不可選的 option，仍列出子分類）、MC-003（批次刪除遇到已不存在的影片就整批中斷 → 改成略過）、MC-006（純文字出口出現 `&amp;` → app_api JSON、佈景 meta、核心搜尋先 decode 再輸出）
- 已修正：`function.php`、`uploads.php`、`batch_upload.php`、`play.php`、`app_api.php`、`include/search.php`、`class/Tools.php`、`admin/main.php`
- 已驗證：PHP 8.3／8.4／8.5 `-l` 通過；verify.php 無問題；xlint 105 error／90 warn（沒有新的規則類型）；自我檢查腳本 20 項在 PHP 8.3 與 8.5 的 E_ALL 下全部通過（腳本在 scratchpad，不在模組內），涵蓋 YouTube ID、SSRF、location、tp_text、HTMLPurifier。Review 第 8 點核對後發現樣板沒有用到 `video.width`，所描述的畫面錯誤實際上不會出現
- 重新開啟：無（上述 4 項在原編號內修正）
- 未執行的驗證與原因：沒有瀏覽器與資料庫實測
- 建議接手順序：照前次清單實測，另外加測：上傳時選「未分類」、批次上傳的分類選單、編輯時換檔失敗、YouTube 短網址

### 2026-12-03｜第二輪：MC-003（授權規則 A）、MC-006、MC-007、MC-011～013

- 新發現：無（MC-013 補記多表 DELETE 語法錯誤）
- 已修正：MC-003（`function.php`、`uploads.php`、`play.php`、`index.php`、`templates/op_play.tpl`）、MC-006（`function.php`、`uploads.php`、`batch_upload.php`、`admin/main.php`、`play.php`、`class/Tools.php`）、MC-007（`admin/main.php`、`templates/tad_player_admin.tpl`，部分）、MC-011（`function.php`）、MC-012（`class/Tools.php`、`admin/main.php`）、MC-013（`class/Update.php`、`include/onUpdate.php`）
- 已驗證：所有變更的 PHP 檔在 PHP 8.3.36／8.4.27／8.5.12 `-l` 通過；verify.php A/B/C 無問題；xlint 從 114 降到 106 error（VAR-VAR 4→0、SQL-NOCHECK 4→0），99 warn 不變
- 重新開啟：無
- 未執行的驗證與原因：沒有 `local.json`、沒有瀏覽器實測；模組升級流程沒有實際執行
- 建議接手順序：實測 MC-001～007 → 評估 MC-014 索引 → 決定 MC-006 舊資料與 URL 欄位要不要處理

### 2026-12-03｜全模組首次檢查（前台入口、AJAX／API、上傳、後台）

- 新發現：MC-001～MC-014
- 已修正：MC-001（`batch_upload.php`、`function.php`）、MC-002（`uploads.php`、`function.php`、`templates/op_uploads_tabs.tpl`）、MC-004（`app_api.php`）、MC-005、MC-008（`admin/main.php`）、MC-009（`class/Tools.php`）、MC-010（`ajax_menu.php`）
- 已驗證：PHP 8.3.36／8.4.27／8.5.12 `-l` 全部通過；verify.php A/B/C 無問題；xlint 修正前後皆為 114 error／99 warn（多數是舊架構的 ENTRY-SQL）。功能與權限尚未實測
- 重新開啟：無
- 未執行的驗證與原因：沒有 `local.json`，未連資料庫，未做瀏覽器實測；Smarty 3／4／5 與 jQuery 4.0 沒有實際渲染
- 建議接手順序：MC-003（先決定授權規則）→ MC-006 → MC-007 → 實測 MC-001／002／004 → MC-011～014
