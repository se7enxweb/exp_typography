#!/usr/bin/env php
<?php
/**
 * Converts the typography of existing content: straight quotes, apostrophes, dashes and ellipses in the published
 * version of every object in scope. Run from the installation root:
 *
 *   php console ext:exp_typography:convert --dry-run
 *   php extension/exp_typography/bin/php/convert.php --subtree=2 --attributes=article/body --dry-run
 *   php extension/exp_typography/bin/php/convert.php --report=var/log/typography.diff
 *
 * The published version is changed in place (no new version, no workflow), then names, view caches and the search
 * index are refreshed. Always start with --dry-run and read the report.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array(
    'description' => "Converts straight quotes, apostrophes, dashes and ellipses in existing content.\n"
        . "Scope: [Conversion] Attributes[] in exp_typography.ini, or --attributes.",
    'use-session' => false,
    'use-modules' => true,
    'use-extensions' => true,
) );
$script->startup();
$options = $script->getOptions(
    '[attributes:][class:][subtree:][language:][object:][limit:][report:][dry-run][quiet-diff]',
    '',
    array(
        'attributes' => 'class/attribute list, comma separated (default: [Conversion] Attributes[])',
        'class' => 'only objects of these classes, comma separated identifiers',
        'subtree' => 'subtree node id (default 1, the whole tree)',
        'language' => 'only this content language, e.g. eng-GB',
        'object' => 'only these object ids, comma separated',
        'limit' => 'stop after this many objects',
        'report' => 'also write the diff report to this file',
        'dry-run' => 'change nothing, only report',
        'quiet-diff' => 'print the summary only (the --report file still gets the diff)',
    )
);
$script->initialize();

$dryRun = (bool)$options['dry-run'];
$rules = $options['attributes'] ? expTypographyContent::parseAttributeList( $options['attributes'] ) : expTypographyContent::defaultRules();
if ( !$rules )
{
    $cli->error( 'No attributes in scope: set [Conversion] Attributes[] or pass --attributes=class/attribute' );
    $script->shutdown( 1 );
}
$classFilter = array();
if ( $options['class'] )
{
    $classFilter = preg_split( '~\s*,\s*~', $options['class'], -1, PREG_SPLIT_NO_EMPTY );
}
else
{
    $wildcard = false;
    foreach ( $rules as $rule )
    {
        if ( $rule[0] === '*' )
        {
            $wildcard = true;
        }
        $classFilter[] = $rule[0];
    }
    if ( $wildcard )
    {
        $classFilter = array();
    }
    $classFilter = array_values( array_unique( $classFilter ) );
}
$subtree = $options['subtree'] ? (int)$options['subtree'] : 1;
$limit = $options['limit'] ? (int)$options['limit'] : 0;
$languageFilter = $options['language'] ? $options['language'] : false;
$reportFile = null;
if ( $options['report'] )
{
    $reportFile = fopen( $options['report'], 'w' );
    if ( !$reportFile )
    {
        $cli->error( 'Cannot write the report file ' . $options['report'] );
        $script->shutdown( 1 );
    }
}

$ruleText = array();
foreach ( $rules as $rule )
{
    $ruleText[] = $rule[0] . '/' . $rule[1];
}
$header = ( $dryRun ? 'DRY RUN, nothing is changed. ' : '' ) . 'Attributes: ' . implode( ', ', $ruleText ) . '; subtree ' . $subtree
    . ( $languageFilter ? '; language ' . $languageFilter : '' );
$cli->output( $header );
if ( $reportFile )
{
    fwrite( $reportFile, '# exp_typography ' . date( 'c' ) . "\n# " . $header . "\n" );
}

/**
 * One line of the report: white space collapsed, cut around the first difference when long.
 */
function expTypographyReportLine( $text, $width = 240 )
{
    $text = preg_replace( '~\s+~u', ' ', $text );
    if ( function_exists( 'mb_strlen' ) && mb_strlen( $text, 'UTF-8' ) > $width )
    {
        $text = mb_substr( $text, 0, $width, 'UTF-8' ) . ' [...]';
    }
    return $text;
}

$objectIDs = array();
if ( $options['object'] )
{
    $objectIDs = array_filter( array_map( 'intval', explode( ',', $options['object'] ) ) );
}

