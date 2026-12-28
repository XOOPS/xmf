<{* Footer: multi-column with link sections *}>
<footer class="py-5 bg-dark text-white">
    <div class="container">
        <div class="row g-4">
            <{foreach from=$columns item=col}>
            <div class="col-lg col-md-4 col-sm-6">
                <{if $col.title}>
                <h6 class="fw-semibold text-uppercase mb-3"><{$col.title|escape}></h6>
                <{/if}>
                <{if $col.links}>
                <ul class="list-unstyled">
                    <{foreach from=$col.links item=link}>
                    <li class="mb-2">
                        <a href="<{$link.url|escape}>" class="text-white-50 text-decoration-none"><{$link.label|escape}></a>
                    </li>
                    <{/foreach}>
                </ul>
                <{/if}>
            </div>
            <{/foreach}>
        </div>
        <hr class="my-4 border-secondary">
        <div class="row align-items-center">
            <div class="col-md-6">
                <{if $copyright}>
                <p class="text-white-50 small mb-0"><{$copyright|escape}></p>
                <{/if}>
            </div>
            <div class="col-md-6 text-md-end">
                <{if $social}>
                <{foreach from=$social item=s}>
                <a href="<{$s.url|escape}>" class="text-white-50 ms-3" target="_blank" rel="noopener noreferrer" aria-label="<{$s.platform|escape}>">
                    <i class="<{$s.icon|escape}>"></i>
                </a>
                <{/foreach}>
                <{/if}>
            </div>
        </div>
    </div>
</footer>
