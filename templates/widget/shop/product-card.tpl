<{* Shop: product cards *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <div class="row g-4">
            <{foreach from=$products item=p}>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <{if $p.image}>
                    <a href="<{$p.url|escape}>">
                        <img src="<{$p.image|escape}>" class="card-img-top" alt="<{$p.name|escape}>" style="height: 240px; object-fit: cover;">
                    </a>
                    <{else}>
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 240px;">
                        <i class="fas fa-box-open fa-3x text-muted"></i>
                    </div>
                    <{/if}>
                    <div class="card-body">
                        <h6 class="card-title fw-semibold">
                            <{if $p.url}>
                            <a href="<{$p.url|escape}>" class="text-dark text-decoration-none"><{$p.name|escape}></a>
                            <{else}>
                            <{$p.name|escape}>
                            <{/if}>
                        </h6>
                        <{if $p.description}>
                        <p class="card-text text-muted small"><{$p.description|escape}></p>
                        <{/if}>
                        <p class="fw-bold text-primary mb-0"><{$p.price|escape}></p>
                    </div>
                    <{if $p.url}>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="<{$p.url|escape}>" class="btn btn-outline-primary btn-sm w-100">View Details</a>
                    </div>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
