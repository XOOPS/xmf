<{* Contact: form with contact details sidebar *}>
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
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 bg-primary text-white h-100">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4">Contact Info</h4>
                        <{if $email}>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope me-3"></i>
                            <a href="mailto:<{$email|escape}>" class="text-white text-decoration-none"><{$email|escape}></a>
                        </div>
                        <{/if}>
                        <{if $phone}>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-phone me-3"></i>
                            <a href="tel:<{$phone|escape}>" class="text-white text-decoration-none"><{$phone|escape}></a>
                        </div>
                        <{/if}>
                        <{if $address}>
                        <div class="d-flex align-items-start mb-3">
                            <i class="fas fa-map-marker-alt me-3 mt-1"></i>
                            <span><{$address|escape}></span>
                        </div>
                        <{/if}>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <form action="<{$actionUrl|escape}>" method="post">
                            <{securityToken}>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                            <{if $fields}>
                            <{foreach from=$fields item=field}>
                            <div class="mt-3">
                                <label class="form-label"><{$field.label|escape}></label>
                                <{if $field.type == 'textarea'}>
                                <textarea class="form-control" name="<{$field.name|escape}>" rows="5"<{if $field.required}> required<{/if}>></textarea>
                                <{else}>
                                <input type="<{$field.type|default:'text'|escape}>" class="form-control" name="<{$field.name|escape}>"<{if $field.required}> required<{/if}>>
                                <{/if}>
                            </div>
                            <{/foreach}>
                            <{else}>
                            <div class="mt-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" name="subject">
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Message</label>
                                <textarea class="form-control" name="message" rows="5" required></textarea>
                            </div>
                            <{/if}>
                            <div class="mt-4">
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
