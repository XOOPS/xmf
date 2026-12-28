<{* Content: two-column split — text left, image right *}>
<section class="py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <{if $title}>
                <h2 class="fw-bold mb-3"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="lead text-muted mb-3"><{$subtitle|escape}></p>
                <{/if}>
                <{if $text}>
                <div class="text-muted">
                    <{$text}>
                </div>
                <{/if}>
            </div>
            <div class="col-lg-6">
                <{if $image}>
                <img src="<{$image|escape}>" alt="<{$title|escape}>" class="img-fluid rounded shadow-lg">
                <{else}>
                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 400px;">
                    <i class="fas fa-image fa-4x text-muted"></i>
                </div>
                <{/if}>
            </div>
        </div>
    </div>
</section>
