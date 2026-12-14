<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * Language profiles: which quote pairs, apostrophe and spaces a content language uses, and which rules are on.
 *
 * Built-in profiles cover en, de, fr, pl, nl, es, pt (Brazil) and pt-pt (Portugal). exp_typography.ini can change
 * every value ([Profile_<name>]) and map content languages to profiles ([LanguageSettings] LocaleMap).
 * The class works without the kernel (no eZINI loaded: built-in values only), which keeps it testable.
 */
class expTypographyProfile
{
    /** Built-in quote characters per profile: double open, double close, single open, single close, inner space */
    const BUILTIN = array(
        'en'    => array( "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", '', '' ),
        'de'    => array( "\u{201E}", "\u{201C}", "\u{201A}", "\u{2018}", '', '' ),
        'fr'    => array( "\u{00AB}", "\u{00BB}", "\u{201C}", "\u{201D}", "\u{202F}", "\u{202F}" ),
        'pl'    => array( "\u{201E}", "\u{201D}", "\u{00AB}", "\u{00BB}", '', '' ),
        'nl'    => array( "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", '', '' ),
        'es'    => array( "\u{00AB}", "\u{00BB}", "\u{201C}", "\u{201D}", '', '' ),
        'pt'    => array( "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", '', '' ),
        'pt-pt' => array( "\u{00AB}", "\u{00BB}", "\u{201C}", "\u{201D}", '', '' ),
    );

    /** Language part of a locale (eng-GB, ger-DE, fr_FR, de) to a built-in profile */
    const LANGUAGE_MAP = array(
        'eng' => 'en', 'en' => 'en',
        'ger' => 'de', 'deu' => 'de', 'de' => 'de',
        'fre' => 'fr', 'fra' => 'fr', 'fr' => 'fr',
        'pol' => 'pl', 'pl' => 'pl',
        'dut' => 'nl', 'nld' => 'nl', 'nl' => 'nl',
        'esl' => 'es', 'spa' => 'es', 'es' => 'es',
        'por' => 'pt', 'pt' => 'pt',
    );

    /** Whole locales that differ from their language */
    const LOCALE_MAP = array(
        'por-pt' => 'pt-pt', 'pt-pt' => 'pt-pt', 'pt_pt' => 'pt-pt',
    );

    /**
     * @return array every key a profile has, with the English values
     */
    public static function defaults()
    {
        return array(
            'name' => 'en',
            'double_open' => "\u{201C}",
            'double_close' => "\u{201D}",
            'single_open' => "\u{2018}",
            'single_close' => "\u{2019}",
            'apostrophe' => "\u{2019}",
            'inner_space' => '',
            'punctuation_space' => '',
            'quotes' => true,
            'dashes' => true,
            'ellipsis' => true,
            'primes' => true,
        );
    }

    /**
     * Profile name for a content language or locale code; the default profile when nothing matches.
     *
     * @param string $locale eng-GB, ger-DE, fre-FR, de, fr_CA ...
     * @return string
     */
    public static function nameForLocale( $locale )
    {
        $locale = strtolower( trim( (string)$locale ) );
        $ini = self::ini();
        if ( $ini && $ini->hasVariable( 'LanguageSettings', 'LocaleMap' ) )
        {
            foreach ( (array)$ini->variable( 'LanguageSettings', 'LocaleMap' ) as $from => $to )
            {
                if ( strtolower( $from ) === $locale && $to !== '' )
                {
                    return $to;
                }
            }
        }
        if ( isset( self::LOCALE_MAP[$locale] ) )
        {
            return self::LOCALE_MAP[$locale];
        }
        $language = preg_split( '~[-_]~', $locale );
        if ( isset( self::LANGUAGE_MAP[$language[0]] ) )
        {
            return self::LANGUAGE_MAP[$language[0]];
        }
        if ( $ini && $ini->hasVariable( 'LanguageSettings', 'DefaultProfile' ) && $ini->variable( 'LanguageSettings', 'DefaultProfile' ) !== '' )
        {
            return $ini->variable( 'LanguageSettings', 'DefaultProfile' );
        }
        return 'en';
    }

