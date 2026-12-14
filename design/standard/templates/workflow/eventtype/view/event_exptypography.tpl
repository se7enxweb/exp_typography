{* Workflow event "Typography" in a workflow's view. *}
<div class="element">
{'Attributes'|i18n( 'extension/exp_typography' )}:
{foreach $event.attribute_rules as $rule}{$rule[0]|wash}/{$rule[1]|wash}{delimiter}, {/delimiter}{/foreach}
{if $event.uses_default_list}({'from exp_typography.ini'|i18n( 'extension/exp_typography' )}){/if}
</div>

<div class="element">
{'Subtrees'|i18n( 'extension/exp_typography' )}:
{if $event.subtrees}{foreach $event.subtrees as $node_id}{fetch( content, node, hash( node_id, $node_id ) ).name|wash} ({$node_id}){delimiter}, {/delimiter}{/foreach}{else}{'Everywhere'|i18n( 'extension/exp_typography' )}{/if}
</div>
