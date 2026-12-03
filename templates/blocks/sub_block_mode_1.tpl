<{if $video.title|default:false}>
    <div class="row position-relative my-1 pb-1" style="border-bottom: 1px dotted #cfcfcf;">
        <div class="col-sm-4">
            <img src="<{$xoops_url}>/uploads/tad_player/img/s_<{$video.psn}>.png" class="img-fluid w-100" alt="">
        </div>

        <div class="col-sm-8">
            <a href="<{$xoops_url}>/modules/tad_player/play.php?psn=<{$video.psn}>" class="stretched-link text-decoration-none"><{$video.title}></a> (<{$video.counter}>)
        </div>
    </div>
<{/if}>