<{* Contact: subscription form (copy of newsletter) *}>
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <{if $title}>
                <h2 class="fw-bold mb-2"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="text-white-50 mb-4"><{$subtitle|escape}></p>
                <{/if}>
                <form action="<{$actionUrl|escape}>" method="post" class="d-flex gap-2">
                    <{securityToken}>
                    <input type="email" class="form-control form-control-lg" name="email" placeholder="Enter your email address" required>
                    <button type="submit" class="btn btn-light btn-lg text-primary fw-semibold flex-shrink-0">
                        <{if $submitText}><{$submitText|escape}><{else}>Subscribe<{/if}>
                    </button>
                </form>
                <p class="small text-white-50 mt-3 mb-0">We respect your privacy. Unsubscribe at any time.</p>
            </div>
        </div>
    </div>
</section>
