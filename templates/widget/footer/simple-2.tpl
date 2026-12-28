<{* Footer: simple variation with stacked layout *}>
<footer class="py-5 bg-dark text-white">
    <div class="container text-center">
        <{if $social}>
        <div class="mb-3">
            <{foreach from=$social item=s}>
            <a href="<{$s.url|escape}>" class="text-white-50 mx-2 fs-5" target="_blank" rel="noopener noreferrer" aria-label="<{$s.platform|escape}>">
                <i class="<{$s.icon|escape}>"></i>
            </a>
            <{/foreach}>
        </div>
        <{/if}>
        <{if $links}>
        <ul class="list-inline mb-3">
            <{foreach from=$links item=link}>
            <li class="list-inline-item mx-2">
                <a href="<{$link.url|escape}>" class="text-white-50 text-decoration-none"><{$link.label|escape}></a>
            </li>
            <{/foreach}>
        </ul>
        <{/if}>
        <{if $copyright}>
        <p class="text-white-50 small mb-0"><{$copyright|escape}></p>
        <{/if}>
    </div>
</footer>
