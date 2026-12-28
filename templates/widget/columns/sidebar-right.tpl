<section class="py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-8">
                <{if $columns[0]}>
                    <{$columns[0].content}>
                <{/if}>
            </div>
            <div class="col-md-4">
                <{if $columns[1]}>
                    <{$columns[1].content}>
                <{/if}>
            </div>
        </div>
    </div>
</section>