    /**
     * The complete profile for a content language or locale.
     *
     * @param string $locale
     * @return array
     */
    public static function forLocale( $locale )
    {
        return self::byName( self::nameForLocale( $locale ) );
    }

    /**
     * The complete profile with this name: built-in values, then [Conversion] switches, then [Profile_<name>].
     *
     * @param string $name
     * @return array
     */
    public static function byName( $name )
    {
        $profile = self::defaults();
        $profile['name'] = $name;
        if ( isset( self::BUILTIN[$name] ) )
        {
            $b = self::BUILTIN[$name];
            $profile['double_open'] = $b[0];
            $profile['double_close'] = $b[1];
            $profile['single_open'] = $b[2];
            $profile['single_close'] = $b[3];
            $profile['inner_space'] = $b[4];
            $profile['punctuation_space'] = $b[5];
        }
        $ini = self::ini();
        if ( !$ini )
        {
            return $profile;
        }
        $switches = array( 'Quotes' => 'quotes', 'Dashes' => 'dashes', 'Ellipsis' => 'ellipsis', 'Primes' => 'primes' );
        foreach ( $switches as $setting => $key )
        {
            if ( $ini->hasVariable( 'Conversion', $setting ) )
            {
                $profile[$key] = $ini->variable( 'Conversion', $setting ) === 'enabled';
            }
        }
        $group = 'Profile_' . $name;
        if ( $ini->hasGroup( $group ) )
        {
            $chars = array(
                'DoubleOpen' => 'double_open', 'DoubleClose' => 'double_close', 'SingleOpen' => 'single_open',
                'SingleClose' => 'single_close', 'Apostrophe' => 'apostrophe', 'InnerSpace' => 'inner_space',
                'PunctuationSpace' => 'punctuation_space',
            );
            foreach ( $chars as $setting => $key )
            {
                if ( $ini->hasVariable( $group, $setting ) )
                {
                    $profile[$key] = self::decodeChars( $ini->variable( $group, $setting ) );
                }
            }
            foreach ( $switches as $setting => $key )
            {
                if ( $ini->hasVariable( $group, $setting ) )
                {
                    $profile[$key] = $ini->variable( $group, $setting ) === 'enabled';
                }
            }
        }
        return $profile;
    }

    /**
     * Settings may write characters as U+XXXX (needed for spaces, which an INI line cannot keep); "none" is empty.
     *
     * @param string $value
     * @return string
     */
    public static function decodeChars( $value )
    {
        $value = trim( (string)$value );
        if ( $value === 'none' )
        {
            return '';
        }
        return preg_replace_callback(
            '~U\+([0-9A-Fa-f]{4,6})~',
            function ( $m )
            {
                return self::chr( hexdec( $m[1] ) );
            },
            $value
        );
    }

    /**
     * UTF-8 for one code point, without mbstring.
     *
     * @param int $cp
     * @return string
     */
    public static function chr( $cp )
    {
        if ( $cp < 0x80 )
        {
            return chr( $cp );
        }
        if ( $cp < 0x800 )
        {
            return chr( 0xC0 | ( $cp >> 6 ) ) . chr( 0x80 | ( $cp & 0x3F ) );
        }
        if ( $cp < 0x10000 )
        {
            return chr( 0xE0 | ( $cp >> 12 ) ) . chr( 0x80 | ( ( $cp >> 6 ) & 0x3F ) ) . chr( 0x80 | ( $cp & 0x3F ) );
        }
        return chr( 0xF0 | ( $cp >> 18 ) ) . chr( 0x80 | ( ( $cp >> 12 ) & 0x3F ) ) . chr( 0x80 | ( ( $cp >> 6 ) & 0x3F ) ) . chr( 0x80 | ( $cp & 0x3F ) );
    }

    /**
     * A converter for a locale.
     *
     * @param string $locale
     * @return expTypographyConverter
     */
    public static function converter( $locale )
    {
        return new expTypographyConverter( self::forLocale( $locale ) );
    }

    /**
     * @return eZINI|null exp_typography.ini when the kernel is loaded
     */
    public static function ini()
    {
        if ( !class_exists( 'eZINI', true ) )
        {
            return null;
        }
        return eZINI::instance( 'exp_typography.ini' );
    }
}
