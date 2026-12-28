<?php
/**
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */

namespace Joomla\Module\PhocaParticles\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Import of module params from JSON, part of the normal module Save (token and permissions checked by Joomla).
 *
 * apply() runs in the filter of the "type" field, the first field of the form. It replaces the submitted params
 * in the shared $input, so every following field runs its usual Joomla filter on the imported value.
 * This relies on internal behaviour of Form::filter(), therefore check() verifies that it happened.
 * See docs/DEVELOPERS.md.
 */
class PhocaParticlesImport
{
    /** Set to false to switch the import off completely (export keeps working) */
    private const ENABLED = true;

    /** Set to false to allow the import to everybody who may edit the module */
    private const SUPERUSER_ONLY = true;

    private const MAX_BYTES = 1048576;
    private const MAX_ROWS = 200;

    /** Security settings are never imported: the value of the target module stays */
    private const NEVER = ['allow_js'];

    /** Form fields that hold no value */
    private const NO_VALUE = ['phocahead', 'phocaexport'];

    /** Joomla prints these wrapper settings as tag names */
    private const TAGS = ['module_tag' => 'div', 'header_tag' => 'h3'];

    private const ALLOWED_TAGS = ['div', 'section', 'aside', 'nav', 'article', 'header', 'footer', 'main', 'p', 'span', 'address', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private static $error = '';

    /**
     * Form values which the import has replaced: parameter name => value submitted by the form (before the import).
     * Empty when the JSON changes no plain value. Used only by check().
     */
    private static $replaced = [];

    public static function isEnabled(): bool
    {
        return self::ENABLED;
    }

    public static function isSuperUserOnly(): bool
    {
        return self::SUPERUSER_ONLY;
    }

    /** May the current user import? */
    public static function isAllowed(): bool
    {
        if (!self::ENABLED) {
            return false;
        }
        if (!self::SUPERUSER_ONLY) {
            return true;
        }
        $user = Factory::getApplication()->getIdentity();

        return $user !== null && (bool) $user->authorise('core.admin');
    }

    /** @return string|null the imported type, or null when there is nothing to import */
    public static function apply(Registry $input, Form $form): ?string
    {
        self::$error    = '';
        self::$replaced = [];

        $json = trim((string) $input->get('ph_import', ''));
        if ($json === '') {
            return null;
        }

        // checked here on the server: hiding the textarea alone would not stop a forged request
        if (!self::isAllowed()) {
            self::$error = self::ENABLED ? 'MOD_PHOCAPARTICLES_IMPORT_SUPERUSER_ONLY' : 'MOD_PHOCAPARTICLES_IMPORT_DISABLED';

            return null;
        }

        $data  = \strlen($json) <= self::MAX_BYTES ? json_decode($json, true, 8) : null;
        $types = PhocaParticlesTypesHelper::getTypes();
        if (!\is_array($data) || !\is_string($data['type'] ?? null) || !isset($types[$data['type']]) || !self::isValid($data)) {
            self::$error = 'MOD_PHOCAPARTICLES_IMPORT_INVALID';

            return null;
        }

        $new     = [];
        $known   = [];
        $cleaned = [];

        foreach ($form->getGroup('params') as $field) {
            $name = $field->fieldname;
            if (\in_array(strtolower((string) $field->getAttribute('type')), self::NO_VALUE, true)) {
                continue;
            }
            $known[$name] = true;
            if (\in_array($name, self::NEVER, true)) {
                continue;
            }
            // a complete replacement: what the JSON lacks gets the default of the field
            $default = \in_array($name, ['items', 'main_list'], true) ? [] : (string) $field->getAttribute('default', '');
            $value   = \array_key_exists($name, $data) ? $data[$name] : $default;
            // imported content is always cleaned, also when the target module allows JavaScript
            $safe = PhocaParticlesSecurity::cleanImport($name, $value);
            if (\is_string($safe)) {
                if (isset(self::TAGS[$name]) && $safe !== '' && !\in_array(strtolower($safe), self::ALLOWED_TAGS, true)) {
                    $safe = self::TAGS[$name];
                }
                if ($name === 'layout' && $safe !== '' && !preg_match('/^(_|[\w\-]+)?:?[\w\-]+$/', $safe)) {
                    $safe = '_:default';
                }
            }
            if ($safe !== $value) {
                $cleaned[] = $name;
            }
            $new[$name] = $safe;
        }

        // Must run BEFORE $input is overwritten below. Keeps the OLD value of every parameter the import changes,
        // so that check() can tell whether Joomla really took over the new values.
        foreach ($new as $name => $imported) {
            // "type" is returned by this method, not read from $input by its own filter
            if ($name === 'type') {
                continue;
            }
            $old = $input->get('params.' . $name);
            // only plain values can be compared; subforms (arrays) and fields not submitted are skipped
            if (!\is_scalar($imported) || !\is_scalar($old)) {
                continue;
            }
            // an unchanged value would prove nothing
            if ((string) $imported !== (string) $old) {
                self::$replaced[$name] = (string) $old;
            }
        }
        foreach ($new as $name => $value) {
            $input->set('params.' . $name, $value);
        }

        $app    = Factory::getApplication();
        $unused = array_diff(array_keys($data), array_keys($known), self::NEVER);
        $app->enqueueMessage(Text::_('MOD_PHOCAPARTICLES_IMPORT_APPLIED'), 'info');
        if ($unused) {
            $app->enqueueMessage(Text::sprintf('MOD_PHOCAPARTICLES_IMPORT_UNKNOWN', htmlspecialchars(implode(', ', \array_slice($unused, 0, 20)), ENT_QUOTES, 'UTF-8')), 'warning');
        }
        if ($cleaned) {
            $app->enqueueMessage(Text::sprintf('MOD_PHOCAPARTICLES_IMPORT_CLEANED', implode(', ', $cleaned)), 'warning');
        }

        return $data['type'];
    }

    /**
     * Called after filtering: returns an error message key that must stop the save, or an empty string.
     * If ALL replaced parameters still hold their old values, the import had no effect.
     */
    public static function check(Registry $filtered): string
    {
        if (self::$error !== '' || !self::$replaced) {
            return self::$error;
        }
        foreach (self::$replaced as $name => $old) {
            $value = $filtered->get('params.' . $name);
            if (!\is_scalar($value) || (string) $value !== $old) {
                return '';
            }
        }

        return 'MOD_PHOCAPARTICLES_IMPORT_NOT_APPLIED';
    }

    /** Only plain values, and lists of rows with plain values for the two subforms */
    private static function isValid(array $data): bool
    {
        foreach ($data as $name => $value) {
            if (\in_array($name, ['items', 'main_list'], true)) {
                if ($value === '') {
                    continue;
                }
                if (!\is_array($value) || \count($value) > self::MAX_ROWS) {
                    return false;
                }
                foreach ($value as $row) {
                    if (!\is_array($row) || array_filter($row, 'is_array')) {
                        return false;
                    }
                }
            } elseif ($value !== null && !\is_scalar($value)) {
                return false;
            }
        }

        return true;
    }
}
