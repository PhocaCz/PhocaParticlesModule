<?php

/**
 * @package     Joomla.Site
 * @subpackage  Layout
 *
 * @copyright   (C) 2018 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   string   $autocomplete    Autocomplete attribute for the field.
 * @var   boolean  $autofocus       Is autofocus enabled?
 * @var   string   $class           Classes for the input.
 * @var   string   $description     Description of the field.
 * @var   boolean  $disabled        Is this field disabled?
 * @var   string   $group           Group the field belongs to. <fields> section in form XML.
 * @var   boolean  $hidden          Is this field hidden in the form?
 * @var   string   $hint            Placeholder for the field.
 * @var   string   $id              DOM id of the field.
 * @var   string   $label           Label of the field.
 * @var   string   $labelclass      Classes to apply to the label.
 * @var   boolean  $multiple        Does this field support multiple values?
 * @var   string   $name            Name of the input field.
 * @var   string   $onchange        Onchange attribute for the field.
 * @var   string   $onclick         Onclick attribute for the field.
 * @var   string   $pattern         Pattern (Reg Ex) of value of the form field.
 * @var   boolean  $readonly        Is this field read only?
 * @var   boolean  $repeat          Allows extensions to duplicate elements.
 * @var   boolean  $required        Is this field required?
 * @var   integer  $size            Size attribute of the input.
 * @var   boolean  $spellcheck      Spellcheck state for the form field.
 * @var   string   $validate        Validation rules to apply.
 * @var   string   $value           Value attribute of the field.
 * @var   array    $options         Options available for this field.
 * @var   string   $dataAttribute   Miscellaneous data attributes preprocessed for HTML output
 * @var   array    $dataAttributes  Miscellaneous data attributes for eg, data-*.
 */

$alt         = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
$isBtnGroup  = strpos(trim($class), 'btn-group') !== false;
$isBtnYesNo  = strpos(trim($class), 'btn-group-yesno') !== false;
$classToggle = $isBtnGroup ? 'btn-check' : 'form-check-input';
$btnClass    = $isBtnGroup ? 'btn btn-outline-secondary' : 'form-check-label';
$blockStart  = $isBtnGroup ? '' : '<div class="form-check">';
$blockEnd    = $isBtnGroup ? '' : '</div>';

// Add the attributes of the fieldset in an array
$containerClass = trim($class . ' radio' . ($readonly || $disabled ? ' disabled' : '') . ($readonly ? ' readonly' : ''));

$attribs = ['id="' . $id . '"'];

if (!empty($disabled)) {
    $attribs[] = 'disabled';
}

if (!empty($autofocus)) {
    $attribs[] = 'autofocus';
}

if ($readonly || $disabled) {
    $attribs[] = 'style="pointer-events: none"';
}

if ($dataAttribute) {
    $attribs[] = $dataAttribute;
}

$imagePath = JPATH_SITE . '/media/mod_phocaparticles/images';

$wa = Factory::getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('mod_phocaparticles.admin', 'media/mod_phocaparticles/css/admin.css', array('version' => 'auto'));

$wa->registerAndUseScript('mod_phocaparticles.adminjs', 'media/mod_phocaparticles/js/admin.js', array('version' => 'auto'), array('defer' => true), array('core'));

$types = \Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesTypesHelper::getTypes();
Factory::getDocument()->addScriptOptions('mod_phocaparticles.types', $types);
foreach (array('SEARCH', 'NOMATCH', 'USES', 'MAIN', 'ITEMS', 'NOITEMS', 'MARK', 'UNUSED', 'FILLED_UNUSED', 'EXAMPLE', 'TOAST_FILLED', 'TOAST_NOTHING', 'CLOSE', 'ACTIVE', 'COLLAPSE', 'EXPAND', 'DUPLICATE', 'ITEM', 'PICK_ICON', 'LAYOUT') as $key) {
    Text::script('MOD_PHOCAPARTICLES_UI_' . $key);
}

// Types grouped by category, in the order of the registry
$order = array_values(array_unique(array_column($types, 'category')));
$grouped = $options;
usort($grouped, function ($x, $y) use ($types, $order) {
    return array_search($types[$x->value]['category'], $order) <=> array_search($types[$y->value]['category'], $order);
});
foreach ($grouped as $option) {
    $option->phcategory = $types[$option->value]['category'];
}

