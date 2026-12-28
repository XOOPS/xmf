<section class="py-5">
    <div class="container text-center">
        <h2 class="fw-bold mb-3"><{$heading|escape}></h2>
        <{if $description}>
            <p class="text-muted mb-4"><{$description|escape}></p>
        <{/if}>
        <{if $buttonUrl}>
            <a href="<{$buttonUrl|escape}>" class="btn btn-primary btn-lg"><{$buttonText|default:'Get Started'|escape}></a>
        <{/if}>
    </div>
</section>
