<section class="py-4">
    <div class="container">
        <div class="row">
            <{foreach from=$items item=post name=posts}>
                <{if $smarty.foreach.posts.index < $limit}>
                    <div class="col-md-<{math equation="12/x" x=$columns}>  mb-4">
                        <div class="card h-100">
                            <{if $post.image}>
                                <img src="<{$post.image|escape}>" class="card-img-top" alt="<{$post.title|escape}>">
                            <{/if}>
                            <div class="card-body">
                                <h5 class="card-title">
                                    <{if $post.url}><a href="<{$post.url|escape}>" class="text-decoration-none"><{/if}>
                                    <{$post.title|escape}>
                                    <{if $post.url}></a><{/if}>
                                </h5>
                                <{if $post.excerpt}>
                                    <p class="card-text text-muted"><{$post.excerpt|escape}></p>
                                <{/if}>
                            </div>
                            <{if $post.date}>
                                <div class="card-footer text-muted small"><{$post.date|escape}></div>
                            <{/if}>
                        </div>
                    </div>
                <{/if}>
            <{/foreach}>
        </div>
    </div>
</section>
