<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * The typography engine. It works on a stream of segments that together form one run of text (a document, a
 * paragraph or a plain string) so that a quote next to a tag still sees the characters on the other side of it.
 *
 * A segment is one of:
 *   array( 't', 'text' )  convertible text (one DOM text node, one text run between HTML tags, a whole string)
 *   array( 'o' )          an opaque inline object (protected element, embed, image): counts as a word character
 *   array( 'w' )          a soft break (line break): counts as white space, quote state is kept
 *   array( 'b' )          a block boundary (new paragraph, cell, item): counts as white space, quote state resets
 *
 * Segment keys are the caller's (integers or strings). convertSegments() returns the converted text of every 't' segment under the same key. Nothing else is touched:
 * the caller rebuilds its document from the returned texts, so markup and attributes can never change.
 *
 * The result is idempotent: every replacement produces characters the rules do not match again.
 */
class expTypographyConverter
{
    /** Characters of a URL, e-mail address or inline code span are copied as they are */
    const PROTECT_PATTERNS = array(
        '~(?:\b[a-z][a-z0-9+.\-]*://|\bwww\.|\bmailto:)[^\s<>"`]*[^\s<>"\'`.,;:!?)\]]~i',
        '~[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+~u',
        '~`[^`\n]*`~',
    );

    /** Extra patterns protected in plain text mode: markup-like tags and template tags */
    const PROTECT_PATTERNS_TEXT = array(
        '~<[^<>\n]*>~',
        '~\{[^{}\n]*\}~',
    );

    /** Words that start with an apostrophe (an elision), not with an opening single quote */
    const LEADING_ELISIONS = array( 'tis', 'twas', 'twere', 'em', 'cause', 'til', 'n', 'round', 'bout', 'nuff', 's', 't' );

    /** @var array */
    protected $profile;

    /** @var array the before/after pairs of the last convert call */
    protected $changes = array();

    /**
     * @param array $profile see expTypographyProfile::defaults() for the keys
     */
    public function __construct( array $profile )
    {
        $this->profile = array_merge( expTypographyProfile::defaults(), $profile );
    }

    /**
     * @return array the profile in use
     */
    public function profile()
    {
        return $this->profile;
    }

    /**
     * @return array list of array( 'before' => string, 'after' => string ), one per changed text segment
     */
    public function changes()
    {
        return $this->changes;
    }

    /**
     * Converts a plain string (ezstring, eztext, template text).
     *
     * @param string $text
     * @param bool $textMode protect markup-like tags and {template} tags too
     * @return string
     */
    public function convertText( $text, $textMode = true )
    {
        $this->changes = array();
        if ( !is_string( $text ) || $text === '' )
        {
            return $text;
        }
        $out = $this->convertSegments( array( array( 't', $text ) ), $textMode );
        return $out[0];
    }

    /**
     * Converts a stream of segments, see the class description.
     *
     * @param array $segments
     * @param bool $textMode protect markup-like tags and {template} tags too
     * @return array converted text per 't' segment key
     */
    public function convertSegments( array $segments, $textMode = false )
    {
        $this->changes = array();
        $p = $this->profile;

        // 1. Per text segment: split into protected and free runs, apply the multi-character rules to free runs,
        //    then explode into characters. One flat stream of characters is built for the context rules.
        $stream = array();   // each: array( char, segment key (null: virtual), protected, block boundary )
        $result = array();
        foreach ( $segments as $key => $segment )
        {
            $type = $segment[0];
            if ( $type === 'o' )
            {
                $stream[] = array( 'X', null, true, false );
                continue;
            }
            if ( $type === 'w' || $type === 'b' )
            {
                $stream[] = array( "\n", null, true, $type === 'b' );
                continue;
            }
            $result[$key] = $segment[1];
            if ( !is_string( $segment[1] ) || $segment[1] === '' || !$this->isValidUtf8( $segment[1] ) )
            {
                $stream[] = array( 'X', null, true, false );
                continue;
            }
            foreach ( $this->splitProtected( $segment[1], $textMode ) as $run )
            {
                $text = $run[1] ? $run[0] : $this->replaceSequences( $run[0] );
                foreach ( preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $char )
                {
                    $stream[] = array( $char, $key, $run[1], false );
                }
            }
        }

        // 2. Quotes, apostrophes and primes, left to right with the context of the whole stream
        if ( $p['quotes'] )
        {
            $this->replaceQuotes( $stream );
        }

        // 3. Space before high punctuation (French): an ordinary space before ; : ! ? and inside guillemets
        if ( $p['punctuation_space'] !== '' )
        {
            $this->replacePunctuationSpace( $stream );
        }

        // 4. Rebuild the text segments
        $rebuilt = array();
        foreach ( $stream as $item )
        {
            if ( $item[1] !== null )
            {
                if ( !isset( $rebuilt[$item[1]] ) )
                {
                    $rebuilt[$item[1]] = '';
                }
                $rebuilt[$item[1]] .= $item[0];
            }
        }
        foreach ( $result as $key => $before )
        {
            if ( !isset( $rebuilt[$key] ) )
            {
                continue;
            }
            if ( $rebuilt[$key] !== $before )
            {
                $this->changes[] = array( 'before' => $before, 'after' => $rebuilt[$key] );
                $result[$key] = $rebuilt[$key];
            }
        }
        return $result;
    }

