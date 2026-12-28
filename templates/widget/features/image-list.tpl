<{* Features: list with image thumbnails *}>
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
            <div class="col-lg-6">
                <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                    <{if $f.image}>
                    <img src="<{$f.image|escape}>" alt="<{$f.title|escape}>" class="rounded me-3" width="80" height="80" style="object-fit: cover;">
                    <{elseif $f.icon}>
                    <div class="flex-shrink-0 me-3 bg-primary bg-opacity-10 rounded p-3 text-center" style="width: 80px; height: 80px; line-height: 56px;">
                        <i class="<{$f.icon|escape}> fa-2x text-primary"></i>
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
