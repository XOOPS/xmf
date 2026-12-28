<{* Contact: standalone contact form *}>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <{if $title}>
                <h2 class="fw-bold mb-2"><{$title|escape}></h2>
                <{/if}>
                <{if $subtitle}>
                <p class="text-muted mb-4"><{$subtitle|escape}></p>
                <{/if}>
                <form action="<{$actionUrl|escape}>" method="post">
                    <{securityToken}>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="form-name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="form-name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="form-email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="form-email" name="email" required>
                        </div>
                    </div>
                    <{if $fields}>
                    <{foreach from=$fields item=field}>
                    <div class="mt-3">
                        <label for="form-<{$field.name|escape}>" class="form-label">
                            <{$field.label|escape}>
                            <{if $field.required}><span class="text-danger">*</span><{/if}>
                        </label>
                        <{if $field.type == 'textarea'}>
                        <textarea class="form-control" id="form-<{$field.name|escape}>" name="<{$field.name|escape}>" rows="5"<{if $field.required}> required<{/if}>></textarea>
                        <{elseif $field.type == 'select'}>
                        <select class="form-select" id="form-<{$field.name|escape}>" name="<{$field.name|escape}>"<{if $field.required}> required<{/if}>>
                            <option value="">-- Select --</option>
                            <{foreach from=$field.options item=opt}>
                            <option value="<{$opt|escape}>"><{$opt|escape}></option>
                            <{/foreach}>
                        </select>
                        <{else}>
                        <input type="<{$field.type|default:'text'|escape}>" class="form-control" id="form-<{$field.name|escape}>" name="<{$field.name|escape}>"<{if $field.required}> required<{/if}>>
                        <{/if}>
                    </div>
                    <{/foreach}>
                    <{else}>
                    <div class="mt-3">
                        <label for="form-subject" class="form-label">Subject</label>
                        <input type="text" class="form-control" id="form-subject" name="subject">
                    </div>
                    <div class="mt-3">
                        <label for="form-message" class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="form-message" name="message" rows="6" required></textarea>
                    </div>
                    <{/if}>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <{if $submitText}><{$submitText|escape}><{else}>Submit<{/if}>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
