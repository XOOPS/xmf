<{* Content: blog-style content cards *}>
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
        <div class="row g-4">
            <{foreach from=$items item=item}>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <{if $item.image}>
                    <img src="<{$item.image|escape}>" class="card-img-top" alt="<{$item.title|escape}>" style="height: 200px; object-fit: cover;">
                    <{/if}>
                    <div class="card-body">
                        <{if $item.category}>
                        <span class="badge bg-primary mb-2"><{$item.category|escape}></span>
                        <{/if}>
                        <h5 class="card-title fw-semibold"><{$item.title|escape}></h5>
                        <{if $item.text}>
                        <p class="card-text text-muted"><{$item.text|escape}></p>
                        <{/if}>
                    </div>
                    <{if $item.url || $item.date}>
                    <div class="card-footer bg-transparent border-0 d-flex justify-content-between align-items-center">
                        <{if $item.date}>
                        <small class="text-muted"><{$item.date|escape}></small>
                        <{/if}>
                        <{if $item.url}>
                        <a href="<{$item.url|escape}>" class="btn btn-sm btn-outline-primary">Read More</a>
                        <{/if}>
                    </div>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
