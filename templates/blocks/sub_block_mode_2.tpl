<{if $video.title|default:false}>
    <div class="mb-3 position-relative">
        <div>
            <img src="<{$xoops_url}>/uploads/tad_player/img/s_<{$video.psn}>.png" class="img-fluid w-100 mb-1" alt="">
        </div>

        <div>
            <a href="<{$xoops_url}>/modules/tad_player/play.php?psn=<{$video.psn}>" class="stretched-link text-decoration-none"><{$video.title}></a> (<{$video.counter}>)
        </div>
    </div>
<{/if}>