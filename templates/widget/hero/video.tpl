<section class="position-relative vh-100 d-flex align-items-center justify-content-center text-center text-white overflow-hidden">
    <video class="position-absolute top-0 start-0 w-100 h-100" style="object-fit: cover;" autoplay muted loop playsinline>
        <{if $bgImage}>
            <source src="<{$bgImage|escape}>" type="video/mp4">
        <{/if}>
    </video>
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: rgba(0,0,0,0.5);"></div>
    <div class="container position-relative">
        <h1 class="display-4 fw-bold"><{$heading|default:'Welcome'|escape}></h1>
        <{if $subheading}>
            <p class="lead mb-4"><{$subheading|escape}></p>
        <{/if}>
        <{if $ctaUrl}>
            <a href="<{$ctaUrl|escape}>" class="btn btn-light btn-lg"><{$ctaText|default:'Learn More'|escape}></a>
        <{/if}>
    </div>
</section>
