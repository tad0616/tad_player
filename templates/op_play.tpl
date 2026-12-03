<script>
  $(document).ready(function(){
    $.post("ajax.php", {op: "get_menu", pcsn: $("#menu1").val(), psn: '<{$psn|default:''}>'}, function(data) {
      $("#menu2").html(data);
    });
    $("#menu1").on('change', function(){
      $.post("ajax.php", {op: "get_menu", pcsn: $("#menu1").val(), psn: '<{$psn|default:''}>'}, function(data) {
        $("#menu2").html(data);
      });
    });
    $("#menu2_form").on('submit', function(e){
      if (!$("#menu2").val()) {
        e.preventDefault();
        $("#menu2").trigger('focus');
      }
    });
  });
</script>

<nav aria-label="<{$smarty.const._MD_TADPLAYER_CATE_NAV}>" class="mb-4">
  <div class="row g-2">
    <div class="col-sm-4">
      <label class="visually-hidden" for="menu1"><{$smarty.const._MD_TADPLAYER_SELECT_CATE}></label>
      <select id="menu1" class="form-select">
        <{$cate_select|default:''}>
      </select>
    </div>
    <div class="col-sm-8">
      <form action="play.php" method="get" id="menu2_form" class="input-group">
        <label class="visually-hidden" for="menu2"><{$smarty.const._MD_TADPLAYER_SELECT_VIDEO}></label>
        <select id="menu2" name="psn" class="form-select">
        </select>
        <button type="submit" class="btn btn-outline-secondary"><{$smarty.const._MD_TADPLAYER_GO}></button>
      </form>
    </div>
  </div>
</nav>


<{if $title|default:false}>
  <h3 class="fs-2 mb-3"><{$title|default:''}></h3>
<{else}>
  <h3 class="visually-hidden"><{$smarty.const._MD_TADPLAYER_PLAY_VIDEO}></h3>
<{/if}>


<{if $content|default:false}>
  <div class="alert alert-info">
    <{$content|default:''}>
  </div>
<{/if}>

<div class="row">
  <div class="col-sm-12">
    <{$media|default:''}>
  </div>
</div>


<div class="row my-3 align-items-center">
  <div class="col-sm-7">
    <{$push|default:''}>
  </div>

  <div class="col-sm-2">
    <{$star_rating|default:''}>
  </div>

  <div class="col-sm-3 text-end">
    <{if $can_edit|default:false}>
      <button type="button" class="btn btn-danger" onclick="delete_tad_player_file_func(<{$psn|default:0}>)"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>

      <a href="<{$xoops_url}>/modules/tad_player/uploads.php?psn=<{$psn|default:''}>#fragment-1" class="btn btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
    <{/if}>
  </div>

</div>
