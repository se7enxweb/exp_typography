<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * Converts the stored XML of an ezxmltext attribute. Only DOM text nodes change; element names, attributes (link
 * targets, anchors, class names, custom attributes) and the document shape stay as they are. When nothing changes
 * the original string is returned untouched, so a second run never rewrites the field.
 *
 * Elements are read as:
 *   inline, transparent:  strong, emphasize, link, anchor, sub, sup, and custom tags listed in ConvertCustomTags
 *   protected, opaque:    literal, embed, embed-inline, custom tags not listed, ProtectedElements from the settings
 *   soft break:           line
 *   everything else:      a block boundary (paragraph, header, li, td, th, table, section ...)
 */
class expTypographyXml
{
    const INLINE_ELEMENTS = array( 'strong', 'emphasize', 'link', 'anchor', 'sub', 'sup', 'u', 'i', 'b', 'em', 'a', 'span' );

    const PROTECTED_ELEMENTS = array( 'literal', 'embed', 'embed-inline', 'code', 'pre', 'object', 'script' );

    /** @var expTypographyConverter */
    protected $converter;

    /** @var array custom tag names whose content is prose and is converted */
    protected $convertCustomTags = array();

    /** @var array element names never entered */
    protected $protectedElements = array();

    /** @var array */
    protected $segments;

    /** @var DOMText[] */
    protected $nodes;

    /**
     * @param expTypographyConverter $converter
     * @param array $convertCustomTags
     * @param array $protectedElements added to the built-in protected elements
     */
    public function __construct( expTypographyConverter $converter, array $convertCustomTags = array(), array $protectedElements = array() )
    {
        $this->converter = $converter;
        $this->convertCustomTags = array_map( 'strtolower', $convertCustomTags );
        $this->protectedElements = array_unique( array_merge( self::PROTECTED_ELEMENTS, array_map( 'strtolower', $protectedElements ) ) );
    }

    /**
     * @param string $xml the stored data_text
     * @return string
     */
    public function convert( $xml )
    {
        if ( !is_string( $xml ) || trim( $xml ) === '' || strpbrk( $xml, "\"'.-;:!?&" ) === false )
        {
            return $xml;
        }
        $dom = new DOMDocument( '1.0', 'utf-8' );
        $previous = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$ok || !$dom->documentElement )
        {
            return $xml;
        }
        $this->segments = array();
        $this->nodes = array();
        $this->walk( $dom->documentElement );
        if ( !$this->nodes )
        {
            return $xml;
        }
        $converted = $this->converter->convertSegments( $this->segments, false );
        $changed = false;
        foreach ( $converted as $key => $text )
        {
            if ( $this->nodes[$key]->data !== $text )
            {
                $this->nodes[$key]->data = $text;
                $changed = true;
            }
        }
        if ( !$changed )
        {
            return $xml;
        }
        $out = $dom->saveXML();
        // keep the declaration exactly as the kernel writes it
        if ( strncmp( $xml, '<?xml', 5 ) !== 0 )
        {
            $out = preg_replace( '~^<\?xml[^>]*>\s*~', '', $out );
        }
        return $out;
    }

    /**
     * @param DOMNode $node
     */
    protected function walk( DOMNode $node )
    {
        foreach ( $node->childNodes as $child )
        {
            if ( $child instanceof DOMCdataSection )
            {
                $this->segments[] = array( 'o' );
                continue;
            }
            if ( $child instanceof DOMText )
            {
                $key = count( $this->segments );
                $this->segments[$key] = array( 't', $child->data );
                $this->nodes[$key] = $child;
                continue;
            }
            if ( !( $child instanceof DOMElement ) )
            {
                continue;
            }
            $name = strtolower( $child->localName );
            if ( $name === 'custom' )
            {
                $customName = strtolower( $child->getAttribute( 'name' ) );
                if ( !in_array( $customName, $this->convertCustomTags, true ) )
                {
                    $this->segments[] = array( $this->isInlineCustom( $child ) ? 'o' : 'b' );
                    continue;
                }
                $this->segments[] = array( $this->isInlineCustom( $child ) ? 'o' : 'b' );
                $this->walk( $child );
                $this->segments[] = array( $this->isInlineCustom( $child ) ? 'o' : 'b' );
                continue;
            }
            if ( in_array( $name, $this->protectedElements, true ) )
            {
                $this->segments[] = array( $name === 'literal' ? 'b' : 'o' );
                continue;
            }
            if ( $name === 'line' )
            {
                $this->segments[] = array( 'w' );
                $this->walk( $child );
                continue;
            }
            if ( in_array( $name, self::INLINE_ELEMENTS, true ) )
            {
                $this->walk( $child );
                continue;
            }
            $this->segments[] = array( 'b' );
            $this->walk( $child );
            $this->segments[] = array( 'b' );
        }
    }

    /**
     * A custom tag is inline when it sits among text, the way the editors store inline custom tags.
     *
     * @param DOMElement $element
     * @return bool
     */
    protected function isInlineCustom( DOMElement $element )
    {
        $parent = $element->parentNode;
        return $parent instanceof DOMElement && in_array( strtolower( $parent->localName ), array( 'paragraph', 'line', 'strong', 'emphasize', 'link', 'header', 'td', 'th', 'li' ), true )
            && ( $element->previousSibling instanceof DOMText || $element->nextSibling instanceof DOMText );
    }
}
