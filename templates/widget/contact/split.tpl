<{* Contact: split layout — details left, form right *}>
<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-5">
                <{if $title}>
                <h2 class="fw-bold mb-3"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="text-muted mb-4"><{$subtitle|escape}></p>
                <{/if}>
                <{if $address}>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0 me-3">
                        <i class="fas fa-map-marker-alt fa-lg text-primary"></i>
                    </div>
                    <div>
                        <h6 class="fw-semibold mb-1">Address</h6>
                        <p class="text-muted mb-0"><{$address|escape}></p>
                    </div>
                </div>
                <{/if}>
                <{if $email}>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0 me-3">
                        <i class="fas fa-envelope fa-lg text-primary"></i>
                    </div>
                    <div>
                        <h6 class="fw-semibold mb-1">Email</h6>
                        <a href="mailto:<{$email|escape}>" class="text-muted text-decoration-none"><{$email|escape}></a>
                    </div>
                </div>
                <{/if}>
                <{if $phone}>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0 me-3">
                        <i class="fas fa-phone fa-lg text-primary"></i>
                    </div>
                    <div>
                        <h6 class="fw-semibold mb-1">Phone</h6>
                        <a href="tel:<{$phone|escape}>" class="text-muted text-decoration-none"><{$phone|escape}></a>
                    </div>
                </div>
                <{/if}>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form action="<{$actionUrl|escape}>" method="post">
                            <{securityToken}>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="name" placeholder="Name" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="email" class="form-control" name="email" placeholder="Email" required>
                                </div>
                            </div>
                            <{if $fields}>
                            <{foreach from=$fields item=field}>
                            <div class="mt-3">
                                <{if $field.type == 'textarea'}>
                                <textarea class="form-control" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>" rows="4"<{if $field.required}> required<{/if}>></textarea>
                                <{else}>
                                <input type="<{$field.type|default:'text'|escape}>" class="form-control" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>"<{if $field.required}> required<{/if}>>
                                <{/if}>
                            </div>
                            <{/foreach}>
                            <{else}>
                            <div class="mt-3">
                                <input type="text" class="form-control" name="subject" placeholder="Subject">
                            </div>
                            <div class="mt-3">
                                <textarea class="form-control" name="message" placeholder="Message" rows="5" required></textarea>
                            </div>
                            <{/if}>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <{if $submitText}><{$submitText|escape}><{else}>Send Message<{/if}>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
