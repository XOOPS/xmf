<{* Pricing: three-tier (copy of 3-tier) *}>
<section class="py-5 bg-light">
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
                <div class="card h-100 border-0 shadow<{if $pl.highlighted}> border-primary border-2<{/if}>">
                    <{if $pl.highlighted}>
                    <div class="card-header bg-primary text-white text-center py-2 fw-semibold">
                        Most Popular
                    </div>
                    <{/if}>
                    <div class="card-body p-4 text-center">
                        <h5 class="card-title fw-bold"><{$pl.name|escape}></h5>
                        <div class="my-4">
                            <span class="display-4 fw-bold"><{$pl.price|escape}></span>
                        </div>
                        <ul class="list-unstyled mb-4">
                            <{foreach from=$pl.features item=f}>
                            <li class="py-2 border-bottom"><{$f|escape}></li>
                            <{/foreach}>
                        </ul>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center pb-4">
                        <a href="<{$pl.ctaUrl|escape}>" class="btn<{if $pl.highlighted}> btn-primary<{else}> btn-outline-primary<{/if}> btn-lg w-100">
                            <{$pl.ctaText|escape}>
                        </a>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
