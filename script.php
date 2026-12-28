<?php
/**
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */

defined('_JEXEC') or die;

use Joomla\Filesystem\Folder;

class mod_phocaparticlesInstallerScript
{
    /** Joomla does not remove files an update no longer ships: delete the folder of the old structure. */
    public function postflight($type, $parent)
    {
        $folder = JPATH_SITE . '/modules/mod_phocaparticles/models';

        if (is_dir($folder)) {
            Folder::delete($folder);
        }

        return true;
    }
}