$stats = array( 'objects' => 0, 'changed_objects' => 0, 'changed_attributes' => 0, 'segments' => 0 );
$db = eZDB::instance();
$offset = 0;
$batch = 50;
$done = false;
while ( !$done )
{
    if ( $objectIDs )
    {
        $objects = array();
        foreach ( array_slice( $objectIDs, $offset, $batch ) as $id )
        {
            $object = eZContentObject::fetch( $id );
            if ( $object )
            {
                $objects[] = $object;
            }
        }
        $done = $offset + $batch >= count( $objectIDs );
    }
    else
    {
        $params = array(
            'Offset' => $offset,
            'Limit' => $batch,
            'MainNodeOnly' => true,
            'IgnoreVisibility' => true,
            'Limitation' => array(),
            'SortBy' => array( 'node_id', true ),
            'LoadDataMap' => false,
        );
        if ( $classFilter )
        {
            $params['ClassFilterType'] = 'include';
            $params['ClassFilterArray'] = $classFilter;
        }
        $nodes = eZContentObjectTreeNode::subTreeByNodeID( $params, $subtree );
        $objects = array();
        if ( $offset === 0 && $subtree > 1 )
        {
            // the subtree's own top node is not part of subTreeByNodeID()
            $topNode = eZContentObjectTreeNode::fetch( $subtree );
            if ( $topNode && ( !$classFilter || in_array( $topNode->attribute( 'class_identifier' ), $classFilter, true ) ) )
            {
                $objects[] = $topNode->object();
            }
        }
        foreach ( (array)$nodes as $node )
        {
            $objects[] = $node->object();
        }
        $done = count( (array)$nodes ) < $batch;
    }
    $offset += $batch;

    foreach ( $objects as $object )
    {
        if ( $limit && $stats['objects'] >= $limit )
        {
            $done = true;
            break;
        }
        $stats['objects']++;
        $version = $object->currentVersion();
        if ( !$version )
        {
            continue;
        }
        $changedHere = false;
        $db->begin();
        foreach ( $version->translationList( false, false ) as $language )
        {
            if ( $languageFilter && $language !== $languageFilter )
            {
                continue;
            }
            foreach ( $version->contentObjectAttributes( $language ) as $attribute )
            {
                $changes = array();
                if ( !expTypographyContent::convertAttribute( $attribute, $rules, !$dryRun, $changes ) )
                {
                    continue;
                }
                $changedHere = true;
                $stats['changed_attributes']++;
                $stats['segments'] += count( $changes );
                $classAttribute = $attribute->contentClassAttribute();
                $title = '#' . $object->attribute( 'id' ) . ' ' . $object->attribute( 'name' ) . ' [' . $language . '] '
                    . $object->attribute( 'class_identifier' ) . '/' . $classAttribute->attribute( 'identifier' )
                    . ' (' . $attribute->attribute( 'data_type_string' ) . ', ' . count( $changes ) . ' change' . ( count( $changes ) === 1 ? '' : 's' ) . ')';
                if ( !$options['quiet-diff'] )
                {
                    $cli->output( $cli->stylize( 'emphasize', $title ) );
                }
                if ( $reportFile )
                {
                    fwrite( $reportFile, "\n" . $title . "\n" );
                }
                foreach ( $changes as $change )
                {
                    if ( !$options['quiet-diff'] )
                    {
                        $cli->output( '  - ' . expTypographyReportLine( $change['before'] ) );
                        $cli->output( '  + ' . expTypographyReportLine( $change['after'] ) );
                    }
                    if ( $reportFile )
                    {
                        fwrite( $reportFile, '- ' . $change['before'] . "\n+ " . $change['after'] . "\n" );
                    }
                }
            }
        }
        $db->commit();
        if ( $changedHere )
        {
            $stats['changed_objects']++;
            if ( !$dryRun )
            {
                expTypographyContent::refreshPublished( $object );
            }
        }
    }
    eZContentObject::clearCache();
}

$summary = sprintf(
    '%s: %d objects checked, %d objects with changes, %d attributes, %d text runs%s',
    $dryRun ? 'Dry run' : 'Converted',
    $stats['objects'], $stats['changed_objects'], $stats['changed_attributes'], $stats['segments'],
    $dryRun ? ' would change' : ' changed'
);
$cli->output( $summary );
if ( $reportFile )
{
    fwrite( $reportFile, "\n# " . $summary . "\n" );
    fclose( $reportFile );
    $cli->output( 'Report: ' . $options['report'] );
}
$script->shutdown( 0 );
