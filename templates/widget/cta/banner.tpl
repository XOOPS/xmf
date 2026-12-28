<{assign var=__bgcls value='bg-primary text-white'}>
<{if $bg=='light'}><{assign var=__bgcls value='bg-light text-dark'}><{/if}>
<{if $bg=='dark'}><{assign var=__bgcls value='bg-dark text-white'}><{/if}>

<section class="py-5 <{$__bgcls}>">
    <div class="container text-center">
        <h2 class="fw-bold mb-3"><{$heading|escape}></h2>
        <{if $description}>
            <p class="lead mb-4"><{$description|escape}></p>
        <{/if}>
        <{if $buttonUrl}>
            <a href="<{$buttonUrl|escape}>" class="btn btn-light btn-lg"><{$buttonText|default:'Get Started'|escape}></a>
        <{/if}>
    </div>
</section>
