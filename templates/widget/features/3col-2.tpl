<{* Features: 3-column card layout with icons *}>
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
        <div class="row g-4<{if $align}> text-<{$align|escape}><{else}> text-center<{/if}>">
            <{foreach from=$items item=f}>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <{if $f.icon}>
                        <div class="mb-3">
                            <i class="<{$f.icon|escape}> fa-2x text-primary"></i>
                        </div>
                        <{/if}>
                        <h5 class="card-title fw-semibold"><{$f.title|escape}></h5>
                        <p class="card-text text-muted"><{$f.text|escape}></p>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
