<{* Pricing: card-based pricing (copy of cards) *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
            <{if $subtitle}>
            <p class="lead text-muted"><{$subtitle|escape}></p>
            <{/if}>
        </div>
        <{/if}>
        <div class="row g-4 justify-content-center">
            <{foreach from=$plans item=pl}>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 rounded-3 shadow-sm<{if $pl.highlighted}> shadow-lg<{/if}>">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><{$pl.name|escape}></h5>
                            <{if $pl.highlighted}>
                            <span class="badge bg-primary">Popular</span>
                            <{/if}>
                        </div>
                        <div class="mb-4">
                            <span class="h2 fw-bold"><{$pl.price|escape}></span>
                            <span class="text-muted">/month</span>
                        </div>
                        <ul class="list-unstyled mb-4">
                            <{foreach from=$pl.features item=f}>
                            <li class="d-flex align-items-center mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <span><{$f|escape}></span>
                            </li>
                            <{/foreach}>
                        </ul>
                        <a href="<{$pl.ctaUrl|escape}>" class="btn<{if $pl.highlighted}> btn-primary<{else}> btn-outline-primary<{/if}> w-100">
                            <{$pl.ctaText|escape}>
                        </a>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
