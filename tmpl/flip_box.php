<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesHelper;

echo '<div class="'.$class .'" id="'. $id .'">';

echo ($p['description_top'] != '') ? '<div class="phModParticlesDescTop">'.HTMLHelper::_('content.prepare', $p['description_top']).'</div>' : '';
echo $p['main_top_code'] ?? '';

// Main Title/Desc outside the grid
echo PhocaParticlesHelper::getEyebrow($p);
echo ($p['main_title'] != '') ? '<div class="phModParticlesItemTitle phModParticlesItemTitleTop">' . PhocaParticlesHelper::completeValueContent($p['main_title'], $p['main_title_animation']) . PhocaParticlesHelper::getTitleAccent($p) . '</div>' : '';
echo ($p['main_description'] != '') ? '<div class="phModParticlesItemDesc phModParticlesItemDescTop">' . PhocaParticlesHelper::completeValueContent($p['main_description'], $p['main_description_animation']) . '</div>' : '';

echo '<div class="phModParticlesFlipBoxItems">';

if (!empty($items)) {
    foreach ($items as $k => $v) {
        $titleObject  = PhocaParticlesHelper::getTitleObject($v);
        $linkObject   = PhocaParticlesHelper::getLinkObject($v, $p, $titleObject);
        $boxItemClass = (($v->item_class ?? '') !== '') ? ' ' . htmlspecialchars($v->item_class) : '';

        // The Flip Box Container (Perspective)
        echo '<div class="phModParticlesItem phModParticlesFlipBox ' . $boxItemClass . '" tabindex="0">';

            // The Inner Flipper (Preserve 3D)
            echo '<div class="phModParticlesFlipBoxInner">';

                // --- FRONT FACE ---
                echo '<div class="phModParticlesFlipBoxFront">';

                    if (($v->item_image ?? '') !== '') {
                        echo '<div class="phModParticlesFlipBoxImage"><img' . PhocaParticlesHelper::completeValueAttribute($p['item_image_animation']) . ' src="' . URI::base() . '/' . htmlspecialchars(strip_tags($v->item_image)) . '" alt="' . $titleObject['alt'] . '" /></div>';
                    } else if (isset($v->item_image_svg) && $v->item_image_svg != '') {
                        echo '<div class="phModParticlesSvg" '.$p['style_icon'].'>'. $linkObject['starticon'] .$v->item_image_svg. $linkObject['end'] .'</div>';
                    } else if (($v->item_icon_class ?? '') !== '') {
                        echo '<div class="phModParticlesFlipBoxIcon"><i class="' . htmlspecialchars(strip_tags($v->item_icon_class)) . '"></i></div>';
                    }

                    if ($titleObject['title'] != '') {
                         echo '<div class="phModParticlesTitle" ' . $p['style_title'] . '>' . $linkObject['starttitle'] . PhocaParticlesHelper::completeValueContent($titleObject['title'], $p['item_title_animation']) . $linkObject['end'] . '</div>';
                    }

                echo '</div>'; // End Front

                // --- BACK FACE ---
                echo '<div class="phModParticlesFlipBoxBack">';

                    // Duplicate title on back if needed? varying designs. Let's keep it simple: Desc + Button

                    if (($v->item_description ?? '') !== '') {
                        echo '<div class="phModParticlesDesc">' . PhocaParticlesHelper::completeValueContent($v->item_description, $p['item_description_animation']) . '</div>';
                    }  else if (isset($v->item_content) && $v->item_content != '') {
                        echo '<div class="phModParticlesContent">'. HTMLHelper::_('content.prepare', PhocaParticlesHelper::completeValueContent($v->item_content, $p['item_content_animation'])) . '</div>';
                    }

                    if (($v->button_title ?? '') !== '') {
                        $buttonLink = $v->button_link ?? '';
                        $buttonAttr = $v->button_attributes ?? '';
                        echo '<div class="phModParticlesButtonBox"><a class="' . $p['button_css'] . ' phModParticlesButton" href="' . htmlspecialchars($buttonLink) . '" ' . $buttonAttr . '>' . $v->button_title . '</a></div>';
                    }

                echo '</div>'; // End Back

            echo '</div>'; // End Inner

        echo '</div>'; // End Container
    }
}

echo '</div>'; // End Items wrapper

echo $p['main_bottom_code'] ?? '';
echo ($p['description_bottom'] != '') ? '<div class="phModParticlesDescBottom">'.HTMLHelper::_('content.prepare', $p['description_bottom']).'</div>' : '';

echo '</div>';
