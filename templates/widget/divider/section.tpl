<{* Divider: section divider with optional text and icon *}>
<div class="container my-5">
    <div class="d-flex align-items-center">
        <hr class="flex-grow-1">
        <{if $icon || $text}>
        <div class="mx-3 text-muted">
            <{if $icon}>
            <i class="<{$icon|escape}><{if $text}> me-1<{/if}>"></i>
            <{/if}>
            <{if $text}>
            <span class="small text-uppercase fw-semibold"><{$text|escape}></span>
            <{/if}>
        </div>
        <hr class="flex-grow-1">
        <{/if}>
    </div>
</div>
