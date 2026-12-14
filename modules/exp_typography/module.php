<?php
/**
 * exp_typography module: the preview page where editors paste text and see it converted for a content language.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_typography
 */
$Module = array( 'name' => 'exp_typography', 'variable_params' => false );

$ViewList = array();
$ViewList['preview'] = array(
    'script' => 'preview.php',
    'functions' => array( 'preview' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'PreviewButton' => 'Preview' ),
    'post_action_parameters' => array( 'Preview' => array( 'Text' => 'Text', 'Language' => 'Language', 'Mode' => 'Mode' ) ),
    'params' => array(),
);

$FunctionList = array();
$FunctionList['preview'] = array();
