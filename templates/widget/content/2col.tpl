<{* Content: two equal columns of text *}>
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
        <div class="row g-5">
            <div class="col-md-6">
                <{if $textLeft}>
                <div class="text-muted"><{$textLeft}></div>
                <{elseif $text}>
                <div class="text-muted"><{$text}></div>
                <{/if}>
            </div>
            <div class="col-md-6">
                <{if $textRight}>
                <div class="text-muted"><{$textRight}></div>
                <{/if}>
            </div>
        </div>
    </div>
</section>
