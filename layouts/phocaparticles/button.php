<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

defined('_JEXEC') or die();

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesHelper;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
/** @var Joomla\Registry\Registry $params */

$d 					= $displayData;
$p                  = $d['params'];
$displayData 		= null;

$extras = new \Joomla\CMS\Layout\FileLayout('phocaparticles.extras', JPATH_SITE . '/modules/mod_phocaparticles/layouts');

if (($p['main_list_position'] ?? 'below') === 'above') {
    echo $extras->render(['params' => $p, 'part' => 'list']);
}

// BUTTON Local (item) or GLOBAL (main)
if ($p['main_button_title']  != '') {

    $buttonLink = $p['main_button_link'] ?? '';
    $buttonAttr = $p['main_button_attributes'] ?? '';

    //echo '<div class="phModParticlesIconBox"></div>';
    //echo '<div class="phModParticlesDescBox">';
    echo '<div class="phModParticlesButtonBox">';
    echo '<a class="'.$p['button_css'] .' phModParticlesButton" href="'.htmlspecialchars($buttonLink).'" '.$buttonAttr.'>'.$p['main_button_title'].'</a>';

    if ($p['secondary_button_title']  != '') {
        $buttonLinkSec = $p['secondary_button_link'] ?? '';
        $buttonAttrSec = $p['secondary_button_attributes'] ?? '';
        echo '<a class="'.$p['secondary_button_css'] .' phModParticlesButton" href="'.htmlspecialchars($buttonLinkSec).'" '.$buttonAttrSec.'>'.$p['secondary_button_title'].'</a>';

    }


    echo '</div>';
    //echo '</div>'; // end phModParticlesDescBox

} else if (isset($d['alternative_items_button']) && $d['alternative_items_button'] == 1 &&  isset($d['items'][0]->button_title) && $d['items'][0]->button_title != '') {


    $buttonLink = $d['items'][0]->button_link ?? '';
    $buttonAttr = $d['items'][0]->button_attributes ?? '';

    //echo '<div class="phModParticlesIconBox"></div>';
    //echo '<div class="phModParticlesDescBox">';
    echo '<div class="phModParticlesButtonBox"><a class="'.$p['button_css'] .' phModParticlesButton" href="'.htmlspecialchars($buttonLink).'" '.$buttonAttr.'>'.$d['items'][0]->button_title.'</a></div>';
    //echo '</div>'; // end phModParticlesDescBox
}

if (($p['main_list_position'] ?? 'below') !== 'above') {
    echo $extras->render(['params' => $p, 'part' => 'list']);
}
echo $extras->render(['params' => $p, 'part' => 'suffix']);
