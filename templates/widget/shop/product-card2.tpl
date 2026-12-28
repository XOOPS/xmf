<{* Shop: product cards (alternate entry point, same as product-card-2) *}>
<section class="py-5 bg-light">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <div class="row g-4">
            <{foreach from=$products item=p}>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm position-relative">
                    <{if $p.badge}>
                    <span class="badge bg-danger position-absolute top-0 end-0 m-2"><{$p.badge|escape}></span>
                    <{/if}>
                    <{if $p.image}>
                    <div class="overflow-hidden">
                        <a href="<{$p.url|escape}>">
                            <img src="<{$p.image|escape}>" class="card-img-top" alt="<{$p.name|escape}>" style="height: 220px; object-fit: cover; transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.05)';" onmouseout="this.style.transform='scale(1)';">
                        </a>
                    </div>
                    <{/if}>
                    <div class="card-body text-center">
                        <h6 class="fw-semibold">
                            <{if $p.url}>
                            <a href="<{$p.url|escape}>" class="text-dark text-decoration-none"><{$p.name|escape}></a>
                            <{else}>
                            <{$p.name|escape}>
                            <{/if}>
                        </h6>
                        <{if $p.description}>
                        <p class="text-muted small mb-2"><{$p.description|escape}></p>
                        <{/if}>
                        <p class="h5 fw-bold text-primary mb-0"><{$p.price|escape}></p>
                    </div>
                    <{if $p.url}>
                    <div class="card-footer bg-transparent border-0 text-center pb-3">
                        <a href="<{$p.url|escape}>" class="btn btn-primary btn-sm">Add to Cart</a>
                    </div>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
