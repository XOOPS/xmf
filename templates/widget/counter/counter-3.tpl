<{* Counter: 3-column counter *}>
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row g-4 text-center justify-content-center">
            <{foreach from=$items item=item}>
            <div class="col-md-4">
                <div class="p-4">
                    <{if $item.icon}>
                    <div class="mb-2">
                        <i class="<{$item.icon|escape}> fa-2x"></i>
                    </div>
                    <{/if}>
                    <div class="display-5 fw-bold mb-1">
                        <{if $item.value}><{$item.value|escape}><{else}><{$item.target|escape}><{/if}>
                    </div>
                    <{if $item.label}>
                    <p class="text-white-50 text-uppercase small fw-semibold mb-0"><{$item.label|escape}></p>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
