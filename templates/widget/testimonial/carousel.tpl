<div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner text-center py-5">
        <div class="carousel-item active">
            <div class="container" style="max-width:700px;">
                <{if $isPlaceholder}>
                    <span class="testimonial-image testimonial-image--placeholder rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;background:#e9ecef;color:#6c757d;overflow:hidden;" aria-hidden="true">
                        <svg viewBox="0 0 40 40" width="36" height="36" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="20" cy="15" r="7" fill="currentColor"/>
                            <ellipse cx="20" cy="35" rx="13" ry="10" fill="currentColor"/>
                        </svg>
                    </span>
                <{elseif $hasImage}>
                    <img src="<{$image|escape}>" alt="<{$author|escape}>" class="rounded-circle mb-3" style="width:64px;height:64px;object-fit:cover;">
                <{/if}>
                <blockquote class="blockquote">
                    <p class="fst-italic"><{$text|escape}></p>
                </blockquote>
                <figcaption class="blockquote-footer mt-2">
                    <{$author|escape}><{if $role}>, <cite title="<{$role|escape}>"><{$role|escape}></cite><{/if}>
                </figcaption>
            </div>
        </div>
    </div>
</div>
