<div id="tad-player-admin" class="container-fluid">
    <{* 分類表單模式下不開外層表單，避免與分類 <form> 巢狀 *}>
    <{if $now_op!="tad_player_cate_form"}>
    <form action="main.php" method="post">
        <{$token_form|default:''}>
    <{/if}>
        <div class="row">
            <div class="col-sm-3">
                <div style="max-height: 300px; overflow: auto;">
                    <{$ztree_code|default:''}>
                    <div id="save_msg_tree" role="status" aria-live="polite"></div>
                </div>
                <{if $now_op!="tad_player_cate_form"}>
                    <div class="d-grid gap-2">
                        <a href="main.php?op=tad_player_cate_form" class="btn btn-info"><{$smarty.const._MA_TADPLAYER_ADD_CATE}></a>
                    </div>
                    <{if $data|default:false}>
                        <fieldset class="mt-3">
                            <legend class="fs-5 fw-bold mb-3"><{$smarty.const._MA_TADPLAYER_THE_ACT_IS}></legend>
                            <div class="row mb-3">
                                <div class="col-sm-12">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="op" id="del" value="del">
                                        <label class="form-check-label" for="del"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></label>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="op" id="move" value="move">
                                        <label class="form-check-label" for="move"><{$smarty.const._MA_TADPLAYER_MOVE_TO}></label>
                                    </div>
                                </div>
                                <div class="col-sm-8">
                                    <label class="visually-hidden" for="batch_new_pcsn"><{$smarty.const._MA_TADPLAYER_MOVE_TO}></label>
                                    <select name="new_pcsn" id="batch_new_pcsn" onchange="select_action('move')" class="form-select"><{$option|default:''}></select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="op" id="add_title" value="add_title">
                                        <label class="form-check-label" for="add_title"><{$smarty.const._MA_TADPLAYER_ADD_TITLE}></label>
                                    </div>
                                </div>
                                <div class="col-sm-8">
                                    <label class="visually-hidden" for="batch_add_title"><{$smarty.const._MA_TADPLAYER_ADD_TITLE}></label>
                                    <input type="text" name="add_title" id="batch_add_title" class="form-control" onfocus="select_action('add_title')" oninput="select_action('add_title')">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="op" id="add_info" value="add_info">
                                        <label class="form-check-label" for="add_info"><{$smarty.const._MA_TADPLAYER_ADD_INFO}></label>
                                    </div>
                                </div>
                                <div class="col-sm-8">
                                    <label class="visually-hidden" for="batch_add_info"><{$smarty.const._MA_TADPLAYER_ADD_INFO}></label>
                                    <textarea name="add_info" id="batch_add_info" class="form-control" onfocus="select_action('add_info')" oninput="select_action('add_info')"></textarea>
                                </div>
                            </div>
                        </fieldset>

                        <div class="text-center">
                            <input type="hidden" name="pcsn" value="<{$pcsn|default:''}>">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
                        </div>
                    <{/if}>
                <{/if}>
            </div>

            <div class="col-sm-9">

                <{if $pcsn|default:false}>
                    <div class="row align-items-center mb-3">
                        <div class="col-sm-4">
                            <h3 class="fs-4 mb-0">
                                <a href="../index.php?pcsn=<{$pcsn|default:''}>"><i class="fa fa-square-caret-right" aria-hidden="true"></i> <{$cate.title}></a>
                            </h3>
                        </div>

                        <div class="col-sm-8 text-end">
                            <div class="d-flex flex-wrap gap-2 justify-content-sm-end mt-2 mt-sm-0">
                                <a href="main.php?op=mk_list_json&pcsn=<{$pcsn|default:''}>" class="btn btn-success"><{$smarty.const._MA_TADPLAYER_MK_JSON}></a>
                                <button type="submit" form="mk_thumb_form" class="btn btn-info"><{$smarty.const._MA_TADPLAYER_MK_THUMBS}></button>
                                <button type="button" class="btn btn-danger" onclick="delete_tad_player_cate_func(<{$cate.pcsn|default:0}>)" <{if ($cate_count.$pcsn|default:0) > 0}>disabled<{/if}>><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                                <a href="main.php?op=tad_player_cate_form&pcsn=<{$pcsn|default:''}>" class="btn btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                            </div>
                        </div>
                    </div>
                <{/if}>

                <{if $now_op=="tad_player_cate_form"}>
                    <style>
                        #tad-player-admin .csn_menu,
                        #tad-player-admin .of_csn_menu,
                        #tad-player-admin .m_csn_menu,
                        #tad-player-admin .p_csn_menu {
                            min-width: 130px;
                            max-width: 100%;
                            min-height: 44px;
                            padding: 0.375rem 0.5rem;
                            border: 1px solid #6c757d;
                            border-radius: 0.375rem;
                        }
                    </style>
                    <script>
                        $(document).ready(function(){
                        <{if $path_arr|default:false}>
                            <{foreach from=$path_arr key=i item=sn}>
                            make_option('of_csn_menu','<{$i|default:''}>','<{$sn.of_csn}>','<{$sn.def_csn}>');
                            <{/foreach}>
                        <{else}>
                            make_option('of_csn_menu',0,0,0);
                        <{/if}>
                        });

                        function make_option(menu_name , num , of_csn , def_csn){
                        $('#'+menu_name+num).show();
                        $.post('../ajax_menu.php',  {'of_csn': of_csn , 'def_csn': def_csn, 'chk_view': 0, 'chk_up': 0} , function(data) {
                            $('#'+menu_name+num).html("<option value=''>/</option>"+data);
                        });

                        $('.'+menu_name).off('change').on('change', function(){
                        var menu_id= $(this).prop('id');
                        var len=menu_id.length-1;
                        var next_num = Number(menu_id.charAt(len))+1
                            var next_menu = menu_name + next_num;
                            $.post('../ajax_menu.php',  {'of_csn': $('#'+menu_id).val(), 'chk_view': 0, 'chk_up': 0} , function(data) {
                            if(data==""){
                                $('#'+next_menu).hide();
                            }else{
                                $('#'+next_menu).show();
                                $('#'+next_menu).html("<option value=''>/</option>"+data);
                            }
                            });
                        });
                        }

                    </script>
                    <div class="card card-body bg-light my-1">
                        <form action="main.php" method="post" id="myForm" enctype="multipart/form-data">

                        <div class="row mb-3">
                            <label class="col-sm-2 col-form-label text-sm-end" for="of_csn_menu0">
                            <{$smarty.const._MA_TADPLAYER_OF_CSN}>
                            </label>
                            <div class="col-sm-10 d-flex flex-wrap gap-2">
                                <select name="of_csn_menu[0]" id="of_csn_menu0" class="of_csn_menu"><option value=''></option></select>
                                <select name="of_csn_menu[1]" id="of_csn_menu1" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 2"></select>
                                <select name="of_csn_menu[2]" id="of_csn_menu2" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 3"></select>
                                <select name="of_csn_menu[3]" id="of_csn_menu3" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 4"></select>
                                <select name="of_csn_menu[4]" id="of_csn_menu4" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 5"></select>
                                <select name="of_csn_menu[5]" id="of_csn_menu5" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 6"></select>
                                <select name="of_csn_menu[6]" id="of_csn_menu6" class="of_csn_menu" style="display: none;" aria-label="<{$smarty.const._MA_TADPLAYER_OF_CSN}> 7"></select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-sm-2 col-form-label text-sm-end" for="cate_title">
                            <{$smarty.const._MA_TADPLAYER_TITLE}>
                            </label>
                            <div class="col-sm-10">
                            <input type="text" name="title" id="cate_title" class="form-control" value="<{$title|default:''}>" placeholder="<{$smarty.const._MA_TADPLAYER_TITLE}>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-sm-2 col-form-label text-sm-end" for="enable_group">
                            <{$smarty.const._MA_TADPLAYER_ENABLE_GROUP}>
                            </label>
                            <div class="col-sm-4">
                            <{$enable_group|default:''}>
                            </div>
                            <label class="col-sm-2 col-form-label text-sm-end" for="enable_upload_group">
                            <{$smarty.const._MA_TADPLAYER_ENABLE_UPLOAD_GROUP}>
                            </label>
                            <div class="col-sm-4">
                            <{$enable_upload_group|default:''}>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-sm-12 text-center">
                            <input type="hidden" name="sort" value="<{$sort|default:''}>">
                            <input type="hidden" name="pcsn" value="<{$pcsn|default:''}>">
                            <input type="hidden" name="op" value="<{$op|default:''}>">
                            <{$token_form|default:''}>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
                            </div>
                        </div>
                        </form>
                    </div>
                <{elseif $data|default:false}>
                    <script>
                        function select_action(id_name) {
                            var el = document.getElementById(id_name);
                            if (el) {
                                el.checked = true;
                            }
                        }

                        function saveVideoOrder() {
                            var order = $('#all_videos').sortable('serialize') + '&XOOPS_TOKEN_REQUEST=<{$ajax_token|default:''}>';
                            $.post('save_sort.php?pcsn=<{$pcsn|default:''}>', order, function(theResponse){
                                $('#save_msg_list').html(theResponse);
                            });
                        }

                        $(document).ready(function(){
                            $('#all_videos').sortable({
                                opacity: 0.6,
                                cursor: 'move',
                                update: saveVideoOrder
                            });

                            $('#all_videos').on('click', '.btn-move-prev', function(){
                                var $btn = $(this);
                                var $item = $btn.closest('.video-item');
                                var $prev = $item.prev('.video-item');
                                if ($prev.length) {
                                    $item.insertBefore($prev);
                                    $btn.trigger('focus');
                                    saveVideoOrder();
                                }
                            });

                            $('#all_videos').on('click', '.btn-move-next', function(){
                                var $btn = $(this);
                                var $item = $btn.closest('.video-item');
                                var $next = $item.next('.video-item');
                                if ($next.length) {
                                    $item.insertAfter($next);
                                    $btn.trigger('focus');
                                    saveVideoOrder();
                                }
                            });

                            var hh = $('div.thumb_height').width() * 0.75;
                            $('div.thumb_height').css('height',hh);

                            $("#clickAll").on('change', function() {
                                var x = this.checked;
                                $(".video").prop("checked", x);
                            });
                        });
                    </script>

                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="clickAll">
                            <label class="form-check-label" for="clickAll"><{$smarty.const._MA_TADPLAYER_SELECT_ALL}></label>
                        </div>

                        <span id="save_msg_list" role="status" aria-live="polite"></span>
                    </div>

                    <div class="row" id="all_videos">
                        <{foreach item=video from=$data}>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 d-flex align-items-stretch video-item" id="psn_<{$video.psn}>">
                                <div class="card my-1 w-100">
                                    <img class="card-img-top img-fluid w-100" src="<{$video.pic}>" alt="">
                                    <div class="card-body">
                                        <div class="form-check mb-2">
                                            <input type="checkbox" id="p_<{$video.psn}>" name="video[]" value="<{$video.psn}>" class="form-check-input video">
                                            <label class="form-check-label fw-bold" for="p_<{$video.psn}>" id="pt<{$video.psn}>"><{$video.title}></label>
                                        </div>
                                        <div class="small text-body-secondary mb-1">
                                            <{$video.uid_name}> / <{$video.post_date}>
                                        </div>
                                        <div class="small mb-1">
                                            <{$smarty.const._MA_TADPLAYER_COUNTER}>: <{$video.counter}>
                                        </div>
                                        <div class="small text-body-secondary"><{$video.g_txt}></div>
                                    </div>
                                    <div class="card-footer d-flex flex-wrap gap-1 justify-content-between">
                                        <div class="btn-group" role="group" aria-label="<{$video.title}>">
                                            <button type="button" class="btn btn-outline-secondary btn-move-prev">
                                                <i class="fa fa-arrow-left" aria-hidden="true"></i>
                                                <span class="visually-hidden"><{$smarty.const._MA_TADPLAYER_MOVE_UP}> <{$video.title}></span>
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-move-next">
                                                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                                <span class="visually-hidden"><{$smarty.const._MA_TADPLAYER_MOVE_DOWN}> <{$video.title}></span>
                                            </button>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="../uploads.php?psn=<{$video.psn}>#fragment-1" target="_blank" rel="noopener noreferrer" class="btn btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}><span class="visually-hidden"> <{$video.title}> (<{$smarty.const._MA_TADPLAYER_NEW_WINDOW}>)</span></a>
                                            <a href="../play.php?psn=<{$video.psn}>" target="_blank" rel="noopener noreferrer" class="btn btn-info"><{$smarty.const._MA_TADPLAYER_VIEW}><span class="visually-hidden"> <{$video.title}> (<{$smarty.const._MA_TADPLAYER_NEW_WINDOW}>)</span></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <{/foreach}>
                    </div>
                <{/if}>
            </div>
        </div>
    <{if $now_op!="tad_player_cate_form"}>
    </form>
    <{if $pcsn|default:false}>
    <form id="mk_thumb_form" action="main.php" method="post" class="d-none">
        <input type="hidden" name="op" value="mk_thumb">
        <input type="hidden" name="pcsn" value="<{$pcsn|default:''}>">
        <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$mk_thumb_token|default:''}>">
    </form>
    <{/if}>
    <{/if}>
</div>
