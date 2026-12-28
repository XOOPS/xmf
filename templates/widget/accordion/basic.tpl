<{* Accordion: Bootstrap accordion *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion<{if $alwaysOpen}><{else}><{/if}>" id="widgetAccordion">
                    <{foreach from=$items item=item name=accLoop}>
                    <div class="accordion-item border-0 mb-2 shadow-sm">
                        <h2 class="accordion-header" id="heading<{$smarty.foreach.accLoop.index}>">
                            <button class="accordion-button<{if !$item.open}> collapsed<{/if}> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<{$smarty.foreach.accLoop.index}>" aria-expanded="<{if $item.open}>true<{else}>false<{/if}>" aria-controls="collapse<{$smarty.foreach.accLoop.index}>">
                                <{$item.heading|escape}>
                            </button>
                        </h2>
                        <div id="collapse<{$smarty.foreach.accLoop.index}>" class="accordion-collapse collapse<{if $item.open}> show<{/if}>" aria-labelledby="heading<{$smarty.foreach.accLoop.index}>"<{if !$alwaysOpen}> data-bs-parent="#widgetAccordion"<{/if}>>
                            <div class="accordion-body text-muted">
                                <{$item.body}>
                            </div>
                        </div>
                    </div>
                    <{/foreach}>
                </div>
            </div>
        </div>
    </div>
</section>
