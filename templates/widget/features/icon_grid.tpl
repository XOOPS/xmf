<{* Features: icon grid (copy of icon-grid) *}>
<section class="py-5<{if $bg}> bg-<{$bg|escape}><{/if}>">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
            <{if $subtitle}>
            <p class="lead text-muted"><{$subtitle|escape}></p>
            <{/if}>
        </div>
        <{/if}>
        <div class="row g-4">
            <{foreach from=$items item=f}>
            <div class="col-md-4 col-sm-6">
                <div class="d-flex align-items-start">
                    <{if $f.icon}>
                    <div class="flex-shrink-0 me-3">
                        <div class="bg-primary bg-opacity-10 rounded-3 p-3">
                            <i class="<{$f.icon|escape}> fa-lg text-primary"></i>
                        </div>
                    </div>
                    <{/if}>
                    <div>
                        <h6 class="fw-semibold mb-1"><{$f.title|escape}></h6>
                        <p class="text-muted small mb-0"><{$f.text|escape}></p>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
