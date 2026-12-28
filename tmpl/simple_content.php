<?php
/*
 * @package		Joomla.Framework
 * @copyright	Copyright (C) 2005 - 2010 Open Source Matters, Inc. All rights reserved.
 * @license		GNU General Public License version 2 or later; see LICENSE.txt
 *
 * @component Phoca Component
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */
defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesHelper;

$layoutBTN = new FileLayout('phocaparticles.button', JPATH_SITE . '/modules/mod_phocaparticles/layouts');
$layoutMI = new FileLayout('phocaparticles.image', JPATH_SITE . '/modules/mod_phocaparticles/layouts');


echo '<div class="'.$class .'" id="'. $id .'">';

if ($p['description_top'] != '') {
    echo '<div class="phModParticlesDescTop">'.HTMLHelper::_('content.prepare', $p['description_top']).'</div>';
}

if ($p['main_top_code'] != '') {
    echo $p['main_top_code'];
}

$titleObject    = PhocaParticlesHelper::getTitleObjectMain($p);
$linkObject     = PhocaParticlesHelper::getLinkObjectMain($p, $titleObject);

$titleObjectItem = !empty($items[0]) ? PhocaParticlesHelper::getTitleObject($items[0]) : ['title' => '', 'alt' => ''];
$linkObjectItem = !empty($items[0]) ? PhocaParticlesHelper::getLinkObject($items[0], $p, $titleObjectItem) : ['starticon' => '', 'starttitle' => '', 'end' => '', 'attribute' => ''];

echo '<div class="phModParticlesSimpleContent">';

if ($p['main_background_video'] != '') {
    echo '<video autoplay muted loop playsinline class="phModParticlesBackgroundVideo">';
    echo '<source src="'.URI::base() . '/'.htmlspecialchars(strip_tags($p['main_background_video'])).'" type="video/mp4">';
    echo '</video>';
}

echo '<div class="phModParticlesItem">';


// ICON/SVG Local (item) or GLOBAL (main)
if ($p['main_icon_class'] != '') {
    echo '<div class="phModParticlesIcon" '.$p['style_icon'].'>'. $linkObject['starticon'] .'<i class="'.htmlspecialchars(strip_tags($p['main_icon_class'])).'"></i>'. $linkObject['end'] .'</div>';
} else if ($p['main_image_svg'] != '') {
    echo '<div class="phModParticlesSvg" '.$p['style_icon'].'>'. $linkObject['starticon'] .$p['main_image_svg']. $linkObject['end'] .'</div>';
} else if (isset($items[0]->item_icon_class) && $items[0]->item_icon_class != '') {
    echo '<div class="phModParticlesIcon" '.$p['style_icon'].'>'. $linkObjectItem['starticon'] .'<i class="'.htmlspecialchars(strip_tags($items[0]->item_icon_class)).'"></i>'. $linkObjectItem['end'] .'</div>';
} else if (isset($items[0]->item_image_svg) && $items[0]->item_image_svg != '') {
    echo '<div class="phModParticlesSvg" '.$p['style_icon'].'>'. $linkObjectItem['starticon'] .$items[0]->item_image_svg. $linkObjectItem['end'] .'</div>';
}

// TITLE Local (item) or GLOBAL (main)

echo PhocaParticlesHelper::getEyebrow($p);
if ($titleObject['title'] != '') {
    echo '<div class="phModParticlesTitle" '.$p['style_title'].'>'. $linkObject['starttitle'] .PhocaParticlesHelper::completeValueContent($titleObject['title'], $p['main_title_animation']) . PhocaParticlesHelper::getTitleAccent($p). $linkObject['end'] . '</div>';
} else if (isset($items[0]->item_title) && $items[0]->item_title != '') {

    $titlePrefix    = (($items[0]->item_title_prefix ?? '') !== '') ? '<span class="phModParticlesTitlePrefix">' . htmlspecialchars($items[0]->item_title_prefix) . '</span>' : '';
    $titleSuffix    = (($items[0]->item_title_suffix ?? '') !== '') ? '<span class="phModParticlesTitleSuffix">' . htmlspecialchars($items[0]->item_title_suffix) . '</span>' : '';
    $titlePrefixOutside = '';
    $titleSuffixOutside = '';
    if ($p['title_prefix_suffix_outside'] == 1) {
       $titlePrefixOutside = $titlePrefix;
       $titleSuffixOutside = $titleSuffix;
       $titlePrefix = '';
       $titleSuffix = '';
    }

    echo $titlePrefixOutside . '<div class="phModParticlesTitle" '.$p['style_title'].'>'. $linkObjectItem['starttitle'] .$titlePrefix .PhocaParticlesHelper::completeValueContent($titleObjectItem['title'], $p['item_title_animation']). $titleSuffix . $linkObjectItem['end'] . '</div>'.$titleSuffixOutside;
}

// DESC Local (item) or GLOBAL (main)
// CONTENT Local (item) or GLOBAL (main)
if ($p['main_description'] != '') {
    echo '<div class="phModParticlesDesc">'.PhocaParticlesHelper::completeValueContent($p['main_description'], $p['main_description_animation']).'</div>';
} else if (isset($items[0]->item_description) && $items[0]->item_description != '') {
    echo '<div class="phModParticlesDesc">'.PhocaParticlesHelper::completeValueContent($items[0]->item_description, $p['item_description_animation']).'</div>';
} else if ($p['main_content'] != '') {
    echo '<div class="phModParticlesContent">'.HTMLHelper::_('content.prepare', PhocaParticlesHelper::completeValueContent($p['main_content'], $p['main_content_animation'])).'</div>';
} else if (isset($items[0]->item_content) && $items[0]->item_content != '') {
    echo '<div class="phModParticlesContent">'.HTMLHelper::_('content.prepare', PhocaParticlesHelper::completeValueContent($items[0]->item_content, $p['item_content_animation'])).'</div>';
}


// BUTTON Local (item) or GLOBAL (main)
$dB             = [];
$dB['items']    = $items;
$dB['params']   = $p;
$dB['alternative_items_button'] = 1;
echo $layoutBTN->render($dB);

// MAIN IMAGE - start is a part of layout
$dI           = [];
$dI['items'] = $items;
$dI['params'] = $p;
echo $layoutMI->render($dI);
// end is a part of layout


echo '</div>';

echo '<div class="phModParticlesFooter" '.$p['style_icon'].'></div>';

echo '</div>';


if ($p['main_bottom_code'] != '') {
    echo $p['main_bottom_code'];
}

if ($p['description_bottom'] != '') {
    echo '<div class="phModParticlesDescBottom">'.HTMLHelper::_('content.prepare', $p['description_bottom']).'</div>';
}

echo '</div>';

