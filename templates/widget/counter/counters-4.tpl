<{* Counter: 4-column counter *}>
<section class="py-5<{if $bg}> bg-<{$bg|escape}><{else}> bg-light<{/if}>">
    <div class="container">
        <div class="row g-4 text-center">
            <{foreach from=$items item=item}>
            <div class="col-lg-3 col-md-6">
                <div class="p-3">
                    <{if $item.icon}>
                    <div class="mb-2">
                        <i class="<{$item.icon|escape}> fa-2x text-primary"></i>
                    </div>
                    <{/if}>
                    <div class="h1 fw-bold text-dark mb-1">
                        <{if $item.value}><{$item.value|escape}><{else}><{$item.target|escape}><{/if}>
                    </div>
                    <{if $item.label}>
                    <p class="text-muted text-uppercase small mb-0"><{$item.label|escape}></p>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
