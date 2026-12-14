<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * The bridge between content and the engine, shared by the workflow event and the command line converter:
 * which attributes are in scope, how each datatype's stored value is converted, and the follow-up after a change.
 */
class expTypographyContent
{
    const DATATYPES = array( 'ezstring', 'eztext', 'ezxmltext' );

    /**
     * Parses an attribute list: "class/attribute" entries, one per line or comma separated; "*" matches any
     * class or any attribute, and so does "any" (article/any, any/title), which is the spelling to use in a .php INI file.
     *
     * @param string|array $list
     * @return array list of array( class, attribute )
     */
    public static function parseAttributeList( $list )
    {
        if ( !is_array( $list ) )
        {
            $list = preg_split( '~[\s,]+~', (string)$list, -1, PREG_SPLIT_NO_EMPTY );
        }
        $rules = array();
        foreach ( $list as $entry )
        {
            $entry = trim( $entry );
            if ( $entry === '' || strpos( $entry, '#' ) === 0 || strpos( $entry, '/' ) === false )
            {
                continue;
            }
            list( $class, $attribute ) = explode( '/', $entry, 2 );
            $class = strtolower( trim( $class ) );
            $attribute = strtolower( trim( $attribute ) );
            $rules[] = array( $class === 'any' ? '*' : $class, $attribute === 'any' ? '*' : $attribute );
        }
        return $rules;
    }

    /**
     * @param array $rules from parseAttributeList()
     * @param string $classIdentifier
     * @param string $attributeIdentifier
     * @return bool
     */
    public static function matches( array $rules, $classIdentifier, $attributeIdentifier )
    {
        $classIdentifier = strtolower( $classIdentifier );
        $attributeIdentifier = strtolower( $attributeIdentifier );
        foreach ( $rules as $rule )
        {
            if ( ( $rule[0] === '*' || $rule[0] === $classIdentifier ) && ( $rule[1] === '*' || $rule[1] === $attributeIdentifier ) )
            {
                return true;
            }
        }
        return false;
    }

    /**
     * The default attribute list from exp_typography.ini [Conversion] Attributes[].
     *
     * @return array rules
     */
    public static function defaultRules()
    {
        $ini = eZINI::instance( 'exp_typography.ini' );
        return self::parseAttributeList( $ini->hasVariable( 'Conversion', 'Attributes' ) ? (array)$ini->variable( 'Conversion', 'Attributes' ) : array() );
    }

    /**
     * @return array datatype strings that may be converted (built-in list, narrowed by [Conversion] Datatypes[])
     */
    public static function datatypes()
    {
        $ini = eZINI::instance( 'exp_typography.ini' );
        if ( $ini->hasVariable( 'Conversion', 'Datatypes' ) )
        {
            return array_values( array_intersect( self::DATATYPES, (array)$ini->variable( 'Conversion', 'Datatypes' ) ) );
        }
        return self::DATATYPES;
    }

    /**
     * Converts a stored value of a datatype.
     *
     * @param string $datatype ezstring, eztext or ezxmltext
     * @param string $value
     * @param string $locale content language of the value
     * @param array $changes receives the before/after pairs
     * @return string
     */
    public static function convertValue( $datatype, $value, $locale, &$changes = array() )
    {
        $converter = expTypographyProfile::converter( $locale );
        if ( $datatype === 'ezxmltext' )
        {
            $ini = class_exists( 'eZINI', true ) ? eZINI::instance( 'exp_typography.ini' ) : null;
            $custom = $ini && $ini->hasVariable( 'XmlSettings', 'ConvertCustomTags' ) ? (array)$ini->variable( 'XmlSettings', 'ConvertCustomTags' ) : array();
            $protected = $ini && $ini->hasVariable( 'XmlSettings', 'ProtectedElements' ) ? (array)$ini->variable( 'XmlSettings', 'ProtectedElements' ) : array();
            $xml = new expTypographyXml( $converter, $custom, $protected );
            $out = $xml->convert( $value );
        }
        else
        {
            $out = $converter->convertText( $value, true );
        }
        $changes = $converter->changes();
        return $out;
    }

