<link rel="stylesheet" href="<{$xoops_url}>/modules/<{$xoops_dirname}>/css/module.css">
<div id="tad-player-app">
    <div id="tad-player-toolbar"><{$toolbar|default:''}></div>

    <{include file="$xoops_rootpath/modules/$xoops_dirname/templates/op_`$now_op`.tpl"}>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.bootstrap && window.bootstrap.Tooltip) {
            document.querySelectorAll('#tad-player-app [data-bs-toggle="tooltip"]').forEach(function (el) {
                new window.bootstrap.Tooltip(el);
            });
        }
    });
</script>