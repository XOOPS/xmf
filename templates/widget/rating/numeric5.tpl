<div class="xmf-rating xmf-rating--numeric5" data-module="<{$module|escape}>" data-entity-type="<{$entityType|escape}>" data-entity-id="<{$entityId}>" data-allow-anonymous="<{if $allowAnonymous}>1<{else}>0<{/if}>">
    <{foreach from=[1,2,3,4,5] item=n}>
        <span class="xmf-rating__number" data-action="rate" data-value="<{$n}>" title="Rate <{$n}>"><{$n}></span>
    <{/foreach}>
    <span class="xmf-rating__average"></span>
    <span class="xmf-rating__total"></span>
</div>
