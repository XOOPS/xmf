<{* Features: 3-column grid, alternate styling *}>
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
                <div class="p-4 rounded-3 bg-white shadow-sm h-100">
                    <{if $f.icon}>
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle" style="width: 56px; height: 56px;">
                            <i class="<{$f.icon|escape}> fa-lg"></i>
                        </span>
                    </div>
                    <{/if}>
                    <h5 class="fw-semibold"><{$f.title|escape}></h5>
                    <p class="text-muted mb-0"><{$f.text|escape}></p>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
