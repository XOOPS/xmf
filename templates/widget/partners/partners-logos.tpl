<{* Partners: partner logos (copy of logo-wall) *}>
<section class="py-5 bg-light">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
        </div>
        <{/if}>
        <div class="row g-4 align-items-center justify-content-center">
            <{foreach from=$logos item=logo}>
            <div class="col-6 col-md-4 col-lg-2 text-center">
                <{if $logo.url}>
                <a href="<{$logo.url|escape}>" target="_blank" rel="noopener noreferrer">
                    <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 60px; filter: grayscale(100%); opacity: 0.6; transition: all 0.3s;" onmouseover="this.style.filter='none';this.style.opacity='1';" onmouseout="this.style.filter='grayscale(100%)';this.style.opacity='0.6';">
                </a>
                <{else}>
                <img src="<{$logo.image|escape}>" alt="<{$logo.alt|escape}>" class="img-fluid" style="max-height: 60px; filter: grayscale(100%); opacity: 0.6;">
                <{/if}>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
