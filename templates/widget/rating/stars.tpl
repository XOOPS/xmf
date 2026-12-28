<div class="xmf-rating xmf-rating--stars" data-module="<{$module|escape}>" data-entity-type="<{$entityType|escape}>" data-entity-id="<{$entityId}>" data-allow-anonymous="<{if $allowAnonymous}>1<{else}>0<{/if}>">
    <{foreach from=[1,2,3,4,5] item=star}>
        <span class="xmf-rating__star" data-action="rate" data-value="<{$star}>" title="<{$star}> star<{if $star > 1}>s<{/if}>">&#9733;</span>
    <{/foreach}>
    <span class="xmf-rating__average"></span>
    <span class="xmf-rating__total"></span>
</div>
