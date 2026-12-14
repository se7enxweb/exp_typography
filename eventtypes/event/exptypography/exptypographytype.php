<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * Workflow event "Typography": converts quotes, apostrophes, dashes and ellipses in the version being published.
 * Connect it to content / publish / before.
 *
 * Event storage:
 *   data_text1  attribute list, "class/attribute" one per line ("*" for any); empty: [Conversion] Attributes[]
 *   data_text2  subtree node ids, comma separated; empty: everywhere
 */
class expTypographyType extends eZWorkflowEventType
{
    const WORKFLOW_TYPE_STRING = 'exptypography';

    public function __construct()
    {
        parent::__construct( self::WORKFLOW_TYPE_STRING, ezpI18n::tr( 'extension/exp_typography', 'Typography (quotes, dashes, ellipses)' ) );
        $this->setTriggerTypes( array( 'content' => array( 'publish' => array( 'before' ) ) ) );
    }

    /**
     * @param eZWorkflowEvent $event
     * @param string $attr
     * @return mixed
     */
    public function attributeDecoder( $event, $attr )
    {
        switch ( $attr )
        {
            case 'attribute_list':
                return trim( (string)$event->attribute( 'data_text1' ) );
            case 'attribute_rules':
                $list = trim( (string)$event->attribute( 'data_text1' ) );
                return $list === '' ? expTypographyContent::defaultRules() : expTypographyContent::parseAttributeList( $list );
            case 'uses_default_list':
                return trim( (string)$event->attribute( 'data_text1' ) ) === '';
            case 'subtrees':
                return array_values( array_filter( array_map( 'intval', explode( ',', (string)$event->attribute( 'data_text2' ) ) ) ) );
        }
        return null;
    }

    /**
     * @return array
     */
    public function typeFunctionalAttributes()
    {
        return array( 'attribute_list', 'attribute_rules', 'uses_default_list', 'subtrees' );
    }

    /**
     * @param eZHTTPTool $http
     * @param string $base
     * @param eZWorkflowEvent $event
     * @param array $validation
     * @return int
     */
    public function validateHTTPInput( $http, $base, $event, &$validation )
    {
        $name = $base . '_event_' . self::WORKFLOW_TYPE_STRING . '_subtrees_' . $event->attribute( 'id' );
        if ( $http->hasPostVariable( $name ) && !preg_match( '~^[\d,\s]*$~', $http->postVariable( $name ) ) )
        {
            $validation['processed'] = true;
            $validation['events'][] = array(
                'id' => $event->attribute( 'id' ),
                'placement' => $event->attribute( 'placement' ),
                'workflow_type' => $this,
                'reason' => array( 'text' => ezpI18n::tr( 'extension/exp_typography', 'Subtrees must be node ids separated by commas.' ) ),
            );
            return eZInputValidator::STATE_INVALID;
        }
        return eZInputValidator::STATE_ACCEPTED;
    }

    /**
     * @param eZHTTPTool $http
     * @param string $base
     * @param eZWorkflowEvent $event
     */
    public function fetchHTTPInput( $http, $base, $event )
    {
        $id = $event->attribute( 'id' );
        $listName = $base . '_event_' . self::WORKFLOW_TYPE_STRING . '_attributes_' . $id;
        if ( $http->hasPostVariable( $listName ) )
        {
            $lines = array();
            foreach ( expTypographyContent::parseAttributeList( $http->postVariable( $listName ) ) as $rule )
            {
                $lines[] = $rule[0] . '/' . $rule[1];
            }
            $event->setAttribute( 'data_text1', implode( "\n", $lines ) );
        }
        $subtreeName = $base . '_event_' . self::WORKFLOW_TYPE_STRING . '_subtrees_' . $id;
        if ( $http->hasPostVariable( $subtreeName ) )
        {
            $ids = array_filter( array_map( 'intval', preg_split( '~[\s,]+~', $http->postVariable( $subtreeName ), -1, PREG_SPLIT_NO_EMPTY ) ) );
            $event->setAttribute( 'data_text2', implode( ',', $ids ) );
        }
    }

    /**
     * @param eZWorkflowProcess $process
     * @param eZWorkflowEvent $event
     * @return int
     */
    public function execute( $process, $event )
    {
        $parameters = $process->attribute( 'parameter_list' );
        $objectID = isset( $parameters['object_id'] ) ? (int)$parameters['object_id'] : 0;
        $versionNum = isset( $parameters['version'] ) ? (int)$parameters['version'] : 0;
        $object = $objectID ? eZContentObject::fetch( $objectID ) : null;
        if ( !$object )
        {
            return eZWorkflowType::STATUS_ACCEPTED;
        }
        $version = $object->version( $versionNum ? $versionNum : $object->attribute( 'current_version' ) );
        if ( !$version )
        {
            return eZWorkflowType::STATUS_ACCEPTED;
        }
        if ( !expTypographyContent::inSubtrees( $object, $version, $event->attribute( 'subtrees' ) ) )
        {
            return eZWorkflowType::STATUS_ACCEPTED;
        }
        $rules = $event->attribute( 'attribute_rules' );
        if ( !$rules )
        {
            return eZWorkflowType::STATUS_ACCEPTED;
        }
        $report = array();
        $db = eZDB::instance();
        $db->begin();
        $count = expTypographyContent::convertVersion( $version, $rules, true, $report );
        $db->commit();
        if ( $count )
        {
            $fields = array();
            foreach ( $report as $row )
            {
                $fields[] = $row['language'] . ':' . $row['attribute'] . ' (' . count( $row['changes'] ) . ')';
            }
            eZDebug::writeNotice( "Object $objectID version " . $version->attribute( 'version' ) . ': ' . implode( ', ', $fields ), __METHOD__ );
        }
        return eZWorkflowType::STATUS_ACCEPTED;
    }
}

eZWorkflowEventType::registerEventType( expTypographyType::WORKFLOW_TYPE_STRING, 'expTypographyType' );
