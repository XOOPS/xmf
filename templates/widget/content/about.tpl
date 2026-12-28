<{* Content: about section with title, text, and optional image *}>
<section class="py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <{if $image && $imagePosition == 'left'}>
            <div class="col-lg-6">
                <img src="<{$image|escape}>" alt="<{$title|escape}>" class="img-fluid rounded shadow">
            </div>
            <{/if}>
            <div class="<{if $image}>col-lg-6<{else}>col-lg-8 mx-auto text-center<{/if}>">
                <{if $title}>
                <h2 class="fw-bold mb-3"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="lead text-primary mb-3"><{$subtitle|escape}></p>
                <{/if}>
                <{if $text}>
                <div class="text-muted">
                    <{$text}>
                </div>
                <{/if}>
            </div>
            <{if $image && $imagePosition != 'left'}>
            <div class="col-lg-6">
                <img src="<{$image|escape}>" alt="<{$title|escape}>" class="img-fluid rounded shadow">
            </div>
            <{/if}>
        </div>
    </div>
</section>
