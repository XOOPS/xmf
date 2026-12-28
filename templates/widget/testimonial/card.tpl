<div class="card testimonial-card">
    <div class="card-body">
        <p class="card-text fst-italic"><{$text|escape}></p>
    </div>
    <div class="card-footer d-flex align-items-center gap-2 bg-transparent">
        <{if $isPlaceholder}>
            <span class="testimonial-image testimonial-image--placeholder rounded-circle d-inline-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#e9ecef;color:#6c757d;overflow:hidden;" aria-hidden="true">
                <svg viewBox="0 0 40 40" width="28" height="28" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="20" cy="15" r="7" fill="currentColor"/>
                    <ellipse cx="20" cy="35" rx="13" ry="10" fill="currentColor"/>
                </svg>
            </span>
        <{elseif $hasImage}>
            <img src="<{$image|escape}>" alt="<{$author|escape}>" class="testimonial-image rounded-circle" style="width:48px;height:48px;object-fit:cover;">
        <{/if}>
        <div>
            <strong><{$author|escape}></strong>
            <{if $role}>
                <br><small class="text-muted"><{$role|escape}></small>
            <{/if}>
        </div>
    </div>
</div>
