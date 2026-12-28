<{* Social: text-style social links *}>
<ul class="list-inline text-center mb-0">
    <{foreach from=$items item=item}>
    <li class="list-inline-item mx-2">
        <a href="<{$item.url|escape}>" class="text-decoration-none text-muted" target="_blank" rel="noopener noreferrer">
            <i class="<{$item.icon|escape}> me-1"></i>
            <{if $item.label}><{$item.label|escape}><{elseif $item.platform}><{$item.platform|escape}><{/if}>
        </a>
    </li>
    <{/foreach}>
</ul>
