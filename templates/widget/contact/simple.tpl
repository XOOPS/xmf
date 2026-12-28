<{* Contact: basic contact form *}>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <{if $title}>
                <div class="text-center mb-5">
                    <h2 class="fw-bold"><{$title|escape}></h2>
                    <{if $subtitle}>
                    <p class="lead text-muted"><{$subtitle|escape}></p>
                    <{/if}>
                </div>
                <{/if}>
                <div class="row g-4">
                    <{if $email || $phone || $address}>
                    <div class="col-md-4">
                        <{if $email}>
                        <div class="mb-4">
                            <h6 class="fw-semibold"><i class="fas fa-envelope me-2 text-primary"></i> Email</h6>
                            <a href="mailto:<{$email|escape}>" class="text-muted text-decoration-none"><{$email|escape}></a>
                        </div>
                        <{/if}>
                        <{if $phone}>
                        <div class="mb-4">
                            <h6 class="fw-semibold"><i class="fas fa-phone me-2 text-primary"></i> Phone</h6>
                            <a href="tel:<{$phone|escape}>" class="text-muted text-decoration-none"><{$phone|escape}></a>
                        </div>
                        <{/if}>
                        <{if $address}>
                        <div class="mb-4">
                            <h6 class="fw-semibold"><i class="fas fa-map-marker-alt me-2 text-primary"></i> Address</h6>
                            <p class="text-muted mb-0"><{$address|escape}></p>
                        </div>
                        <{/if}>
                    </div>
                    <div class="col-md-8">
                    <{else}>
                    <div class="col-12">
                    <{/if}>
                        <form action="<{$actionUrl|escape}>" method="post">
                            <{securityToken}>
                            <div class="mb-3">
                                <label for="contact-name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="contact-name" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="contact-email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="contact-email" name="email" required>
                            </div>
                            <{if $fields}>
                            <{foreach from=$fields item=field}>
                            <div class="mb-3">
                                <label for="contact-<{$field.name|escape}>" class="form-label"><{$field.label|escape}></label>
                                <{if $field.type == 'textarea'}>
                                <textarea class="form-control" id="contact-<{$field.name|escape}>" name="<{$field.name|escape}>" rows="3"<{if $field.required}> required<{/if}>></textarea>
                                <{else}>
                                <input type="<{$field.type|default:'text'|escape}>" class="form-control" id="contact-<{$field.name|escape}>" name="<{$field.name|escape}>"<{if $field.required}> required<{/if}>>
                                <{/if}>
                            </div>
                            <{/foreach}>
                            <{else}>
                            <div class="mb-3">
                                <label for="contact-message" class="form-label">Message</label>
                                <textarea class="form-control" id="contact-message" name="message" rows="5" required></textarea>
                            </div>
                            <{/if}>
                            <button type="submit" class="btn btn-primary">
                                <{if $submitText}><{$submitText|escape}><{else}>Send Message<{/if}>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
