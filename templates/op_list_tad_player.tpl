<h3 class="visually-hidden"><{$smarty.const._MD_TADPLAYER_VIDEO_LIST}></h3>
<script>
  $(document).ready(function(){
    function loadMenu2(pcsn) {
      $.post("ajax.php", {op: "get_menu", pcsn: pcsn, psn: '<{$psn|default:''}>'}, function(data) {
        if (data) {
          $("#menu2").html(data);
          $("#menu2_form").show();
        } else {
          $("#menu2").html('');
          $("#menu2_form").hide();
        }
      });
    }

    loadMenu2($("#menu1").val());

    $("#menu1").on('change', function(){
      loadMenu2($(this).val());
    });

    $("#menu2_form").on('submit', function(e){
      if (!$("#menu2").val()) {
        e.preventDefault();
        $("#menu2").trigger('focus');
      }
    });

    var hh = $('div.thumb_height').width() * 0.75;
    $('div.thumb_height').css('height', hh);
  });
</script>

<nav aria-label="<{$smarty.const._MD_TADPLAYER_CATE_NAV}>" class="mb-4">
  <div class="row g-2">
    <div class="col-sm-4">
      <form action="index.php" method="get" class="input-group">
        <label class="visually-hidden" for="menu1"><{$smarty.const._MD_TADPLAYER_SELECT_CATE}></label>
        <select id="menu1" name="pcsn" class="form-select">
          <{$cate_select|default:''}>
        </select>
        <button type="submit" class="btn btn-outline-secondary"><{$smarty.const._MD_TADPLAYER_GO}></button>
      </form>
    </div>
    <div class="col-sm-8">
      <form action="play.php" method="get" id="menu2_form" class="input-group" style="display: none;">
        <label class="visually-hidden" for="menu2"><{$smarty.const._MD_TADPLAYER_SELECT_VIDEO}></label>
        <select id="menu2" name="psn" class="form-select">
        </select>
        <button type="submit" class="btn btn-outline-secondary"><{$smarty.const._MD_TADPLAYER_GO}></button>
      </form>
    </div>
  </div>
</nav>

<{$rating_js|default:''}>

<{if $sub_cate|default:false}>
  <div class="row">
    <{foreach from=$sub_cate item=cate}>
      <div class="col-sm-3 d-flex align-items-stretch">
        <div class="card w-100 mb-3 position-relative">
          <img class="card-img-top img-fluid w-100" src="<{$cate.pic}>" alt="">
          <div class="card-body">
            <h4 class="card-title fs-5 text-center">
              <a href="index.php?pcsn=<{$cate.pcsn}>" class="stretched-link text-decoration-none"><{$cate.title}></a>
            </h4>
            <div class="card-text text-center text-body-secondary small">
              <div><{$cate.num}></div>
              <{if $cate.pcsn_num|default:false}><div><{$cate.pcsn_num}></div><{/if}>
            </div>
          </div>
        </div>
      </div>
    <{/foreach}>
  </div>
<{/if}>

<{if $content|default:false}>
  <div class="row">
    <{foreach item=video from=$content}>
      <div class="col-sm-3 d-flex align-items-stretch">
        <div class="card w-100 mb-3 position-relative">
          <img class="card-img-top img-fluid w-100" src="<{$video.pic}>" alt="">
          <div class="card-body">
            <div class="card-text text-center">
              <{if $video.post_date|default:false}>
                <div class="d-flex justify-content-between align-items-center text-body-secondary small mb-2">
                  <span><{$video.post_date}></span>
                  <span class="badge text-bg-secondary"><{$video.counter}></span>
                </div>
              <{/if}>
              <{if $rating_js|default:false}><div id="rating_psn_<{$video.psn}>" class="position-relative z-1 mb-2"></div><{/if}>
            </div>
            <h4 class="card-title fs-6 mb-0">
              <{if $video.url|default:false}>
                <a href="<{$video.url}>" class="stretched-link text-decoration-none"><{$video.img_title}></a>
              <{else}>
                <{$video.img_title}>
              <{/if}>
            </h4>
          </div>
        </div>
      </div>
    <{/foreach}>
  </div>
<{/if}>


<div class="text-center my-3">
  <{$bar|default:''}>
</div>


<div class="text-center my-3">
  <{$push|default:''}>
</div>
