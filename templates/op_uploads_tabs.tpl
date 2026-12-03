<h3 class="visually-hidden"><{$smarty.const._MD_TADPLAYER_UPLOAD}></h3>

<script>
  $(document).ready(function() {
    var $tabs = $("#tad_player_upload_tabs").tabs();
    var last_tab = $("#tad_player_upload_tabs > ul > li").length - 1;
    <{if $show_to_batch_upload|default:false}>$tabs.tabs("option", "active", last_tab);<{/if}>
  });
</script>

<div id="tad_player_upload_tabs">

  <ul>
    <li><a href="#fragment-1"><span><{$smarty.const._MD_TADPLAYER_UPLOAD}></span></a></li>
    <li><a href="batch_upload.php"><span><{$smarty.const._MD_TADPLAYER_BATCH_UPLOAD}></span></a></li>
  </ul>

  <div id="fragment-1">
    <script>
      $(document).ready(function() {
        <{$hide|default:''}>
        <{$hide_img|default:''}>

        $("#flv_where").on('change', function() {
          if ($("#flv_where").val()=="youtube") {
            $("#flv_youtube").slideDown();
            $("#flv_local").slideUp();
            $("#flv_link").slideUp();
            $("#thumb_config").hide();
          } else if ($("#flv_where").val()=="link"){
            $("#flv_link").slideDown();
            $("#flv_local").slideUp();
            $("#flv_youtube").slideUp();
            $("#thumb_config").show();
          }else{
            $("#flv_local").fadeIn();
            $("#flv_link").slideUp();
            $("#flv_youtube").slideUp();
            $("#thumb_config").show();
          }
        });


        $("#img_where").on('change', function() {
          if ($("#img_where").val()=="link"){
            $("#img_link").slideDown();
            $("#img_local").hide();
          }else{
            $("#img_local").slideDown();
            $("#img_link").hide();
          }
        });


        $('#youtube').on('change', function() {
          $('#title').val($('#youtube').val());
          $.post("link_ajax.php", { url: $('#youtube').val()},
           function(obj) {
              $('#title').val(obj.title);
              $('#creator').val(obj.author);
              CKEDITOR.instances.editor_content.setData(obj.description);
           }, 'json');
        });

        $('#LinkGet').click(function() {
          $.post("link_ajax.php", { url: $('#youtube').val()},
           function(obj) {
              $('#title').val(obj.title);
              $('#creator').val(obj.author);
              CKEDITOR.instances.editor_content.setData(obj.description);
           }, 'json');
        });
      });
    </script>

    <form action="uploads.php" method="post" id="myForm" enctype="multipart/form-data">

      <div class="alert alert-success">
        <div class="row mb-3">
          <div class="col-sm-4">
            <label class="visually-hidden" for="flv_where"><{$smarty.const._MD_TADPLAYER_SOURCE_TYPE}></label>
            <select id="flv_where" class="form-select">
              <option value="youtube" <{$selected_youtube|default:''}>><{$smarty.const._MD_TADPLAYER_YOUTUBE_FLV}></option>
              <option value="local" <{$selected_local|default:''}>><{$smarty.const._MD_TADPLAYER_UPLOAD_FLV}></option>
              <option value="link" <{$selected_link|default:''}>><{$smarty.const._MD_TADPLAYER_LINK_FLV}></option>
            </select>
          </div>
          <div class="col-sm-8">
            <div id="flv_local">
              <label class="visually-hidden" for="location_file"><{$smarty.const._MD_TADPLAYER_UPLOAD_FLV}></label>
              <input type="file" name="location" id="location_file" class="form-control">
            </div>

            <div id="flv_link">
              <label class="visually-hidden" for="location_link"><{$smarty.const._MD_TADPLAYER_LINK_FLV}></label>
              <input type="text" name="location" id="location_link" class="form-control" value="<{$location|default:''|escape:'html'}>" placeholder="<{$smarty.const._MD_TADPLAYER_FLV_LINK}>">
            </div>

            <div id="flv_youtube">
              <div class="row g-2">
                <div class="col-sm-9">
                  <label class="visually-hidden" for="youtube"><{$smarty.const._MD_TADPLAYER_YOUTUBE_FLV}></label>
                  <input type="text" name="youtube" id="youtube" class="form-control" value="<{$youtube|default:''|escape:'html'}>" placeholder="<{$smarty.const._MD_TADPLAYER_YOUTUBE_LINK}>">
                </div>
                <div class="col-sm-3">
                  <button type="button" class="btn btn-info" id="LinkGet"><{$smarty.const._MD_TADPLAYER_AUTO_GET}></button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row mb-3" id="thumb_config">
          <div class="col-sm-4">
            <label class="visually-hidden" for="img_where"><{$smarty.const._MD_TADPLAYER_THUMB_TYPE}></label>
            <select id="img_where" class="form-select">
              <option value="local" <{$selected_img_local|default:''}>><{$smarty.const._MD_TADPLAYER_UPLOAD_IMG}></option>
              <option value="link" <{$selected_img_link|default:''}>><{$smarty.const._MD_TADPLAYER_LINK_IMG}></option>
            </select>
          </div>
          <div class="col-sm-8">
            <div id="img_local">
              <label class="visually-hidden" for="image_file"><{$smarty.const._MD_TADPLAYER_UPLOAD_IMG}></label>
              <input type="file" name="image" id="image_file" class="form-control">
            </div>
            <div id="img_link">
              <label class="visually-hidden" for="image_link"><{$smarty.const._MD_TADPLAYER_LINK_IMG}></label>
              <input type="text" name="image" id="image_link" class="form-control" value="<{$image|default:''|escape:'html'}>" placeholder="<{$smarty.const._MD_TADPLAYER_IMG_LINK}>">
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <label class="col-sm-1 col-form-label text-sm-end" for="pcsn">
          <{$smarty.const._MD_TADPLAYER_OF_CSN}>
        </label>
        <div class="col-sm-3">
          <select name="pcsn" id="pcsn" size="1" class="form-select">
            <{$cate_select|default:''}>
          </select>
        </div>
        <div class="col-sm-8">
          <label class="visually-hidden" for="new_pcsn"><{$smarty.const._MD_TADPLAYER_NEW_PCSN}></label>
          <input type="text" name="new_pcsn" id="new_pcsn" class="form-control" placeholder="<{$smarty.const._MD_TADPLAYER_NEW_PCSN}>">
        </div>
      </div>



      <div class="row mb-3">
        <label class="col-sm-1 col-form-label text-sm-end" for="title">
          <{$smarty.const._MD_TADPLAYER_TITLE}>
        </label>
        <div class="col-sm-7">
          <input type="text" name="title" id="title" class="form-control" value="<{$title|default:''}>" placeholder="<{$smarty.const._MD_TADPLAYER_TITLE}>">
        </div>
        <div class="col-sm-4">
          <label class="visually-hidden" for="creator"><{$smarty.const._MD_TADPLAYER_CREATOR}></label>
          <input type="text" name="creator" id="creator" class="form-control" value="<{$creator|default:''}>" placeholder="<{$smarty.const._MD_TADPLAYER_CREATOR}>">
        </div>
      </div>


      <div class="row mb-3">
        <div class="col-sm-12">
          <{$editor|default:''}>
        </div>
      </div>


      <fieldset class="row mb-3">
        <legend class="col-form-label col-sm-2 pt-0 text-sm-end">
          <{$smarty.const._MD_TADPLAYER_ENABLE_GROUP}>
        </legend>

        <div class="col-sm-10">
          <{foreach from=$group_arr key=group_id item=group_name}>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="checkbox" name="enable_group[]" id="enable_group<{$group_id|default:''}>" value="<{$group_id|default:''}>" <{if isset($enable_checked[$group_id])}>checked<{/if}>>
              <label class="form-check-label" for="enable_group<{$group_id|default:''}>"><{$group_name|default:''}></label>
            </div>
          <{/foreach}>
        </div>
      </fieldset>

      <div class="alert alert-info">
        <{$smarty.const._MD_TADPLAYER_ENABLE_GROUP_DESC}>
      </div>

      <div class="text-center">
        <input type="hidden" name="op" value="<{$next_op|default:''}>">
        <input type="hidden" name="psn" value="<{$psn|default:''}>">
        <{$token_form|default:''}>
        <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
      </div>

    </form>
  </div>
</div>