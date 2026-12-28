<section class="py-5 text-center text-white" style="<{if $bgImage}>background: url('<{$bgImage|escape}>') center/cover no-repeat;<{else}>background: #343a40;<{/if}>">
    <div class="container">
        <h1 class="display-5 fw-bold"><{$heading|default:'Welcome'|escape}></h1>
        <{if $subheading}>
            <p class="lead mb-4"><{$subheading|escape}></p>
        <{/if}>
        <{if $ctaUrl}>
            <a href="<{$ctaUrl|escape}>" class="btn btn-outline-light btn-lg"><{$ctaText|default:'Learn More'|escape}></a>
        <{/if}>
    </div>
</section>
