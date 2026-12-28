<header class="py-3 border-bottom">
    <div class="container d-flex justify-content-between align-items-center">
        <{if $brand}>
            <a href="<{$brandUrl|default:'/'|escape}>" class="text-decoration-none">
                <strong class="fs-5"><{$brand|escape}></strong>
            </a>
        <{/if}>
        <{if $links}>
            <nav>
                <{foreach from=$links item=link}>
                    <a href="<{$link.url|escape}>" class="text-muted text-decoration-none me-3"><{$link.label|escape}></a>
                <{/foreach}>
            </nav>
        <{/if}>
    </div>
</header>
