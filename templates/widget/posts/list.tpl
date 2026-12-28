<section class="py-4">
    <div class="container">
        <div class="list-group">
            <{foreach from=$items item=post name=posts}>
                <{if $smarty.foreach.posts.index < $limit}>
                    <{if $post.url}>
                        <a href="<{$post.url|escape}>" class="list-group-item list-group-item-action">
                    <{else}>
                        <div class="list-group-item">
                    <{/if}>
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1"><{$post.title|escape}></h6>
                                <{if $post.excerpt}>
                                    <p class="mb-1 text-muted small"><{$post.excerpt|escape}></p>
                                <{/if}>
                            </div>
                            <{if $post.date}>
                                <small class="text-muted"><{$post.date|escape}></small>
                            <{/if}>
                        </div>
                    <{if $post.url}></a><{else}></div><{/if}>
                <{/if}>
            <{/foreach}>
        </div>
    </div>
</section>
