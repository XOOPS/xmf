<{* Social: icon buttons *}>
<div class="d-flex flex-wrap justify-content-center gap-2">
    <{foreach from=$items item=item}>
    <a href="<{$item.url|escape}>" class="btn btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;" target="_blank" rel="noopener noreferrer" aria-label="<{if $item.label}><{$item.label|escape}><{elseif $item.platform}><{$item.platform|escape}><{/if}>">
        <i class="<{$item.icon|escape}>"></i>
    </a>
    <{/foreach}>
</div>
