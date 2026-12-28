<{* Content: text with side image, respects $imagePosition left/right *}>
<section class="py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <{if $imagePosition == 'left'}>
            <div class="col-lg-5">
                <{if $image}>
                <img src="<{$image|escape}>" alt="<{$title|escape}>" class="img-fluid rounded">
                <{/if}>
            </div>
            <div class="col-lg-7">
                <{if $title}>
                <h2 class="fw-bold mb-3"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="lead text-primary"><{$subtitle|escape}></p>
                <{/if}>
                <{if $text}>
                <div class="text-muted"><{$text}></div>
                <{/if}>
            </div>
            <{else}>
            <div class="col-lg-7">
                <{if $title}>
                <h2 class="fw-bold mb-3"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="lead text-primary"><{$subtitle|escape}></p>
                <{/if}>
                <{if $text}>
                <div class="text-muted"><{$text}></div>
                <{/if}>
            </div>
            <div class="col-lg-5">
                <{if $image}>
                <img src="<{$image|escape}>" alt="<{$title|escape}>" class="img-fluid rounded">
                <{/if}>
            </div>
            <{/if}>
        </div>
    </div>
</section>
