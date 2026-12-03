<{if $block|default:false}>
  <{foreach from=$block item=video}>
    <{* 模式 '0'（僅文字）在 if 中為 false，要用 isset 判斷 *}>
    <{if isset($video.mode) && $video.mode !== ''}>
      <{include file="$xoops_rootpath/modules/tad_player/templates/blocks/sub_block_mode_`$video.mode`.tpl"}>
    <{else}>
      <{include file="$xoops_rootpath/modules/tad_player/templates/blocks/sub_block_mode_1.tpl"}>
    <{/if}>
  <{/foreach}>
  <div class="clearfix"></div>
  <div class="text-end">
    <a href="<{$xoops_url}>/modules/tad_player/index.php" class="btn btn-outline-primary btn-sm py-2 px-3 mt-2"><{$smarty.const._MB_TADPLAYER_MORE_VIDEOS}></a>
  </div>
<{/if}>