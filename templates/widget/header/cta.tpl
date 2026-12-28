<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <div class="container">
        <{if $brand}>
            <a class="navbar-brand" href="<{$brandUrl|default:'/'|escape}>"><{$brand|escape}></a>
        <{/if}>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#xmfHeaderNav" aria-controls="xmfHeaderNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="xmfHeaderNav">
            <{if $links}>
                <ul class="navbar-nav me-auto">
                    <{foreach from=$links item=link}>
                        <li class="nav-item">
                            <a class="nav-link" href="<{$link.url|escape}>"><{$link.label|escape}></a>
                        </li>
                    <{/foreach}>
                </ul>
            <{/if}>
            <{if $ctaUrl}>
                <a href="<{$ctaUrl|escape}>" class="btn btn-primary"><{$ctaText|default:'Sign Up'|escape}></a>
            <{/if}>
        </div>
    </div>
</nav>
