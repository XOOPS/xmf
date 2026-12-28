<{* Contact: simple form variation with card wrapper *}>
<section class="py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow">
                    <div class="card-body p-5">
                        <{if $title}>
                        <h2 class="fw-bold text-center mb-2"><{$title|escape}></h2>
                        <{/if}>
                        <{if $subtitle}>
                        <p class="text-muted text-center mb-4"><{$subtitle|escape}></p>
                        <{/if}>
                        <form action="<{$actionUrl|escape}>" method="post">
                            <{securityToken}>
                            <div class="mb-3">
                                <input type="text" class="form-control form-control-lg" name="name" placeholder="Your Name" required>
                            </div>
                            <div class="mb-3">
                                <input type="email" class="form-control form-control-lg" name="email" placeholder="Your Email" required>
                            </div>
                            <{if $fields}>
                            <{foreach from=$fields item=field}>
                            <div class="mb-3">
                                <{if $field.type == 'textarea'}>
                                <textarea class="form-control form-control-lg" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>" rows="4"<{if $field.required}> required<{/if}>></textarea>
                                <{else}>
                                <input type="<{$field.type|default:'text'|escape}>" class="form-control form-control-lg" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>"<{if $field.required}> required<{/if}>>
                                <{/if}>
                            </div>
                            <{/foreach}>
                            <{else}>
                            <div class="mb-3">
                                <textarea class="form-control form-control-lg" name="message" placeholder="Your Message" rows="4" required></textarea>
                            </div>
                            <{/if}>
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <{if $submitText}><{$submitText|escape}><{else}>Send<{/if}>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
