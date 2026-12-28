<{* Social: social icons (variation with outline style) *}>
<div class="d-flex flex-wrap justify-content-center gap-3">
    <{foreach from=$items item=item}>
    <a href="<{$item.url|escape}>" class="text-primary text-decoration-none d-inline-flex align-items-center justify-content-center border border-primary rounded-circle" style="width: 48px; height: 48px; transition: all 0.2s;" target="_blank" rel="noopener noreferrer" aria-label="<{if $item.label}><{$item.label|escape}><{elseif $item.platform}><{$item.platform|escape}><{/if}>" onmouseover="this.style.backgroundColor='var(--bs-primary)';this.style.color='#fff';" onmouseout="this.style.backgroundColor='transparent';this.style.color='';">
        <i class="<{$item.icon|escape}> fa-lg"></i>
    </a>
    <{/foreach}>
</div>
