<section class="py-5 bg-light">
    <div class="container text-center">
        <h1 class="display-6 fw-bold mb-3"><{$heading|default:'Welcome'|escape}></h1>
        <{if $subheading}>
            <p class="lead text-muted mb-4"><{$subheading|escape}></p>
        <{/if}>
        <{if $ctaUrl}>
            <a href="<{$ctaUrl|escape}>" class="btn btn-primary"><{$ctaText|default:'Get Started'|escape}></a>
            <a href="#" class="btn btn-outline-secondary ms-2">Learn More</a>
        <{/if}>
    </div>
</section>
