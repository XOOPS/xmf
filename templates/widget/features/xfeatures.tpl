<{* Features: alternate entry point (same as 3col) *}>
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
                <{if $f.icon}>
                <div class="mb-3">
                    <i class="<{$f.icon|escape}> fa-3x text-primary"></i>
                </div>
                <{/if}>
                <h5 class="fw-semibold"><{$f.title|escape}></h5>
                <p class="text-muted"><{$f.text|escape}></p>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
