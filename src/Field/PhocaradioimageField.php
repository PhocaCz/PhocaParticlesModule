<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2009 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */



namespace Joomla\Module\PhocaParticles\Site\Field;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesImport;
use Joomla\Registry\Registry;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesTypesHelper;




// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Form Field class for the Joomla Platform.
 * Provides radio button inputs
 *
 * @link   https://html.spec.whatwg.org/multipage/input.html#radio-button-state-(type=radio)
 * @since  1.7.0
 */
class PhocaradioimageField extends ListField
{
    /**
     * The form field type.
     *
     * @var    string
     * @since  1.7.0
     */


    protected $type = 'Phocaradioimage';


    /**
     * Name of the layout being used to render the field
     *
     * @var    string
     * @since  3.5
     */
    protected $layout = 'field.phocaradioimage';


    /** "type" is the first field of the form: an import replaces the params here, see PhocaParticlesImport */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        if ($input !== null && $this->form !== null) {
            $value = PhocaParticlesImport::apply($input, $this->form) ?? $value;
        }

        return parent::filter($value, $group, $input);
    }

    /** Stops the save when the import field holds something that cannot be imported */
    public function validate($value, $group = null, ?Registry $input = null)
    {
        $error = $input !== null ? PhocaParticlesImport::check($input) : '';

        return $error !== '' ? new \UnexpectedValueException(Text::_($error)) : parent::validate($value, $group, $input);
    }

    /** Type names come from PhocaParticlesTypesHelper, not from the XML */
    protected function getOptions()
    {
        $options = array();
        foreach (PhocaParticlesTypesHelper::getTypes() as $value => $type) {
            $options[] = HTMLHelper::_('select.option', $value, Text::_($type['label']));
        }

        return $options;
    }

    protected function getLayoutPaths()
    {

        // modules/mod_phocaparticles/layouts/field/phocaradioimage.php
        $paths   = parent::getLayoutPaths();
        $paths[] = JPATH_SITE . '/modules/mod_phocaparticles/layouts';

        return $paths;
    }

    /**
     * Method to get the data to be passed to the layout for rendering.
     *
     * @return  array
     *
     * @since   3.5
     */
    protected function getLayoutData()
    {
        $data = parent::getLayoutData();




        $extraData = array(
            'options' => $this->getOptions(),
            'value'   => (string) $this->value,
        );

        return array_merge($data, $extraData);
    }
}