// Initialize Bootstrap tooltips
HTMLHelper::_('bootstrap.tooltip', '.ph-info-tooltip', ['html' => true, 'sanitize' => false]);

?>
<fieldset <?php echo implode(' ', $attribs); ?>>
    <legend class="visually-hidden">
        <?php echo $label; ?>
    </legend>
    <div class="<?php echo $containerClass; ?> ph-image-label-box">
        <?php $lastCategory = ''; ?>
        <?php foreach ($grouped as $i => $option) : ?>
            <?php if (!empty($option->phcategory) && $option->phcategory !== $lastCategory) : ?>
                <?php $lastCategory = $option->phcategory; ?>
                <div class="ph-type-category"><?php echo Text::_('MOD_PHOCAPARTICLES_CAT_' . $lastCategory); ?></div>
            <?php endif; ?>
            <?php echo $blockStart; ?>
                <?php
                $disabled = !empty($option->disable) ? 'disabled' : '';
                $style    = $disabled ? ' style="pointer-events: none"' : '';

                // Initialize some option attributes.
                if ($isBtnYesNo) {
                    // Set the button classes for the yes/no group
                    switch ($option->value) {
                        case '0':
                            $btnClass = 'btn btn-outline-danger';
                            break;
                        case '1':
                            $btnClass = 'btn btn-outline-success';
                            break;
                        default:
                            $btnClass = 'btn btn-outline-secondary';
                            break;
                    }
                }

                $optionClass = !empty($option->class) ? $option->class : $btnClass;
                $optionClass = trim($optionClass . ' ' . $disabled);
                $checked     = ((string) $option->value === $value) ? 'checked="checked"' : '';
                $selectedClass = ((string) $option->value === $value) ? ' ph-selected' : '';

                // Initialize some JavaScript option attributes.
                $onclick    = !empty($option->onclick) ? 'onclick="' . $option->onclick . '"' : '';
                $onchange   = !empty($option->onchange) ? 'onchange="' . $option->onchange . '"' : '';
                $oid        = $id . $i;
                $ovalue     = htmlspecialchars($option->value, ENT_COMPAT, 'UTF-8');
                $attributes = array_filter(array($checked, $disabled, ltrim($style), $onchange, $onclick));

                // Info tooltip
                $infoKey = 'MOD_PHOCAPARTICLES_INFO_' . strtoupper($option->value);
                $infoText = Text::_($infoKey);
                $hasInfo = ($infoText !== $infoKey);

                if ($hasInfo) {
                    $infoHeader = Text::_('MOD_PHOCAPARTICLES_INFO_HEADER');
                    if ($infoHeader !== 'MOD_PHOCAPARTICLES_INFO_HEADER') {
                        $infoText = $infoHeader . $infoText;
                    }
                }
                ?>
                <?php if ($required) : ?>
                    <?php $attributes[] = 'required'; ?>
                <?php endif; ?>
                <div class="ph-image-label-box-item<?php echo $selectedClass; ?>" data-search="<?php echo htmlspecialchars(strtolower($option->text . ' ' . str_replace('_', ' ', $option->value) . ' ' . $types[$option->value]['keywords'])); ?>">
                    <?php if ($hasInfo) : ?>
                    <span class="ph-info-tooltip" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-html="true" title="<?php echo htmlspecialchars($infoText); ?>">ℹ</span>
                    <?php endif; ?>
                    <label for="<?php echo $oid; ?>" class="<?php echo trim($optionClass); ?>"<?php echo $style; ?>>
                        <input class="<?php echo $classToggle; ?>" type="radio" id="<?php echo $oid; ?>" name="<?php echo $name; ?>" value="<?php echo $ovalue; ?>" <?php echo implode(' ', $attributes); ?>>
                        <?php
                        // Check if image exists
                        $imgSrc = Uri::root() . 'media/mod_phocaparticles/images/' . $ovalue .'.webp';
                        // Add some error handling or fallback if needed? For now just render.
                        echo '<img src="' . $imgSrc . '" alt="" loading="lazy" />';
                        echo '<br>'.$option->text;
                        ?>
                    </label>
                </div>
            <?php echo $blockEnd; ?>
        <?php endforeach; ?>
    </div>
</fieldset>
