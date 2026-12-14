{* exp_typography/preview: paste text, choose a language, see the conversion. Variables from modules/exp_typography/preview.php. *}
<header class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'Typography preview'|i18n( 'extension/exp_typography' )}</h1>
        <p class="a4-pagehead-sub">{'Paste text and choose a content language to see the quotes, apostrophes, dashes and ellipses the publish workflow event, the command line converter and the template operator produce. Nothing is stored.'|i18n( 'extension/exp_typography' )}</p>
    </div>
</header>

<form class="a4-form is-wide" method="post" action={'exp_typography/preview'|ezurl}>
    <div class="a4-field">
        <label for="exp-typography-text">{'Text'|i18n( 'extension/exp_typography' )}</label>
        <textarea class="a4-input" id="exp-typography-text" name="Text" rows="6" maxlength="{$max_length}">{$text|wash}</textarea>
    </div>
    <div class="a4-grid is-narrow">
        <div class="a4-field">
            <label for="exp-typography-language">{'Content language'|i18n( 'extension/exp_typography' )}</label>
            <select class="a4-input" id="exp-typography-language" name="Language">
                {foreach $languages as $code => $name}
                <option value="{$code|wash}"{if eq( $code, $language )} selected="selected"{/if}>{$name|wash} ({$code|wash})</option>
                {/foreach}
            </select>
        </div>
        <div class="a4-field">
            <label for="exp-typography-mode">{'Input is'|i18n( 'extension/exp_typography' )}</label>
            <select class="a4-input" id="exp-typography-mode" name="Mode">
                <option value="text"{if eq( $mode, 'text' )} selected="selected"{/if}>{'Plain text (ezstring, eztext)'|i18n( 'extension/exp_typography' )}</option>
                <option value="html"{if eq( $mode, 'html' )} selected="selected"{/if}>{'HTML (rendered rich text)'|i18n( 'extension/exp_typography' )}</option>
            </select>
        </div>
    </div>
    <div class="a4-actions">
        <button class="a4-btn a4-btn-primary" type="submit" name="PreviewButton">{'Preview'|i18n( 'extension/exp_typography' )}</button>
    </div>
</form>

<div class="a4-grid is-wide">
    <section class="a4-card" aria-labelledby="exp-typography-stored">
        <div class="a4-card-head"><h2 class="a4-card-title" id="exp-typography-stored">{'Stored by the workflow event and the converter'|i18n( 'extension/exp_typography' )}</h2><span class="a4-tag">{$profile_name|wash}</span></div>
        <div class="a4-card-body"><div class="a4-pre" lang="{$language|wash}">{$result|wash}</div></div>
    </section>
    <section class="a4-card" aria-labelledby="exp-typography-operator">
        <div class="a4-card-head"><h2 class="a4-card-title" id="exp-typography-operator">{'Template operator output'|i18n( 'extension/exp_typography' )}</h2><span class="a4-tag">|typography</span></div>
        <div class="a4-card-body"><div class="a4-pre" lang="{$language|wash}">{if eq( $mode, 'html' )}{$text|typography( $language, 'html' )|wash}{else}{$text|wash|typography( $language )}{/if}</div></div>
    </section>
</div>

<section class="a4-card" aria-labelledby="exp-typography-changes">
    <div class="a4-card-head"><h2 class="a4-card-title" id="exp-typography-changes">{'Changed text runs'|i18n( 'extension/exp_typography' )}</h2><span class="a4-tag">{$changes|count}</span></div>
    <div class="a4-card-body">
    {if $changes|count}
        <div class="a4-table-wrap"><table class="a4-table">
            <thead><tr><th scope="col">{'Before'|i18n( 'extension/exp_typography' )}</th><th scope="col">{'After'|i18n( 'extension/exp_typography' )}</th></tr></thead>
            <tbody>
            {foreach $changes as $change}
                <tr><td><code>{$change.before|wash}</code></td><td><code>{$change.after|wash}</code></td></tr>
            {/foreach}
            </tbody>
        </table></div>
    {else}
        <p class="a4-muted">{'Nothing to change: the text is already typographic, or it holds nothing the rules convert.'|i18n( 'extension/exp_typography' )}</p>
    {/if}
    </div>
</section>

<div class="a4-grid is-wide">
    <section class="a4-card" aria-labelledby="exp-typography-profile">
        <div class="a4-card-head"><h2 class="a4-card-title" id="exp-typography-profile">{'Profile'|i18n( 'extension/exp_typography' )} {$profile_name|wash}</h2></div>
        <div class="a4-card-body"><dl class="a4-facts is-rows">
            <div><dt>{'Double quotes'|i18n( 'extension/exp_typography' )}</dt><dd>{$profile.double_open.char|wash} {$profile.double_close.char|wash} <span class="a4-muted">{$profile.double_open.code} {$profile.double_close.code}</span></dd></div>
            <div><dt>{'Single quotes'|i18n( 'extension/exp_typography' )}</dt><dd>{$profile.single_open.char|wash} {$profile.single_close.char|wash} <span class="a4-muted">{$profile.single_open.code} {$profile.single_close.code}</span></dd></div>
            <div><dt>{'Apostrophe'|i18n( 'extension/exp_typography' )}</dt><dd>{$profile.apostrophe.char|wash} <span class="a4-muted">{$profile.apostrophe.code}</span></dd></div>
            <div><dt>{'Space inside quotes'|i18n( 'extension/exp_typography' )}</dt><dd><span class="a4-muted">{$profile.inner_space.code}</span></dd></div>
            <div><dt>{'Space before ; : ! ?'|i18n( 'extension/exp_typography' )}</dt><dd><span class="a4-muted">{$profile.punctuation_space.code}</span></dd></div>
        </dl></div>
    </section>
    <section class="a4-card" aria-labelledby="exp-typography-scope">
        <div class="a4-card-head"><h2 class="a4-card-title" id="exp-typography-scope">{'Converted on publish'|i18n( 'extension/exp_typography' )}</h2></div>
        <div class="a4-card-body">
            <p>{'exp_typography.ini [Conversion] Attributes[] (a workflow event may carry its own list):'|i18n( 'extension/exp_typography' )}</p>
            <ul class="a4-chips">{foreach $rules as $rule}<li class="a4-chip"><code>{$rule|wash}</code></li>{/foreach}</ul>
        </div>
    </section>
</div>
