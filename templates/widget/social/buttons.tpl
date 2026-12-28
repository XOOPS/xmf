<{* Social: button-style social links *}>
<div class="d-flex flex-wrap justify-content-center gap-2">
    <{foreach from=$items item=item}>
    <a href="<{$item.url|escape}>" class="btn btn-primary" target="_blank" rel="noopener noreferrer">
        <i class="<{$item.icon|escape}> me-1"></i>
        <{if $item.label}><{$item.label|escape}><{elseif $item.platform}><{$item.platform|escape}><{/if}>
    </a>
    <{/foreach}>
</div>
