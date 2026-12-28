<{* Counter: dark background counters with data-target for JS animation *}>
<section class="py-5<{if $bg}> bg-<{$bg|escape}><{else}> bg-dark<{/if}> text-white">
    <div class="container">
        <div class="row g-4 text-center">
            <{foreach from=$items item=item}>
            <div class="col-lg-3 col-md-6">
                <div class="p-3">
                    <{if $item.icon}>
                    <div class="mb-3">
                        <i class="<{$item.icon|escape}> fa-2x"></i>
                    </div>
                    <{/if}>
                    <div class="display-4 fw-bold mb-2 counter-value" data-target="<{if $item.target}><{$item.target|escape}><{else}><{$item.value|escape}><{/if}>">
                        0
                    </div>
                    <{if $item.label}>
                    <p class="text-white-50 text-uppercase small mb-0"><{$item.label|escape}></p>
                    <{/if}>
                </div>
            </div>
            <{/foreach}>
        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var counters = document.querySelectorAll('.counter-value');
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                var el = entry.target;
                var target = parseInt(el.getAttribute('data-target'), 10) || 0;
                var duration = 2000;
                var start = 0;
                var startTime = null;
                function animate(ts) {
                    if (!startTime) startTime = ts;
                    var progress = Math.min((ts - startTime) / duration, 1);
                    el.textContent = Math.floor(progress * target).toLocaleString();
                    if (progress < 1) requestAnimationFrame(animate);
                    else el.textContent = target.toLocaleString();
                }
                requestAnimationFrame(animate);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.3 });
    counters.forEach(function(c) { observer.observe(c); });
});
</script>
