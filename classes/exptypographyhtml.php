<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * Converts rendered HTML (the template operator). Tags and attributes are copied byte for byte; only the text
 * between tags changes. Text inside code, pre, kbd, samp, var, script, style, textarea, svg and math, and inside
 * any element with the class "exp-typography-off" or the attribute translate="no", is never touched.
 */
class expTypographyHtml
{
    const PROTECTED_TAGS = array( 'code', 'pre', 'kbd', 'samp', 'var', 'tt', 'script', 'style', 'textarea', 'svg', 'math', 'template', 'noscript' );

    const BLOCK_TAGS = array(
        'address', 'article', 'aside', 'blockquote', 'body', 'caption', 'dd', 'details', 'dialog', 'div', 'dl', 'dt',
        'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr',
        'html', 'li', 'main', 'nav', 'ol', 'option', 'p', 'section', 'summary', 'table', 'tbody', 'td', 'tfoot',
        'th', 'thead', 'title', 'tr', 'ul', 'button', 'select', 'label', 'legend',
    );

    const OPAQUE_TAGS = array( 'img', 'input', 'iframe', 'object', 'embed', 'video', 'audio', 'canvas', 'picture' );

    const VOID_TAGS = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' );

    const OFF_CLASS = 'exp-typography-off';

    /** Entities that stand for a straight quote in HTML text */
    const QUOTE_ENTITIES = array(
        '&quot;' => '"', '&#34;' => '"', '&#034;' => '"', '&#x22;' => '"', '&#X22;' => '"',
        '&#39;' => "'", '&#039;' => "'", '&#x27;' => "'", '&#X27;' => "'", '&apos;' => "'",
    );

    /** @var expTypographyConverter */
    protected $converter;

    /**
     * @param expTypographyConverter $converter
     */
    public function __construct( expTypographyConverter $converter )
    {
        $this->converter = $converter;
    }

    /**
     * @param string $html
     * @return string
     */
    public function convert( $html )
    {
        if ( !is_string( $html ) || $html === '' || strpbrk( $html, "\"'.-;:!?&" ) === false )
        {
            return $html;
        }
        $parts = preg_split( '~(<!--.*?-->|<!\[CDATA\[.*?\]\]>|<[a-zA-Z/!?][^>]*>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
        if ( !is_array( $parts ) )
        {
            return $html;
        }
        $segments = array();
        $protectTag = null;
        $protectDepth = 0;
        $hadEntity = array();
        foreach ( $parts as $i => $part )
        {
            if ( $part === '' )
            {
                continue;
            }
            $isTag = ( $i % 2 ) === 1;
            if ( !$isTag )
            {
                if ( $protectTag !== null )
                {
                    continue;
                }
                $decoded = strtr( $part, self::QUOTE_ENTITIES );
                $hadEntity[$i] = $decoded !== $part;
                $segments[$i] = array( 't', $decoded );
                continue;
            }
            if ( strncmp( $part, '<!', 2 ) === 0 || strncmp( $part, '<?', 2 ) === 0 )
            {
                continue;
            }
            if ( !preg_match( '~^<(/?)([a-zA-Z][a-zA-Z0-9:-]*)~', $part, $m ) )
            {
                continue;
            }
            $closing = $m[1] === '/';
            $name = strtolower( $m[2] );
            $selfClosing = in_array( $name, self::VOID_TAGS, true ) || substr( $part, -2 ) === '/>';
            if ( $protectTag !== null )
            {
                if ( $name === $protectTag && !$selfClosing )
                {
                    $protectDepth += $closing ? -1 : 1;
                    if ( $protectDepth === 0 )
                    {
                        $protectTag = null;
                    }
                }
                continue;
            }
            if ( !$closing && !$selfClosing && $this->isProtected( $name, $part ) )
            {
                $protectTag = $name;
                $protectDepth = 1;
                $segments[$i] = array( in_array( $name, self::BLOCK_TAGS, true ) || $name === 'pre' ? 'b' : 'o' );
                continue;
            }
            if ( $name === 'br' )
            {
                $segments[$i] = array( 'w' );
            }
            elseif ( in_array( $name, self::BLOCK_TAGS, true ) )
            {
                $segments[$i] = array( 'b' );
            }
            elseif ( in_array( $name, self::OPAQUE_TAGS, true ) )
            {
                $segments[$i] = array( 'o' );
            }
        }
        if ( !$segments )
        {
            return $html;
        }
        $converted = $this->converter->convertSegments( $segments, false );
        foreach ( $converted as $i => $text )
        {
            if ( $hadEntity[$i] )
            {
                // leftovers that stayed straight go back to an entity, as the source had them
                $text = strtr( $text, array( '"' => '&quot;', "'" => '&#039;' ) );
            }
            $parts[$i] = $text;
        }
        return implode( '', $parts );
    }

    /**
     * @param string $name lower case tag name
     * @param string $tag the whole opening tag
     * @return bool
     */
    protected function isProtected( $name, $tag )
    {
        if ( in_array( $name, self::PROTECTED_TAGS, true ) )
        {
            return true;
        }
        if ( stripos( $tag, self::OFF_CLASS ) !== false && preg_match( '~\bclass\s*=\s*(["\']?)[^"\'>]*\b' . self::OFF_CLASS . '\b~i', $tag ) )
        {
            return true;
        }
        return preg_match( '~\btranslate\s*=\s*(["\']?)no\1~i', $tag ) === 1;
    }
}
