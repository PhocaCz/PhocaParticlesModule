<?php
/**
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */

namespace Joomla\Module\PhocaParticles\Site\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\RadioField;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** "Allow JavaScript": only a Super User can turn it on. Others can keep it as saved or turn it off. */
class PhocaallowjsField extends RadioField
{
    protected $type = 'Phocaallowjs';

    public function filter($value, $group = null, ?Registry $input = null)
    {
        $value = (int) parent::filter($value, $group, $input);
        if ($value !== 1) {
            return 0;
        }
        $app  = Factory::getApplication();
        $user = $app->getIdentity();
        // already on in this module: saving by another user does not change it
        if (($user !== null && $user->authorise('core.admin')) || $this->isSavedOn($input !== null ? (int) $input->get('id') : 0)) {
            return 1;
        }
        $app->enqueueMessage(Text::_('MOD_PHOCAPARTICLES_ALLOW_JS_SUPERUSER_ONLY'), 'warning');

        return 0;
    }

    private function isSavedOn(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $module = 'mod_phocaparticles';
        $query  = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('module') . ' = :module')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':module', $module);
        $params = new Registry((string) $db->setQuery($query)->loadResult());

        return (int) $params->get('allow_js', 0) === 1;
    }
}
