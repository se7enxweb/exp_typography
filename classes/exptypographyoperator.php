<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */

/**
 * Template operator for output-time conversion; the stored content is not changed.
 *
 *   {$node.data_map.body.content.output.output_text|typography}          HTML, language of the current locale
 *   {$node.name|wash|typography( $node.object.current_language )}         a given content language
 *   {$text|typography( 'ger-DE', 'text' )}                                  plain text mode (protects <...> and {...})
 *
 * Use it after |wash: the HTML mode reads &quot; and &#039; as straight quotes.
 */
class expTypographyOperator
{
    /**
     * @return array
     */
    public function operatorList()
    {
        return array( 'typography' );
    }

    /**
     * @return bool
     */
    public function namedParameterPerOperator()
    {
        return true;
    }

    /**
     * @return array
     */
    public function namedParameterList()
    {
        return array(
            'typography' => array(
                'language' => array( 'type' => 'string', 'required' => false, 'default' => '' ),
                'mode' => array( 'type' => 'string', 'required' => false, 'default' => 'html' ),
            ),
        );
    }

    /**
     * @param eZTemplate $tpl
     * @param string $operatorName
     * @param array $operatorParameters
     * @param string $rootNamespace
     * @param string $currentNamespace
     * @param mixed $operatorValue
     * @param array $namedParameters
     */
    public function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        if ( !is_string( $operatorValue ) || $operatorValue === '' )
        {
            return;
        }
        $ini = eZINI::instance( 'exp_typography.ini' );
        if ( $ini->hasVariable( 'OperatorSettings', 'Enabled' ) && $ini->variable( 'OperatorSettings', 'Enabled' ) !== 'enabled' )
        {
            return;
        }
        $language = $namedParameters['language'];
        if ( $language === '' || $language === null )
        {
            $language = eZLocale::instance()->localeFullCode();
        }
        $converter = expTypographyProfile::converter( $language );
        if ( $namedParameters['mode'] === 'text' )
        {
            $operatorValue = $converter->convertText( $operatorValue, true );
            return;
        }
        $html = new expTypographyHtml( $converter );
        $operatorValue = $html->convert( $operatorValue );
    }
}
