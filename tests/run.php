<?php
/**
 * exp_typography tests that need no kernel and no database: the engine, the language profiles, the HTML mode of the
 * template operator and the rich text (ezxmltext) mode. Run: php tests/run.php (exit 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

// A minimal stand-in for the kernel's settings reader
class eZINI
{
    public static $data = array();
    public static function instance( $file = 'site.ini' ) { return new self(); }
    public function hasVariable( $g, $n ) { return isset( self::$data[$g][$n] ); }
    public function variable( $g, $n ) { return self::$data[$g][$n]; }
    public function hasGroup( $g ) { return isset( self::$data[$g] ); }
}

$root = dirname( __DIR__ );
require $root . '/classes/exptypographyprofile.php';
require $root . '/classes/exptypographyconverter.php';
require $root . '/classes/exptypographyhtml.php';
require $root . '/classes/exptypographyxml.php';
require $root . '/classes/exptypographycontent.php';

$fail = 0;
$n = 0;
function check( $name, $got, $want )
{
    global $fail, $n;
    $n++;
    if ( $got !== $want )
    {
        $fail++;
        echo "FAIL: $name\n  got:  " . $got . "\n  want: " . $want . "\n";
    }
}
function text( $locale, $s )
{
    return expTypographyProfile::converter( $locale )->convertText( $s );
}
function html( $locale, $s )
{
    $h = new expTypographyHtml( expTypographyProfile::converter( $locale ) );
    return $h->convert( $s );
}
function xml( $locale, $s, $custom = array() )
{
    $x = new expTypographyXml( expTypographyProfile::converter( $locale ), $custom );
    return $x->convert( $s );
}

// --- English: quotes, apostrophes, contractions, decades, elisions
$en = array(
    '"Hello," she said.' => '“Hello,” she said.',
    "Don't stop, it's fine." => 'Don’t stop, it’s fine.',
    "He said 'yes' twice." => 'He said ‘yes’ twice.',
    '"She said \'no\' to me."' => '“She said ‘no’ to me.”',
    '"\'Nested\' at the start"' => '“‘Nested’ at the start”',
    "Back in the '90s and the '80s." => 'Back in the ’90s and the ’80s.',
    "In '05 we moved." => 'In ’05 we moved.',
    "Rock 'n' roll." => 'Rock ’n’ roll.',
    "'Tis the season." => '’Tis the season.',
    "The students' books and James' car." => 'The students’ books and James’ car.',
    "the 1980's music" => 'the 1980’s music',
    'She is 5\'10" tall.' => 'She is 5′10″ tall.',
    'A 12" record and a 6\' board.' => 'A 12″ record and a 6′ board.',
    'He said "it costs 10" and left.' => 'He said “it costs 10” and left.',
    'Model "X200" ships.' => 'Model “X200” ships.',
    'Wait... what?' => 'Wait… what?',
    'Dots.... stay' => 'Dots.... stay',
    'Pages 10--20 and a pause---like this.' => 'Pages 10–20 and a pause—like this.',
    'Run it with --dry-run first.' => 'Run it with --dry-run first.',
    'A comment <!-- x --> stays.' => 'A comment <!-- x --> stays.',
    'Rule: ----' => 'Rule: ----',
    'Yes - no.' => 'Yes – no.',
    '- a list item' => '- a list item',
    'well-known e-mail' => 'well-known e-mail',
    '("quoted")' => '(“quoted”)',
    '["a"]' => '[“a”]',
    'An empty "" pair' => 'An empty “” pair',
    'See "https://example.org/a\'b" now' => 'See “https://example.org/a\'b” now',
    'Write to "info@example.org".' => 'Write to “info@example.org”.',
    'Use `echo "hi"` here.' => 'Use `echo "hi"` here.',
    'A tag <a href="x">stays</a>.' => 'A tag <a href="x">stays</a>.',
    'A {$var|wash("x")} stays.' => 'A {$var|wash("x")} stays.',
    'A lone " in space' => 'A lone " in space',
    "Twas 'em." => 'Twas ’em.',
    '"Really?" he asked.' => '“Really?” he asked.',
    "Is it 'final'?" => 'Is it ‘final’?',
    "It's five o'clock, y'all, ma'am." => 'It’s five o’clock, y’all, ma’am.',
    "rock'n'roll" => 'rock’n’roll',
    "A board (8' long) and a 2'x4'." => 'A board (8′ long) and a 2′x4′.',
    'He wrote: "Read \'The \'90s\' first."' => 'He wrote: “Read ‘The ’90s’ first.”',
    "Line one \"open\nline two\" closed" => "Line one “open\nline two” closed",
    'Size 3.5" disk' => 'Size 3.5″ disk',
    'Go to www.example.org/"x" ok' => 'Go to www.example.org/“x” ok',
    '“Already” curly ‘ones’ … – —' => '“Already” curly ‘ones’ … – —',
);
foreach ( $en as $in => $want )
{
    check( 'en ' . $in, text( 'eng-GB', $in ), $want );
}

// --- idempotent: a second run changes nothing
foreach ( array( 'eng-GB', 'ger-DE', 'fre-FR', 'pol-PL', 'dut-NL', 'esl-ES', 'por-BR', 'por-PT' ) as $locale )
{
    foreach ( $en as $in => $want )
    {
        $once = text( $locale, $in );
        check( "idempotent $locale " . $in, text( $locale, $once ), $once );
    }
}

// --- languages
check( 'de', text( 'ger-DE', 'Er sagte "Hallo" und \'tschüss\'.' ), 'Er sagte „Hallo“ und ‚tschüss‘.' );
check( 'de apostrophe', text( 'ger-DE', "Hans' Buch, geht's?" ), 'Hans’ Buch, geht’s?' );
check( 'de nested', text( 'ger-DE', '"Sie rief \'Halt!\' laut."' ), '„Sie rief ‚Halt!‘ laut.“' );
check( 'fr', text( 'fre-FR', 'Il a dit "bonjour" !' ), "Il a dit «\u{202F}bonjour\u{202F}»\u{202F}!" );
check( 'fr punctuation', text( 'fre-FR', 'Vraiment ? Oui ; non : peut-être !' ), "Vraiment\u{202F}? Oui\u{202F}; non\u{202F}: peut-être\u{202F}!" );
check( 'fr elision', text( 'fre-FR', "L'homme d'affaires" ), 'L’homme d’affaires' );
check( 'fr spaced guillemets', text( 'fre-FR', '« bonjour »' ), "«\u{202F}bonjour\u{202F}»" );
check( 'fr time stays', text( 'fre-FR', 'à 10:30' ), 'à 10:30' );
check( 'pl', text( 'pol-PL', 'Powiedział "dzień dobry" i \'cześć\'.' ), 'Powiedział „dzień dobry” i «cześć».' );
check( 'nl', text( 'dut-NL', 'Hij zei "hallo" en \'s avonds.' ), 'Hij zei “hallo” en ’s avonds.' );
check( 'es', text( 'esl-ES', 'Dijo "hola" y "adiós".' ), 'Dijo «hola» y «adiós».' );
check( 'pt-BR', text( 'por-BR', 'Ele disse "olá".' ), 'Ele disse “olá”.' );
check( 'pt-PT', text( 'por-PT', 'Ele disse "olá".' ), 'Ele disse «olá».' );
check( 'unknown locale falls back to en', text( 'xyz-XY', '"a"' ), '“a”' );
check( 'short codes', text( 'de', '"a"' ), '„a“' );
check( 'underscore locale', text( 'fr_CA', '"a"' ), "«\u{202F}a\u{202F}»" );

// --- settings: rules off, profile overrides, locale map
eZINI::$data = array( 'Conversion' => array( 'Dashes' => 'disabled', 'Primes' => 'disabled' ) );
check( 'dashes off', text( 'eng-GB', 'a -- b' ), 'a -- b' );
check( 'primes off: closing quote', text( 'eng-GB', 'a 6\' b' ), 'a 6’ b' );
eZINI::$data = array(
    'LanguageSettings' => array( 'LocaleMap' => array( 'ger-CH' => 'de-ch' ) ),
    'Profile_de-ch' => array( 'DoubleOpen' => 'U+00AB', 'DoubleClose' => 'U+00BB', 'InnerSpace' => 'none' ),
    'Profile_fr' => array( 'InnerSpace' => 'U+00A0', 'PunctuationSpace' => 'U+00A0' ),
);
check( 'locale map + custom profile', text( 'ger-CH', 'Er sagte "Grüezi".' ), 'Er sagte «Grüezi».' );
check( 'profile override', text( 'fre-FR', '"a" ?' ), "«\u{00A0}a\u{00A0}»\u{00A0}?" );
eZINI::$data = array();

// --- attribute lists
$rules = expTypographyContent::parseAttributeList( "article/body\n*/title, folder/*\n# comment\nbroken" );
check( 'rules parsed', json_encode( $rules ), json_encode( array( array( 'article', 'body' ), array( '*', 'title' ), array( 'folder', '*' ) ) ) );
check( 'rule match', expTypographyContent::matches( $rules, 'article', 'body' ) ? 'y' : 'n', 'y' );
check( 'rule wildcard attribute', expTypographyContent::matches( $rules, 'folder', 'name' ) ? 'y' : 'n', 'y' );
check( 'rule wildcard class', expTypographyContent::matches( $rules, 'blog_post', 'title' ) ? 'y' : 'n', 'y' );
check( 'rule no match', expTypographyContent::matches( $rules, 'article', 'intro' ) ? 'y' : 'n', 'n' );
check( 'rule any', json_encode( expTypographyContent::parseAttributeList( array( 'any/title', 'article/any' ) ) ), json_encode( array( array( '*', 'title' ), array( 'article', '*' ) ) ) );

// --- HTML mode (template operator)
check( 'html quotes around tags', html( 'eng-GB', '<p>"<strong>Bold</strong>" and \'<em>it</em>\'</p>' ), '<p>“<strong>Bold</strong>” and ‘<em>it</em>’</p>' );
check( 'html quote inside a link', html( 'eng-GB', '<p>See <a href="/x" title="a &quot;t&quot;">"this"</a>.</p>' ), '<p>See <a href="/x" title="a &quot;t&quot;">“this”</a>.</p>' );
check( 'html entities', html( 'eng-GB', '<p>&quot;Hi,&quot; it&#039;s me</p>' ), '<p>“Hi,” it’s me</p>' );
check( 'html code untouched', html( 'eng-GB', '<p>Run <code>echo "a" -- b...</code> "now"</p>' ), '<p>Run <code>echo "a" -- b...</code> “now”</p>' );
check( 'html pre untouched', html( 'eng-GB', '<pre>"x" \'y\'</pre><p>"z"</p>' ), '<pre>"x" \'y\'</pre><p>“z”</p>' );
check( 'html nested pre', html( 'eng-GB', '<pre><pre>"a"</pre>"b"</pre>"c"' ), '<pre><pre>"a"</pre>"b"</pre>“c”' );
check( 'html script untouched', html( 'eng-GB', '<script>var a = "x" - 1;</script><p>"y"</p>' ), '<script>var a = "x" - 1;</script><p>“y”</p>' );
check( 'html off class', html( 'eng-GB', '<div class="note exp-typography-off">"keep"</div><p>"go"</p>' ), '<div class="note exp-typography-off">"keep"</div><p>“go”</p>' );
check( 'html translate=no', html( 'eng-GB', '<span translate="no">"keep"</span> "go"' ), '<span translate="no">"keep"</span> “go”' );
check( 'html block resets', html( 'eng-GB', '<p>"open</p><p>don\'t" x</p>' ), '<p>“open</p><p>don’t” x</p>' );
check( 'html comment untouched', html( 'eng-GB', '<!-- "c" --><p>"a"</p>' ), '<!-- "c" --><p>“a”</p>' );
check( 'html image is a word', html( 'eng-GB', '<p>"<img src="a.png" alt="x">"</p>' ), '<p>“<img src="a.png" alt="x">”</p>' );
check( 'html leftover entity kept', html( 'eng-GB', '<p>a &quot; b</p>' ), '<p>a &quot; b</p>' );
check( 'html no-op', html( 'eng-GB', '<p>plain</p>' ), '<p>plain</p>' );
$once = html( 'fre-FR', '<p>"Oui" ? <b>"non"</b></p>' );
check( 'html idempotent fr', html( 'fre-FR', $once ), $once );

// --- rich text (ezxmltext) mode
$head = '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';
$doc = $head . '<paragraph>"<strong>Bold</strong>" isn\'t <link url_id="3" xhtml:title="a &quot;b&quot;">"linked"</link>...</paragraph>'
    . '<literal class="html">&lt;b title="x"&gt;don\'t&lt;/b&gt; "raw"</literal>'
    . '<paragraph>Code: <custom name="code">"x" -- y</custom> and "<custom name="quote">kept "inline"</custom>"</paragraph>'
    . '<paragraph><line>"Line one</line><line>line two"</line></paragraph>'
    . '<paragraph><embed view="embed" size="medium" object_id="12"/> "after embed"</paragraph>'
    . '<header level="2">The \'90s - a decade</header></section>' . "\n";
$out = xml( 'eng-GB', $doc );
check( 'xml quotes around a strong', strpos( $out, '<paragraph>“<strong>Bold</strong>” isn’t' ) !== false ? 'y' : $out, 'y' );
check( 'xml link attribute untouched', strpos( $out, 'xhtml:title="a &quot;b&quot;">“linked”</link>…' ) !== false ? 'y' : $out, 'y' );
check( 'xml literal untouched', strpos( $out, '<literal class="html">&lt;b title="x"&gt;don\'t&lt;/b&gt; "raw"</literal>' ) !== false ? 'y' : $out, 'y' );
check( 'xml custom tag untouched', strpos( $out, '<custom name="code">"x" -- y</custom>' ) !== false ? 'y' : $out, 'y' );
check( 'xml custom tag is a word', strpos( $out, 'and “<custom name="quote">kept "inline"</custom>”' ) !== false ? 'y' : $out, 'y' );
check( 'xml lines', strpos( $out, '<line>“Line one</line><line>line two”</line>' ) !== false ? 'y' : $out, 'y' );
check( 'xml embed', strpos( $out, 'object_id="12"/> “after embed”' ) !== false ? 'y' : $out, 'y' );
check( 'xml header', strpos( $out, '<header level="2">The ’90s – a decade</header>' ) !== false ? 'y' : $out, 'y' );
check( 'xml declaration kept', strncmp( $out, '<?xml version="1.0" encoding="utf-8"?>', 38 ) === 0 ? 'y' : $out, 'y' );
check( 'xml idempotent (same string)', xml( 'eng-GB', $out ), $out );
$withQuote = xml( 'eng-GB', $doc, array( 'quote' ) );
check( 'xml listed custom tag converted', strpos( $withQuote, '<custom name="quote">kept “inline”</custom>' ) !== false ? 'y' : $withQuote, 'y' );
$plain = $head . '<paragraph>Nothing to do here</paragraph></section>' . "\n";
check( 'xml unchanged returns the original', xml( 'eng-GB', $plain ), $plain );
check( 'xml broken input returned', xml( 'eng-GB', '<section><paragraph>"x"</section>' ), '<section><paragraph>"x"</section>' );
check( 'xml de', strpos( xml( 'ger-DE', $head . '<paragraph>"Hallo" <emphasize>"Welt"</emphasize></paragraph></section>' ), '„Hallo“ <emphasize>„Welt“</emphasize>' ) !== false ? 'y' : 'n', 'y' );

// --- changes are reported per text run
$c = expTypographyProfile::converter( 'eng-GB' );
$c->convertText( 'A "b" c' );
check( 'change report', json_encode( $c->changes(), JSON_UNESCAPED_UNICODE ), json_encode( array( array( 'before' => 'A "b" c', 'after' => 'A “b” c' ) ), JSON_UNESCAPED_UNICODE ) );
$c->convertText( 'nothing' );
check( 'no change report', count( $c->changes() ), 0 );
check( 'invalid UTF-8 untouched', $c->convertText( "\xC3\x28 \"x\"" ), "\xC3\x28 \"x\"" );

echo $fail ? "FAIL: $fail of $n checks failed\n" : "PASS: $n checks\n";
exit( $fail ? 1 : 0 );