    /**
     * Splits a text into runs: array( text, isProtected ).
     *
     * @param string $text
     * @param bool $textMode
     * @return array
     */
    protected function splitProtected( $text, $textMode )
    {
        $patterns = self::PROTECT_PATTERNS;
        if ( $textMode )
        {
            $patterns = array_merge( $patterns, self::PROTECT_PATTERNS_TEXT );
        }
        $ranges = array();
        foreach ( $patterns as $pattern )
        {
            if ( preg_match_all( $pattern, $text, $m, PREG_OFFSET_CAPTURE ) )
            {
                foreach ( $m[0] as $hit )
                {
                    $ranges[] = array( $hit[1], $hit[1] + strlen( $hit[0] ) );
                }
            }
        }
        if ( !$ranges )
        {
            return array( array( $text, false ) );
        }
        usort( $ranges, function ( $a, $b ) { return $a[0] - $b[0]; } );
        $runs = array();
        $pos = 0;
        foreach ( $ranges as $range )
        {
            if ( $range[1] <= $pos )
            {
                continue;
            }
            $start = max( $range[0], $pos );
            if ( $start > $pos )
            {
                $runs[] = array( substr( $text, $pos, $start - $pos ), false );
            }
            $runs[] = array( substr( $text, $start, $range[1] - $start ), true );
            $pos = $range[1];
        }
        if ( $pos < strlen( $text ) )
        {
            $runs[] = array( substr( $text, $pos ), false );
        }
        return $runs;
    }

    /**
     * Ellipsis and dashes inside one free run.
     *
     * @param string $text
     * @return string
     */
    protected function replaceSequences( $text )
    {
        $p = $this->profile;
        if ( $p['ellipsis'] && strpos( $text, '...' ) !== false )
        {
            // exactly three dots: "...." and longer runs (leaders, paths) stay
            $text = preg_replace( '~(?<!\.)\.\.\.(?!\.)~', "\u{2026}", $text );
        }
        if ( $p['dashes'] && strpos( $text, '-' ) !== false )
        {
            $text = $this->replaceDashRuns( $text );
            // a hyphen with a space on both sides between words is a dash
            $text = preg_replace( '~(?<=[\p{L}\p{N}\p{Pe}\p{Pf}.,;:!?%]) - (?=[\p{L}\p{N}\p{Ps}\p{Pi}"\'])~u', " \u{2013} ", $text );
        }
        return $text;
    }