    /**
     * Converts one content object attribute in place (the row of its version and language) when it is in scope.
     *
     * @param eZContentObjectAttribute $attribute
     * @param array $rules
     * @param bool $store false: only compute (dry run)
     * @param array $changes receives the before/after pairs
     * @return bool true when the value changed
     */
    public static function convertAttribute( $attribute, array $rules, $store = true, &$changes = array() )
    {
        $changes = array();
        $datatype = $attribute->attribute( 'data_type_string' );
        if ( !in_array( $datatype, self::datatypes(), true ) )
        {
            return false;
        }
        $classAttribute = $attribute->contentClassAttribute();
        if ( !$classAttribute )
        {
            return false;
        }
        $class = eZContentClass::fetch( $classAttribute->attribute( 'contentclass_id' ) );
        if ( !$class || !self::matches( $rules, $class->attribute( 'identifier' ), $classAttribute->attribute( 'identifier' ) ) )
        {
            return false;
        }
        $before = $attribute->attribute( 'data_text' );
        $after = self::convertValue( $datatype, $before, $attribute->attribute( 'language_code' ), $changes );
        if ( $after === $before )
        {
            return false;
        }
        if ( $store )
        {
            $attribute->setAttribute( 'data_text', $after );
            $attribute->store();
        }
        return true;
    }

    /**
     * Converts every in-scope attribute of one version, all its translations.
     *
     * @param eZContentObjectVersion $version
     * @param array $rules
     * @param bool $store
     * @param array $report receives array( language, class/attribute, changes ) per changed attribute
     * @return int number of changed attributes
     */
    public static function convertVersion( $version, array $rules, $store = true, &$report = array() )
    {
        $report = array();
        $count = 0;
        $languages = $version->translationList( false, false );
        if ( !$languages )
        {
            $languages = array( $version->initialLanguageCode() );
        }
        foreach ( $languages as $language )
        {
            foreach ( $version->contentObjectAttributes( $language ) as $attribute )
            {
                $changes = array();
                if ( self::convertAttribute( $attribute, $rules, $store, $changes ) )
                {
                    $count++;
                    $classAttribute = $attribute->contentClassAttribute();
                    $report[] = array(
                        'language' => $language,
                        'attribute' => $classAttribute->attribute( 'identifier' ),
                        'datatype' => $attribute->attribute( 'data_type_string' ),
                        'changes' => $changes,
                    );
                }
            }
        }
        return $count;
    }

    /**
     * True when the object has a node inside one of the subtrees (empty list: everywhere). A first version has no
     * node yet, so its parent nodes from the node assignments count too.
     *
     * @param eZContentObject $object
     * @param eZContentObjectVersion|null $version
     * @param array $subtrees node ids
     * @return bool
     */
    public static function inSubtrees( $object, $version, array $subtrees )
    {
        $subtrees = array_filter( array_map( 'intval', $subtrees ) );
        if ( !$subtrees )
        {
            return true;
        }
        $paths = array();
        foreach ( $object->assignedNodes( false ) as $node )
        {
            $paths[] = $node['path_string'];
        }
        if ( $version )
        {
            foreach ( $version->nodeAssignments() as $assignment )
            {
                $parent = eZContentObjectTreeNode::fetch( $assignment->attribute( 'parent_node' ), false, false );
                if ( $parent )
                {
                    $paths[] = $parent['path_string'];
                }
            }
        }
        foreach ( $paths as $path )
        {
            foreach ( $subtrees as $nodeID )
            {
                if ( strpos( $path, '/' . $nodeID . '/' ) !== false )
                {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * After an in-place change of a published version: names, view caches and the search index.
     *
     * @param eZContentObject $object
     */
    public static function refreshPublished( $object )
    {
        $class = $object->contentClass();
        $versionNum = $object->attribute( 'current_version' );
        $version = $object->version( $versionNum );
        if ( $class && $version )
        {
            foreach ( $version->translationList( false, false ) as $language )
            {
                $name = $class->contentObjectName( $object, $versionNum, $language );
                $object->setName( $name, $versionNum, $language );
            }
            // URL aliases are left alone on purpose: a converted name must not move a published address
            $object->store();
        }
        eZContentCacheManager::clearContentCacheIfNeeded( $object->attribute( 'id' ) );
        if ( class_exists( 'eZSearch' ) )
        {
            eZSearch::addObject( $object, true );
        }
    }
}
