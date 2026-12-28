<{* Tabs: Bootstrap nav-tabs *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-4">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <ul class="nav nav-tabs" id="widgetTabs" role="tablist">
            <{foreach from=$items item=item name=tabLoop}>
            <li class="nav-item" role="presentation">
                <button class="nav-link<{if $item.active}> active<{/if}>" id="tab-<{$smarty.foreach.tabLoop.index}>" data-bs-toggle="tab" data-bs-target="#tabPane-<{$smarty.foreach.tabLoop.index}>" type="button" role="tab" aria-controls="tabPane-<{$smarty.foreach.tabLoop.index}>" aria-selected="<{if $item.active}>true<{else}>false<{/if}>">
                    <{$item.title|escape}>
                </button>
            </li>
            <{/foreach}>
        </ul>
        <div class="tab-content border border-top-0 rounded-bottom p-4" id="widgetTabContent">
            <{foreach from=$items item=item name=tabPaneLoop}>
            <div class="tab-pane fade<{if $item.active}> show active<{/if}>" id="tabPane-<{$smarty.foreach.tabPaneLoop.index}>" role="tabpanel" aria-labelledby="tab-<{$smarty.foreach.tabPaneLoop.index}>">
                <{$item.content}>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
