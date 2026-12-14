<?php
/**
 * exp_typography/preview: paste text, choose a content language and see what the workflow event, the command line
 * converter and the template operator make of it. Nothing is stored.
 *
 * GET shows the form with a sample; POST (with the form token of ezformtoken) shows the result and every changed run.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */
$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$tpl = eZTemplate::factory();

$maxLength = 20000;
$sample = "\"Don't panic,\" she said -- it's only the '90s... The board is 6' long and 12\" wide.\n"
    . "He wrote: \"Read 'The Hobbit' first.\" Visit https://example.org/a--b or run --dry-run.";

$languages = array();
foreach ( eZContentLanguage::fetchList() as $language )
{
    $languages[$language->attribute( 'locale' )] = $language->attribute( 'name' );
}
foreach ( array( 'eng-US' => 'English (US)', 'ger-DE' => 'German', 'fre-FR' => 'French', 'pol-PL' => 'Polish',
                 'dut-NL' => 'Dutch', 'esl-ES' => 'Spanish', 'por-BR' => 'Portuguese (Brazil)', 'por-PT' => 'Portuguese (Portugal)' ) as $code => $name )
{
    if ( !isset( $languages[$code] ) )
    {
        $languages[$code] = $name;
    }
}

$text = $sample;
$language = eZLocale::instance()->localeFullCode();
$mode = 'text';
$posted = false;
if ( $Module->isCurrentAction( 'Preview' ) )
{
    $posted = true;
    $text = (string)$Module->actionParameter( 'Text' );
    if ( strlen( $text ) > $maxLength )
    {
        $text = substr( $text, 0, $maxLength );
    }
    if ( !preg_match( '//u', $text ) )
    {
        $text = '';
    }
    $requested = (string)$Module->actionParameter( 'Language' );
    if ( isset( $languages[$requested] ) )
    {
        $language = $requested;
    }
    $mode = $Module->actionParameter( 'Mode' ) === 'html' ? 'html' : 'text';
}
if ( !isset( $languages[$language] ) )
{
    $languages[$language] = $language;
}

$converter = expTypographyProfile::converter( $language );
if ( $mode === 'html' )
{
    $html = new expTypographyHtml( $converter );
    $result = $html->convert( $text );
}
else
{
    $result = $converter->convertText( $text, true );
}
$profile = $converter->profile();
$visible = array();
foreach ( array( 'double_open', 'double_close', 'single_open', 'single_close', 'apostrophe', 'inner_space', 'punctuation_space' ) as $key )
{
    $chars = array();
    foreach ( preg_split( '//u', $profile[$key], -1, PREG_SPLIT_NO_EMPTY ) as $char )
    {
        $cp = function_exists( 'mb_ord' ) ? mb_ord( $char, 'UTF-8' ) : 0;
        $chars[] = sprintf( 'U+%04X', $cp );
    }
    $visible[$key] = array( 'char' => $profile[$key], 'code' => $chars ? implode( ' ', $chars ) : '-' );
}

$rules = array();
foreach ( expTypographyContent::defaultRules() as $rule )
{
    $rules[] = $rule[0] . '/' . $rule[1];
}

$tpl->setVariable( 'text', $text );
$tpl->setVariable( 'result', $result );
$tpl->setVariable( 'changes', $converter->changes() );
$tpl->setVariable( 'language', $language );
$tpl->setVariable( 'languages', $languages );
$tpl->setVariable( 'mode', $mode );
$tpl->setVariable( 'posted', $posted );
$tpl->setVariable( 'profile_name', $profile['name'] );
$tpl->setVariable( 'profile', $visible );
$tpl->setVariable( 'rules', $rules );
$tpl->setVariable( 'max_length', $maxLength );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:exp_typography/preview.tpl' );
$Result['path'] = array(
    array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_typography', 'Typography preview' ) ),
);
