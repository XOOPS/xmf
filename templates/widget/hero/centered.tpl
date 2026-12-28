<{assign var=__bgcls value=''}>
<{if $bg=='light'}><{assign var=__bgcls value='bg-light'}><{/if}>
<{if $bg=='dark'}><{assign var=__bgcls value='bg-dark text-light'}><{/if}>
<{if $bg=='muted'}><{assign var=__bgcls value='bg-body-secondary'}><{/if}>

<{assign var=__aligncls value='text-center'}>
<{if $align=='start'}><{assign var=__aligncls value='text-start'}><{/if}>
<{if $align=='end'}><{assign var=__aligncls value='text-end'}><{/if}>

<section class="py-5 <{$__bgcls}>">
    <div class="container <{$__aligncls}>">
        <h1 class="display-5 fw-bold"><{$heading|default:'Welcome'|escape}></h1>
        <{if $subheading}>
            <p class="lead mb-4"><{$subheading|escape}></p>
        <{/if}>
        <{if $ctaUrl}>
            <div>
                <a href="<{$ctaUrl|escape}>" class="btn btn-primary me-2"><{$ctaText|default:'Learn More'|escape}></a>
            </div>
        <{/if}>
    </div>
</section>
