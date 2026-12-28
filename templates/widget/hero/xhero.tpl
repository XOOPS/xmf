<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-5 fw-bold"><{$heading|default:'Welcome'|escape}></h1>
                <{if $subheading}>
                    <p class="lead text-muted mb-4"><{$subheading|escape}></p>
                <{/if}>
                <{if $ctaUrl}>
                    <a href="<{$ctaUrl|escape}>" class="btn btn-primary btn-lg"><{$ctaText|default:'Get Started'|escape}></a>
                <{/if}>
            </div>
            <{if $bgImage}>
                <div class="col-lg-6 text-center">
                    <img src="<{$bgImage|escape}>" alt="<{$heading|escape}>" class="img-fluid rounded">
                </div>
            <{/if}>
        </div>
    </div>
</section>
