<table class="table<{if $striped}> table-striped<{/if}><{if $hover}> table-hover<{/if}>">
    <{if $columns}>
        <thead>
            <tr>
                <{foreach from=$columns item=col}>
                    <th><{$col|escape}></th>
                <{/foreach}>
            </tr>
        </thead>
    <{/if}>
    <tbody>
        <{foreach from=$rows item=row}>
            <tr>
                <{foreach from=$row item=cell}>
                    <td><{$cell|escape}></td>
                <{/foreach}>
            </tr>
        <{/foreach}>
    </tbody>
</table>
