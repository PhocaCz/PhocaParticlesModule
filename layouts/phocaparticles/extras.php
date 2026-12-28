<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

defined('_JEXEC') or die();

use Joomla\CMS\HTML\HTMLHelper;

/** @var array $displayData */

$p = $displayData['params'];

if ($displayData['part'] === 'list') {
    $out   = '';
    $class = 'phModParticlesList';
    foreach ((array)($p['main_list'] ?? []) as $row) {
        $row   = (object)$row;
        $title = trim((string)($row->list_title ?? ''));
        $text  = trim((string)($row->list_text ?? ''));
        $icon  = trim((string)($row->list_icon_class ?? ''));
        if ($title === '' && $text === '') {
            continue;
        }
        if ($title !== '' && $text !== '') {
            $class = 'phModParticlesList phModParticlesListColumn';
        }
        $out .= '<li>';
        $out .= '<i class="phModParticlesListIcon ' . htmlspecialchars($icon !== '' ? $icon : 'phModParticlesListCheck') . '" aria-hidden="true"></i>';
        $out .= '<span>';
        $out .= $title !== '' ? '<strong class="phModParticlesListTitle">' . htmlspecialchars($title) . '</strong> ' : '';
        $out .= $text !== '' ? '<span class="phModParticlesListText">' . htmlspecialchars($text) . '</span>' : '';
        $out .= '</span></li>';
    }
    echo $out !== '' ? '<ul class="' . $class . '">' . $out . '</ul>' : '';
} else if (trim((string)($p['main_suffix'] ?? '')) !== '') {
    echo '<div class="phModParticlesSuffix">' . HTMLHelper::_('content.prepare', $p['main_suffix']) . '</div>';
}
