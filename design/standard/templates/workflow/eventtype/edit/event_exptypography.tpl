{* Workflow event "Typography": edit form part (the workflow edit form around it carries the form token). *}
<div class="block">
    <label for="exptypography-attributes-{$event.id}">{'Attributes to convert'|i18n( 'extension/exp_typography' )}:</label>
    <p>{'One "class/attribute" per line; * stands for any class or any attribute. Leave empty to use the list in exp_typography.ini.'|i18n( 'extension/exp_typography' )}</p>
    <textarea class="box" id="exptypography-attributes-{$event.id}" name="WorkflowEvent_event_exptypography_attributes_{$event.id}" rows="6" cols="60">{$event.attribute_list|wash}</textarea>
</div>

<div class="block">
    <label for="exptypography-subtrees-{$event.id}">{'Only in subtrees (node ids, comma separated)'|i18n( 'extension/exp_typography' )}:</label>
    <input class="box" type="text" id="exptypography-subtrees-{$event.id}" name="WorkflowEvent_event_exptypography_subtrees_{$event.id}" value="{$event.subtrees|implode( ',' )|wash}" />
</div>

{if $event.uses_default_list}
<div class="block">
    <p>{'In use now (from exp_typography.ini)'|i18n( 'extension/exp_typography' )}:
    {foreach $event.attribute_rules as $rule}{$rule[0]|wash}/{$rule[1]|wash}{delimiter}, {/delimiter}{/foreach}</p>
</div>
{/if}
