<{* Team: member cards in responsive grid *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
            <{if $subtitle}>
            <p class="lead text-muted"><{$subtitle|escape}></p>
            <{/if}>
        </div>
        <{/if}>
        <div class="row g-4">
            <{foreach from=$members item=m}>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm text-center">
                    <{if $m.image}>
                    <img src="<{$m.image|escape}>" class="card-img-top" alt="<{$m.name|escape}>" style="height: 280px; object-fit: cover;">
                    <{else}>
                    <div class="bg-secondary bg-opacity-25 d-flex align-items-center justify-content-center" style="height: 280px;">
                        <i class="fas fa-user fa-4x text-muted"></i>
                    </div>
                    <{/if}>
                    <div class="card-body">
                        <h5 class="card-title fw-semibold mb-1"><{$m.name|escape}></h5>
                        <{if $m.role}>
                        <p class="text-primary small mb-2"><{$m.role|escape}></p>
                        <{/if}>
                        <{if $m.bio}>
                        <p class="card-text text-muted small"><{$m.bio|escape}></p>
                        <{/if}>
                    </div>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
