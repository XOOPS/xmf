<{* Accordion: FAQ-styled accordion *}>
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{if $title}><{$title|escape}><{else}>Frequently Asked Questions<{/if}></h2>
            <{if $subtitle}>
            <p class="lead text-muted"><{$subtitle|escape}></p>
            <{/if}>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    <{foreach from=$items item=item name=faqLoop}>
                    <div class="accordion-item border-0 mb-3 rounded shadow-sm">
                        <h2 class="accordion-header" id="faqHeading<{$smarty.foreach.faqLoop.index}>">
                            <button class="accordion-button<{if !$item.open}> collapsed<{/if}> fw-semibold rounded" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse<{$smarty.foreach.faqLoop.index}>" aria-expanded="<{if $item.open}>true<{else}>false<{/if}>" aria-controls="faqCollapse<{$smarty.foreach.faqLoop.index}>">
                                <i class="fas fa-question-circle text-primary me-2"></i>
                                <{$item.heading|escape}>
                            </button>
                        </h2>
                        <div id="faqCollapse<{$smarty.foreach.faqLoop.index}>" class="accordion-collapse collapse<{if $item.open}> show<{/if}>" aria-labelledby="faqHeading<{$smarty.foreach.faqLoop.index}>"<{if !$alwaysOpen}> data-bs-parent="#faqAccordion"<{/if}>>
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
