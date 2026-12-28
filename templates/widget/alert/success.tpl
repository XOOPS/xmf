<div class="alert alert-info<{if $dismissible}> alert-dismissible fade show<{/if}>" role="alert">
    <{$text|escape}>
    <{if $dismissible}>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    <{/if}>
</div>
