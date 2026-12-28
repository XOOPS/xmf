<{* Counter: stat cards layout *}>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <{foreach from=$items item=item}>
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <{if $item.icon}>
                        <div class="mb-3">
                            <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-circle" style="width: 60px; height: 60px;">
                                <i class="<{$item.icon|escape}> fa-lg text-primary"></i>
                            </span>
                        </div>
                        <{/if}>
                        <h3 class="fw-bold mb-1">
                            <{if $item.value}><{$item.value|escape}><{else}><{$item.target|escape}><{/if}>
                        </h3>
                        <{if $item.label}>
                        <p class="text-muted small mb-0"><{$item.label|escape}></p>
                        <{/if}>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
