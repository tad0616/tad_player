<h3 class="visually-hidden"><{$smarty.const._MD_TADPLAYER_LIST}></h3>

<nav aria-label="<{$smarty.const._MD_TADPLAYER_CATE_NAV}>" class="alert alert-success">
  <div class="row">
    <div class="col-sm-5">
      <form action="playlist.php" method="get" class="input-group">
        <label class="visually-hidden" for="menu1"><{$smarty.const._MD_TADPLAYER_SELECT_CATE}></label>
        <select id="menu1" name="pcsn" class="form-select">
          <{$cate_select|default:''}>
        </select>
        <button type="submit" class="btn btn-outline-primary"><{$smarty.const._MD_TADPLAYER_GO}></button>
      </form>
    </div>
  </div>
</nav>

<div class="row">
  <div class="col-sm-12">
    <{if $title|default:false}>
      <h4 class="fs-4 mb-3"><{$title}></h4>
    <{/if}>
    <{$playcode|default:''}>
  </div>
</div>

<div class="text-center my-3">
  <{$push|default:''}>
</div>