<{* Footer: simple with copyright, links, and social *}>
<footer class="py-4 bg-dark text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-4">
                <{if $copyright}>
                <p class="mb-0 small"><{$copyright|escape}></p>
                <{/if}>
            </div>
            <div class="col-md-4 text-center">
                <{if $links}>
                <ul class="list-inline mb-0">
                    <{foreach from=$links item=link}>
                    <li class="list-inline-item">
                        <a href="<{$link.url|escape}>" class="text-white-50 text-decoration-none small"><{$link.label|escape}></a>
                    </li>
                    <{/foreach}>
                </ul>
                <{/if}>
            </div>
            <div class="col-md-4 text-end">
                <{if $social}>
                <ul class="list-inline mb-0">
                    <{foreach from=$social item=s}>
                    <li class="list-inline-item">
                        <a href="<{$s.url|escape}>" class="text-white-50" target="_blank" rel="noopener noreferrer" aria-label="<{$s.platform|escape}>">
                            <i class="<{$s.icon|escape}>"></i>
                        </a>
                    </li>
                    <{/foreach}>
                </ul>
                <{/if}>
            </div>
        </div>
    </div>
</footer>
