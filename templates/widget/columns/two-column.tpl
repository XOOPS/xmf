<section class="py-4">
    <div class="container">
        <div class="row">
            <{foreach from=$columns item=col}>
                <div class="col-md-6">
                    <{$col.content}>
                </div>
            <{/foreach}>
        </div>
    </div>
</section>
