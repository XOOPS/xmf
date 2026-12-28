<{* Team: 3-column team grid (copy of team-3) *}>
<section class="py-5 bg-light">
    <div class="container">
        <{if $title}>
        <div class="text-center mb-5">
            <h2 class="fw-bold"><{$title|escape}></h2>
            <{if $subtitle}>
            <p class="lead text-muted"><{$subtitle|escape}></p>
            <{/if}>
        </div>
        <{/if}>
        <div class="row g-4 justify-content-center">
            <{foreach from=$members item=m}>
            <div class="col-lg-4 col-md-6">
                <div class="text-center p-4">
                    <{if $m.image}>
                    <img src="<{$m.image|escape}>" alt="<{$m.name|escape}>" class="rounded-circle mb-3" width="150" height="150" style="object-fit: cover;">
                    <{else}>
                    <div class="bg-secondary bg-opacity-25 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 150px; height: 150px;">
                        <i class="fas fa-user fa-3x text-muted"></i>
                    </div>
                    <{/if}>
                    <h5 class="fw-semibold mb-1"><{$m.name|escape}></h5>
                    <{if $m.role}>
                    <p class="text-primary mb-2"><{$m.role|escape}></p>
                    <{/if}>
                    <{if $m.bio}>
                    <p class="text-muted small"><{$m.bio|escape}></p>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
