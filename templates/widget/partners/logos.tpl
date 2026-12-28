<{* Partners: logo display (variation) *}>
<section class="py-5">
    <div class="container">
        <{if $title}>
        <h6 class="text-center text-uppercase text-muted fw-semibold mb-4 letter-spacing-1"><{$title|escape}></h6>
        <{/if}>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-5">
            <{foreach from=$logos item=logo}>
            <{if $logo.url}>
            <a href="<{$logo.url|escape}>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 50px; opacity: 0.5; transition: opacity 0.3s;" onmouseover="this.style.opacity='1';" onmouseout="this.style.opacity='0.5';">
            </a>
            <{else}>
            <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 50px; opacity: 0.5;">
            <{/if}>
            <{/foreach}>
        </div>
    </div>
</section>
