<{* Footer: multi-column variation with description column *}>
<footer class="py-5 bg-dark text-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <{if $title}>
                <h5 class="fw-bold mb-3"><{$title|escape}></h5>
                <{/if}>
                <{if $description}>
                <p class="text-white-50 small"><{$description|escape}></p>
                <{/if}>
                <{if $social}>
                <div class="mt-3">
                    <{foreach from=$social item=s}>
                    <a href="<{$s.url|escape}>" class="text-white-50 me-3 fs-5" target="_blank" rel="noopener noreferrer" aria-label="<{$s.platform|escape}>">
                        <i class="<{$s.icon|escape}>"></i>
                    </a>
                    <{/foreach}>
                </div>
                <{/if}>
            </div>
            <{foreach from=$columns item=col}>
            <div class="col-lg col-md-3 col-sm-6">
                <{if $col.title}>
                <h6 class="fw-semibold text-uppercase mb-3"><{$col.title|escape}></h6>
                <{/if}>
                <{if $col.links}>
                <ul class="list-unstyled">
                    <{foreach from=$col.links item=link}>
                    <li class="mb-2">
                        <a href="<{$link.url|escape}>" class="text-white-50 text-decoration-none small"><{$link.label|escape}></a>
                    </li>
                    <{/foreach}>
                </ul>
                <{/if}>
            </div>
            <{/foreach}>
        </div>
        <hr class="my-4 border-secondary">
        <div class="text-center">
            <{if $copyright}>
            <p class="text-white-50 small mb-0"><{$copyright|escape}></p>
            <{/if}>
        </div>
    </div>
</footer>