    /**
     * "---" becomes an em dash, "--" an en dash. Command line flags ("--dry-run"), comment markers ("<!--", "-->")
     * and longer runs (rules, separators) stay.
     *
     * @param string $text
     * @return string
     */
    protected function replaceDashRuns( $text )
    {
        if ( !preg_match_all( '~(?<!-)-{2,3}(?!-)~', $text, $m, PREG_OFFSET_CAPTURE ) )
        {
            return $text;
        }
        $out = '';
        $pos = 0;
        foreach ( $m[0] as $hit )
        {
            $offset = $hit[1];
            $len = strlen( $hit[0] );
            $before = $offset > 0 ? $text[$offset - 1] : '';
            $after = isset( $text[$offset + $len] ) ? $text[$offset + $len] : '';
            $keep = false;
            if ( ( $before === '' || ctype_space( $before ) ) && $after !== '' && ctype_alpha( $after ) )
            {
                $keep = true;   // --option
            }
            if ( $before === '!' || $after === '>' || $before === '<' )
            {
                $keep = true;   // <!-- and -->
            }
            $out .= substr( $text, $pos, $offset - $pos );
            $out .= $keep ? $hit[0] : ( $len === 3 ? "\u{2014}" : "\u{2013}" );
            $pos = $offset + $len;
        }
        return $out . substr( $text, $pos );
    }

    /**
     * @param array $stream by reference
     */
    protected function replaceQuotes( array &$stream )
    {
        $p = $this->profile;
        $openDouble = 0;
        $openSingle = 0;
        $count = count( $stream );
        for ( $i = 0; $i < $count; $i++ )
        {
            $item = $stream[$i];
            if ( $item[3] )
            {
                $openDouble = 0;
                $openSingle = 0;
                continue;
            }
            if ( $item[2] || ( $item[0] !== '"' && $item[0] !== "'" ) )
            {
                continue;
            }
            $prev = $i > 0 ? $stream[$i - 1][0] : ' ';
            $next = $i + 1 < $count ? $stream[$i + 1][0] : ' ';
            $prevSpace = $this->isSpace( $prev ) || $this->isOpener( $prev );
            $nextSpace = $this->isSpace( $next );
            $prevWord = $this->isWordChar( $prev );

            if ( $item[0] === "'" )
            {
                $replacement = null;
                if ( $p['primes'] && $this->isDigit( $prev ) && $openSingle === 0 && $this->primeMayFollow( $stream, $i + 1 )
                    && $this->isDigitRun( $stream, $i - 1 ) )
                {
                    $replacement = "\u{2032}";                               // 6' tall, 5'10"
                }
                elseif ( $prevWord && $this->isWordChar( $next ) && $prev !== 'X' )
                {
                    $replacement = $p['apostrophe'];                         // don't, l'homme, 1980's
                }
                elseif ( $prevSpace && $this->startsElision( $stream, $i + 1 ) )
                {
                    $replacement = $p['apostrophe'];                         // '90s, 'tis, 'n'
                }
                elseif ( $prevSpace && !$nextSpace )
                {
                    $replacement = $p['single_open'] . $p['inner_space'];
                    $openSingle++;
                }
                elseif ( !$this->isSpace( $prev ) )
                {
                    if ( $openSingle > 0 )
                    {
                        $replacement = $p['inner_space'] . $p['single_close'];
                        $openSingle--;
                    }
                    else
                    {
                        $replacement = $p['apostrophe'];                     // students' books, Hans'
                    }
                }
            }
            else
            {
                $replacement = null;
                if ( $p['primes'] && $this->isDigit( $prev ) && $openDouble === 0 && $this->primeMayFollow( $stream, $i + 1 )
                    && $this->isDigitRun( $stream, $i - 1 ) )
                {
                    $replacement = "\u{2033}";                               // 12" record, 5'10"
                }
                elseif ( $prevSpace && !$nextSpace )
                {
                    $replacement = $p['double_open'] . $p['inner_space'];
                    $openDouble++;
                }
                elseif ( !$this->isSpace( $prev ) )
                {
                    $replacement = $p['inner_space'] . $p['double_close'];
                    if ( $openDouble > 0 )
                    {
                        $openDouble--;
                    }
                }
            }
            if ( $replacement !== null )
            {
                $stream[$i][0] = $replacement;
            }
        }
    }

