<?php
/**
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */

namespace Joomla\Module\PhocaParticles\Site\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Module\PhocaParticles\Site\Helper\PhocaParticlesImport;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Export: the content of #__modules.params of this module, unchanged. Read only, no script. */
class PhocaexportField extends FormField
{
    protected $type = 'Phocaexport';

    protected function getLabel()
    {
        return '';
    }

    protected function getInput()
    {
        $e = function ($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); };
        $t = function ($key) use ($e) { return $e(Text::_('MOD_PHOCAPARTICLES_EXPORT_' . $key)); };

        return $this->getExport($e, $t) . $this->getImport($e);
    }

    /** Textarea outside params (jform[ph_import]): it is applied on Save and never stored */
    private function getImport(callable $e): string
    {
        $t = function ($key) use ($e) { return $e(Text::_('MOD_PHOCAPARTICLES_IMPORT_' . $key)); };
        if (!PhocaParticlesImport::isEnabled()) {
            return '';
        }
        if (!PhocaParticlesImport::isAllowed()) {
            return '<hr class="my-4"><h4>' . $t('TITLE') . '</h4><div class="alert alert-info">' . $t('SUPERUSER_ONLY') . '</div>';
        }
        // after a refused save the text is offered again
        $data = Factory::getApplication()->getUserState('com_modules.edit.module.data');
        $text = \is_array($data) ? (string) ($data['ph_import'] ?? '') : '';

        $html = '<hr class="my-4"><h4>' . $t('TITLE') . '</h4><div class="alert alert-warning"><strong>' . $t('WARNING') . '</strong><ul class="mb-0">';
        $notes = ['REPLACES', 'ALLOW_JS', 'CLEANING', 'INVALID_NOTE', 'TRUST', 'FILES'];
        if (PhocaParticlesImport::isSuperUserOnly()) {
            array_unshift($notes, 'SUPERUSER_ONLY');
        }
        foreach ($notes as $key) {
            $html .= '<li>' . $t($key) . '</li>';
        }

        return $html . '</ul></div><textarea class="form-control font-monospace" name="jform[ph_import]" id="jform_ph_import" rows="10" spellcheck="false" autocomplete="off" aria-label="'
            . $t('LABEL') . '" placeholder="{&quot;type&quot;:&quot;...&quot;}">' . $e($text) . '</textarea>';
    }

    private function getExport(callable $e, callable $t): string
    {
        $id     = (int) $this->form->getValue('id');
        $params = $id > 0 ? $this->getSavedParams($id) : '';
        if ($params === '') {
            return '<div class="alert alert-info">' . $t('SAVE_FIRST') . '</div>';
        }

        $data = json_decode($params, true);
        $type = preg_replace('/[^a-z_]/', '', (string) ($data['type'] ?? 'module'));

        // no name attribute: nothing here is sent back with the form
        return '<p>' . $t('DESC') . '</p>'
            . '<textarea class="form-control font-monospace ph-export-data" rows="14" readonly aria-label="' . $t('LABEL') . '">' . $e($params) . '</textarea>'
            . '<div class="ph-export-actions d-flex gap-2 mt-3"><a class="btn btn-primary" download="phoca-particles-' . $type . '-' . $id . '.json" href="data:application/json;charset=utf-8,' . rawurlencode($params) . '">'
            . '<span class="fa fa-download" aria-hidden="true"></span>' . $t('DOWNLOAD') . '</a>'
            . '<button type="button" class="btn btn-secondary ph-copy" data-done="' . $t('COPIED') . '" data-failed="' . $t('COPY_FAILED') . '">'
            . '<span class="fa fa-copy" aria-hidden="true"></span><span class="ph-copy-label" aria-live="polite">' . $t('COPY') . '</span></button></div>';
    }

    private function getSavedParams(int $id): string
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $module = 'mod_phocaparticles';
        $query  = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('module') . ' = :module')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':module', $module);

        return (string) $db->setQuery($query)->loadResult();
    }
}
