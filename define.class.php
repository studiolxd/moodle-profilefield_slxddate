<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Definition form settings for the Date (day/month/year) profile field.
 *
 * Settings:
 *  - param1: first year shown (absolute, e.g. 1920).
 *  - param2: last year shown, relative to the current year (e.g. -14, 0 or 5).
 *  - param3: year order (0 = newest first, 1 = oldest first).
 *  - param4: minimum age in years (0 = no minimum).
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile_define_slxddate extends profile_define_base {

    /**
     * Adds the settings specific to this field type.
     *
     * @param MoodleQuickForm $form
     */
    public function define_form_specific($form) {
        $form->addElement('text', 'param1', get_string('startyear', 'profilefield_slxddate'), ['size' => 6]);
        $form->setType('param1', PARAM_INT);
        $form->setDefault('param1', 1920);
        $form->addRule('param1', null, 'required', null, 'client');

        $form->addElement('text', 'param2', get_string('endyearoffset', 'profilefield_slxddate'), ['size' => 6]);
        $form->setType('param2', PARAM_INT);
        $form->setDefault('param2', 0);
        $form->addHelpButton('param2', 'endyearoffset', 'profilefield_slxddate');

        $form->addElement('text', 'param4', get_string('minimumage', 'profilefield_slxddate'), ['size' => 6]);
        $form->setType('param4', PARAM_INT);
        $form->setDefault('param4', 0);
        $form->addHelpButton('param4', 'minimumage', 'profilefield_slxddate');

        $form->addElement('select', 'param3', get_string('yearorder', 'profilefield_slxddate'), [
            0 => get_string('yearorderdesc', 'profilefield_slxddate'),
            1 => get_string('yearorderasc', 'profilefield_slxddate'),
        ]);
        $form->setType('param3', PARAM_INT);

        $form->addElement('hidden', 'defaultdata', '');
        $form->setType('defaultdata', PARAM_TEXT);
    }

    /**
     * Validates the settings specific to this field type.
     *
     * @param stdClass|array $data
     * @param array $files
     * @return array
     */
    public function define_validate_specific($data, $files) {
        $data = (object) $data;
        $errors = [];
        $endyear = (int) date('Y') + (int) $data->param2;
        if ((int) $data->param1 < 1800 || (int) $data->param1 > $endyear) {
            $errors['param1'] = get_string('invalidyearrange', 'profilefield_slxddate');
        }
        $minage = $data->param4 ?? 0;
        if ($minage === '' || !preg_match('/^\d+$/', (string) $minage) || (int) $minage > 120) {
            $errors['param4'] = get_string('invalidminimumage', 'profilefield_slxddate');
        }
        return $errors;
    }
}
