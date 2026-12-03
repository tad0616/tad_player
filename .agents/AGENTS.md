# tad_player 模組專屬規範

> XOOPS 通用規則（核心物件、安全性、架構鐵則、TadTools、CodeGraph 邊界）
> 由全域 Skill `xoops-core-dev` 提供，此處不重複。

---

## 1. 模組基本資訊

| 項目 | 值 |
|---|---|
| 模組名稱 | `tad_player`（影音播放） |
| 命名空間 | `XoopsModules\Tad_player` |
| 架構書 | `待確認` |
| 管理員 Session | 無；以全域變數 `$tad_player_adm` 判斷（`admin/header.php` 設 true，前台由 `function.php`／`interface.php`／`Tools::chk_cate_power()` 以 `isAdmin()` 設定） |
| 資料表 | `tad_player_cate`, `tad_player`, `tad_player_rank` |

---

## 2. 檔案結構速查

```text
入口分發（無 SQL）：admin/about.php, admin/index.php, admin/main.php, admin/menu.php, admin/save_cate_sort.php, admin/save_drag.php, admin/save_sort.php, ajax.php, ajax_menu.php, app_api.php, batch_upload.php, function.php, index.php, link_ajax.php, play.php, playlist.php, uploads.php
業務邏輯：class/Helper.php, class/Tools.php, class/Update.php
樣板：language/english/help/helpheader.tpl, language/tchinese_utf8/help/helpheader.tpl, templates/blocks/sub_block_mode_0.tpl, templates/blocks/sub_block_mode_1.tpl, templates/blocks/sub_block_mode_2.tpl, templates/blocks/tad_hot_media.tpl, templates/blocks/tad_new_media.tpl, templates/blocks/tad_play_list.tpl, templates/blocks/tad_player.tpl, templates/op_list_tad_player.tpl, templates/op_play.tpl, templates/op_playlist.tpl, templates/op_uploads_tabs.tpl, templates/tad_player_admin.tpl, templates/tad_player_index.tpl
前端 JS：class/jquery.thumbs/jquery.thumbs.js
語言包：language/english/admin.php, language/english/batch.php, language/english/blocks.php, language/english/help/helpheader.tpl, language/english/main.php, language/english/modinfo.php, language/tchinese_utf8/admin.php, language/tchinese_utf8/batch.php, language/tchinese_utf8/blocks.php, language/tchinese_utf8/help/helpheader.tpl, language/tchinese_utf8/main.php, language/tchinese_utf8/modinfo.php
```

---

## 3. 模組特有注意事項

- **分類權限**：`tad_player_cate.enable_group`（觀看）與 `enable_upload_group`（發表）存逗號分隔群組 ID；一律經 `Tools::chk_cate_power($kind)` 取得可用分類，`'upload'` 時空值＝無人可發表，觀看時空值＝全開放。
- **上傳者旗標**：`interface.php` 依 `chk_cate_power('upload')` 設 `$upload_powers`、`$isUploader`；`uploads.php` 以此擋未授權者。
- **上傳路徑**：`uploads/tad_player/`（`flv/`、`img/`、`logo/`）；批次匯入暫存 `uploads/tad_player_batch_uploads/user_{uid}/`。
- **高風險入口**（稽核對焦）：`admin/main.php`（`del`、`move`、`mk_thumb` 等）、`admin/save_*.php`（排序 AJAX）、`uploads.php`、`batch_upload.php`（`op=import`，檔頭未見權限檢查，待確認）、`play.php`（`delete_tad_player_file`、`save_rating`）、`app_api.php`（JSON API）、`ajax.php`／`ajax_menu.php`／`link_ajax.php`（AJAX，`link_ajax.php` 會對外抓 YouTube）。
- **舊表遷移**：欄位新增寫在 `class/Update.php`（如 `enable_upload_group`），由 `include/onUpdate.php` 呼叫。
