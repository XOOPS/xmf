<{* Contact: floating form over background *}>
<section class="py-5 bg-dark text-white position-relative">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <{if $title}>
                        <h3 class="fw-bold text-center mb-2 text-dark"><{$title|escape}></h3>
                        <{/if}>
                        <{if $subtitle}>
                        <p class="text-muted text-center mb-4"><{$subtitle|escape}></p>
                        <{/if}>
                        <form action="<{$actionUrl|escape}>" method="post">
                            <{securityToken}>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="float-name" name="name" placeholder="Name" required>
                                <label for="float-name">Name</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="float-email" name="email" placeholder="Email" required>
                                <label for="float-email">Email</label>
                            </div>
                            <{if $fields}>
                            <{foreach from=$fields item=field}>
                            <div class="form-floating mb-3">
                                <{if $field.type == 'textarea'}>
                                <textarea class="form-control" id="float-<{$field.name|escape}>" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>" style="height: 120px"<{if $field.required}> required<{/if}>></textarea>
                                <{else}>
                                <input type="<{$field.type|default:'text'|escape}>" class="form-control" id="float-<{$field.name|escape}>" name="<{$field.name|escape}>" placeholder="<{$field.label|escape}>"<{if $field.required}> required<{/if}>>
                                <{/if}>
                                <label for="float-<{$field.name|escape}>"><{$field.label|escape}></label>
                            </div>
                            <{/foreach}>
                            <{else}>
                            <div class="form-floating mb-3">
                                <textarea class="form-control" id="float-message" name="message" placeholder="Message" style="height: 120px" required></textarea>
                                <label for="float-message">Message</label>
                            </div>
                            <{/if}>
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <{if $submitText}><{$submitText|escape}><{else}>Get in Touch<{/if}>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
