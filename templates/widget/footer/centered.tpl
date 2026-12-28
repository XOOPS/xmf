<{* Footer: centered footer *}>
<footer class="py-5 bg-dark text-white text-center">
    <div class="container">
        <{if $title}>
        <h5 class="fw-bold mb-3"><{$title|escape}></h5>
        <{/if}>
        <{if $links}>
        <nav class="mb-3">
            <{foreach from=$links item=link name=linkLoop}>
            <a href="<{$link.url|escape}>" class="text-white-50 text-decoration-none mx-3"><{$link.label|escape}></a>
            <{/foreach}>
        </nav>
        <{/if}>
        <{if $social}>
        <div class="mb-3">
            <{foreach from=$social item=s}>
            <a href="<{$s.url|escape}>" class="text-white-50 mx-2 fs-5" target="_blank" rel="noopener noreferrer" aria-label="<{$s.platform|escape}>">
                <i class="<{$s.icon|escape}>"></i>
            </a>
            <{/foreach}>
        </div>
        <{/if}>
        <hr class="border-secondary w-50 mx-auto my-4">
        <{if $copyright}>
        <p class="text-white-50 small mb-0"><{$copyright|escape}></p>
        <{/if}>
    </div>
</footer>
