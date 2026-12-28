<{* Partners: horizontal strip of logos *}>
<section class="py-4 border-top border-bottom">
    <div class="container">
        <{if $title}>
        <p class="text-center text-muted small text-uppercase fw-semibold mb-3"><{$title|escape}></p>
        <{/if}>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-4">
            <{foreach from=$logos item=logo}>
            <{if $logo.url}>
            <a href="<{$logo.url|escape}>" target="_blank" rel="noopener noreferrer">
                <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 40px; filter: grayscale(100%); opacity: 0.5;" onmouseover="this.style.filter='none';this.style.opacity='1';" onmouseout="this.style.filter='grayscale(100%)';this.style.opacity='0.5';">
            </a>
            <{else}>
            <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 40px; filter: grayscale(100%); opacity: 0.5;">
            <{/if}>
            <{/foreach}>
        </div>
    </div>
</section>
