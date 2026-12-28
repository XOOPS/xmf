<div class="card border-<{$tone|default:'primary'|escape}>">
    <div class="card-body text-center">
        <h5 class="card-title text-<{$tone|default:'primary'|escape}>">
            <{if $icon}><i class="<{$icon|escape}>"></i> <{/if}><{$cardTitle|escape}>
        </h5>
        <p class="card-text display-6">
            <{if $link}><a href="<{$link|escape}>"><{$value|escape}></a><{else}><{$value|escape}><{/if}>
        </p>
    </div>
</div>