    /**
     * Replaces an ordinary space before ; : ! ? (and between guillemets and their text) by the profile's space.
     *
     * @param array $stream by reference
     */
    protected function replacePunctuationSpace( array &$stream )
    {
        $space = $this->profile['punctuation_space'];
        $count = count( $stream );
        for ( $i = 0; $i < $count; $i++ )
        {
            $char = $stream[$i][0];
            $prev = $i > 0 ? $stream[$i - 1] : array( '', null, true, false );
            if ( !$stream[$i][2] && strpos( ';:!?', $char ) !== false && strlen( $char ) === 1
                && $prev[0] === ' ' && !$prev[2] && $prev[1] === $stream[$i][1] )
            {
                // a lone "?" or ":" after a space at the end of a run is still punctuation
                $stream[$i - 1][0] = $space;
            }
            if ( !$stream[$i][2] && ( $char === "\u{00AB}" ) && $i + 1 < $count && $stream[$i + 1][0] === ' '
                && !$stream[$i + 1][2] && $stream[$i + 1][1] === $stream[$i][1] )
            {
                $stream[$i + 1][0] = $space;
            }
            if ( !$stream[$i][2] && $char === "\u{00BB}" && $prev[0] === ' ' && !$prev[2] && $prev[1] === $stream[$i][1] )
            {
                $stream[$i - 1][0] = $space;
            }
        }
    }

    /**
     * True when the characters from $start spell a leading elision ('90s, '05, 'tis, 'n') followed by a non-letter.
     *
     * @param array $stream
     * @param int $start
     * @return bool
     */
    protected function startsElision( array $stream, $start )
    {
        $word = '';
        $count = count( $stream );
        for ( $i = $start; $i < $count && $i < $start + 8; $i++ )
        {
            if ( $stream[$i][2] || !( $this->isLetter( $stream[$i][0] ) || $this->isDigit( $stream[$i][0] ) ) )
            {
                break;
            }
            $word .= $stream[$i][0];
        }
        if ( $word === '' )
        {
            return false;
        }
        if ( preg_match( '~^\d\d(s)?$~', $word ) )
        {
            return true;
        }
        return in_array( function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word ), self::LEADING_ELISIONS, true );
    }

    /**
     * True when the digit at $end belongs to a number that started after white space or a prime (a measurement).
     *
     * @param array $stream
     * @param int $end
     * @return bool
     */
    protected function isDigitRun( array $stream, $end )
    {
        for ( $i = $end; $i >= 0; $i-- )
        {
            $c = $stream[$i][0];
            if ( $this->isDigit( $c ) || $c === '.' || $c === ',' )
            {
                continue;
            }
            return $this->isSpace( $c ) || $c === "\u{2032}" || $c === "\u{2033}" || $c === '(' || $c === 'x' || $c === "\u{00D7}";
        }
        return true;
    }

    /**
     * A prime is followed by a non-letter, or by "x"/"×" and a digit (2'x4').
     *
     * @param array $stream
     * @param int $i position after the quote
     * @return bool
     */
    protected function primeMayFollow( array $stream, $i )
    {
        $next = isset( $stream[$i] ) ? $stream[$i][0] : ' ';
        if ( !$this->isLetter( $next ) )
        {
            return true;
        }
        return ( $next === 'x' || $next === "\u{00D7}" ) && isset( $stream[$i + 1] ) && $this->isDigit( $stream[$i + 1][0] );
    }

    protected function isSpace( $c )
    {
        return $c === '' || preg_match( '~^[\s\p{Z}]$~u', $c ) === 1;
    }

    protected function isOpener( $c )
    {
        $openers = array( '(', '[', '{', '-', '/', "\u{2013}", "\u{2014}", "\u{201C}", "\u{2018}", "\u{201E}", "\u{201A}", "\u{00AB}", "\u{2039}" );
        if ( in_array( $c, $openers, true ) )
        {
            return true;
        }
        $p = $this->profile;
        return $c === $p['double_open'] || $c === $p['single_open']
            || ( $p['inner_space'] !== '' && substr( $c, -strlen( $p['inner_space'] ) ) === $p['inner_space'] && strlen( $c ) > strlen( $p['inner_space'] ) );
    }

    protected function isLetter( $c )
    {
        return preg_match( '~^\p{L}$~u', $c ) === 1;
    }

    protected function isDigit( $c )
    {
        return preg_match( '~^\p{Nd}$~u', $c ) === 1;
    }

    protected function isWordChar( $c )
    {
        return $c === 'X' || preg_match( '~^[\p{L}\p{N}]$~u', $c ) === 1;
    }

    protected function isValidUtf8( $s )
    {
        return preg_match( '//u', $s ) === 1;
    }
}
