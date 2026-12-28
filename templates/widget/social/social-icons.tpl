<{* Social: social icons (variation with colored backgrounds) *}>
<div class="d-flex flex-wrap justify-content-center gap-3">
    <{foreach from=$items item=item}>
    <a href="<{$item.url|escape}>" class="text-white text-decoration-none d-inline-flex align-items-center justify-content-center bg-primary rounded-circle" style="width: 48px; height: 48px; transition: transform 0.2s;" target="_blank" rel="noopener noreferrer" aria-label="<{if $item.label}><{$item.label|escape}><{elseif $item.platform}><{$item.platform|escape}><{/if}>" onmouseover="this.style.transform='scale(1.15)';" onmouseout="this.style.transform='scale(1)';">
        <i class="<{$item.icon|escape}> fa-lg"></i>
    </a>
    <{/foreach}>
</div>
