<{* Shop: 4-column product grid *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4">
            <{foreach from=$products item=p}>
            <div class="col">
                <div class="card h-100 border rounded-3">
                    <{if $p.image}>
                    <a href="<{$p.url|escape}>" class="text-decoration-none">
                        <img src="<{$p.image|escape}>" class="card-img-top p-3" alt="<{$p.name|escape}>" style="height: 200px; object-fit: contain;">
                    </a>
                    <{/if}>
                    <div class="card-body pt-0">
                        <h6 class="card-title fw-semibold mb-1">
                            <{if $p.url}>
                            <a href="<{$p.url|escape}>" class="text-dark text-decoration-none"><{$p.name|escape}></a>
                            <{else}>
                            <{$p.name|escape}>
                            <{/if}>
                        </h6>
                        <{if $p.description}>
                        <p class="text-muted small mb-2"><{$p.description|escape}></p>
                        <{/if}>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary"><{$p.price|escape}></span>
                            <{if $p.url}>
                            <a href="<{$p.url|escape}>" class="btn btn-sm btn-outline-primary">Buy</a>
                            <{/if}>
                        </div>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
