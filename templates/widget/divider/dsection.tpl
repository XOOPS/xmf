<{* Divider: decorated section divider *}>
<div class="container my-5">
    <div class="text-center">
        <{if $icon}>
        <div class="mb-2">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-circle" style="width: 48px; height: 48px;">
                <i class="<{$icon|escape}> text-primary"></i>
            </span>
        </div>
        <{/if}>
        <{if $text}>
        <p class="small text-uppercase text-muted fw-semibold letter-spacing-1 mb-2"><{$text|escape}></p>
        <{/if}>
        <div class="d-flex align-items-center justify-content-center gap-2">
            <hr class="border-primary" style="width: 40px; border-width: 2px;">
            <span class="text-primary">&#9670;</span>
            <hr class="border-primary" style="width: 40px; border-width: 2px;">
        </div>
    </div>
</div>
