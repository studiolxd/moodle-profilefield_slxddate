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
 * Date (day/month/year) profile field.
 *
 * Three independent selectors with an empty first option, so an optional
 * date can be left blank without the "Enable" checkbox of the core field.
 * The value is stored as a plain 'YYYY-MM-DD' string (no timestamp, so it
 * never shifts with time zones).
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile_field_slxddate extends profile_field_base {
    /**
     * First and last selectable years.
     *
     * @return int[] [startyear, endyear]
     */
    protected function get_year_range(): array {
        $start = (int) ($this->field->param1 ?? 1920);
        $end = (int) date('Y') + (int) ($this->field->param2 ?? 0);
        return [$start, max($start, $end)];
    }

    /**
     * Splits a stored 'YYYY-MM-DD' value.
     *
     * @param mixed $value
     * @return array|null ['day' => int, 'month' => int, 'year' => int] or null
     */
    protected static function parse(mixed $value): ?array {
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }
        return ['day' => (int) $m[3], 'month' => (int) $m[2], 'year' => (int) $m[1]];
    }

    /**
     * Exact age in whole years of a birth date on a given day (server time zone).
     *
     * A person born on day D of month M turns N on that day's anniversary.
     *
     * @param array $birth ['day' => int, 'month' => int, 'year' => int]
     * @param int $time Timestamp of the day to compute the age on
     * @return int
     */
    protected static function age_on(array $birth, int $time): int {
        $today = getdate($time);
        $age = $today['year'] - $birth['year'];
        if ($today['mon'] < $birth['month'] || ($today['mon'] == $birth['month'] && $today['mday'] < $birth['day'])) {
            $age--;
        }
        return $age;
    }

    /**
     * Normalises a submitted value (array from the form or 'YYYY-MM-DD' string).
     *
     * @param mixed $value
     * @return array ['day' => int, 'month' => int, 'year' => int], zeros when not set
     */
    protected static function to_parts(mixed $value): array {
        if (is_array($value)) {
            return [
                'day' => (int) ($value['day'] ?? 0),
                'month' => (int) ($value['month'] ?? 0),
                'year' => (int) ($value['year'] ?? 0),
            ];
        }
        return self::parse($value) ?? ['day' => 0, 'month' => 0, 'year' => 0];
    }

    /**
     * Adds the three selectors to the form.
     *
     * @param MoodleQuickForm $mform
     */
    public function edit_field_add($mform) {
        [$start, $end] = $this->get_year_range();

        $days = ['' => get_string('day', 'profilefield_slxddate')];
        for ($d = 1; $d <= 31; $d++) {
            $days[$d] = $d;
        }

        $months = ['' => get_string('month', 'profilefield_slxddate')];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = core_text::strtotitle(userdate(gmmktime(12, 0, 0, $m, 1, 2000), '%B', 'UTC'));
        }

        $years = ['' => get_string('year', 'profilefield_slxddate')];
        $range = empty($this->field->param3) ? range($end, $start) : range($start, $end);
        foreach ($range as $y) {
            $years[$y] = $y;
        }

        $name = format_string($this->field->name);
        $elements = [
            $mform->createElement('select', 'day', get_string('day', 'profilefield_slxddate'), $days),
            $mform->createElement('select', 'month', get_string('month', 'profilefield_slxddate'), $months),
            $mform->createElement('select', 'year', get_string('year', 'profilefield_slxddate'), $years),
        ];
        $mform->addGroup($elements, $this->inputname, $name, ' ', true);
        $mform->setType($this->inputname, PARAM_INT);
    }

    /**
     * No default date: the field starts empty.
     *
     * @param MoodleQuickForm $mform
     */
    public function edit_field_set_default($mform) {
    }

    /**
     * Required check is done in edit_validate_field() (a client rule does not work on groups).
     *
     * @param MoodleQuickForm $mform
     */
    public function edit_field_set_required($mform) {
    }

    /**
     * Freezes the selectors when the field is locked.
     *
     * @param MoodleQuickForm $mform
     */
    public function edit_field_set_locked($mform) {
        if (!$mform->elementExists($this->inputname)) {
            return;
        }
        if ($this->is_locked() && !has_capability('moodle/user:update', context_system::instance())) {
            $mform->hardFreeze($this->inputname);
            $mform->setConstant($this->inputname, self::to_parts($this->data));
        }
    }

    /**
     * Loads the stored value into the selectors.
     *
     * @param stdClass $user
     */
    public function edit_load_user_data($user) {
        if ($parts = self::parse($this->data)) {
            $user->{$this->inputname} = $parts;
        }
    }

    /**
     * Validates the selected date.
     *
     * @param stdClass $usernew
     * @return array
     */
    public function edit_validate_field($usernew) {
        $errors = parent::edit_validate_field($usernew);
        if (!property_exists($usernew, $this->inputname)) {
            return $errors;
        }

        $p = self::to_parts($usernew->{$this->inputname});
        $filled = count(array_filter($p));

        if ($filled === 0) {
            if ($this->is_required()) {
                $errors[$this->inputname] = get_string('required');
            }
            return $errors;
        }
        if ($filled < 3) {
            $errors[$this->inputname] = get_string('incompletedate', 'profilefield_slxddate');
            return $errors;
        }
        if ($error = $this->validate_date($p)) {
            $errors[$this->inputname] = $error;
        }
        return $errors;
    }

    /**
     * Checks a complete date against the calendar, the year range and the minimum age.
     *
     * @param array $p ['day' => int, 'month' => int, 'year' => int]
     * @return string|null Error message, or null when the date is valid
     */
    protected function validate_date(array $p): ?string {
        [$start, $end] = $this->get_year_range();
        if (!checkdate($p['month'], $p['day'], $p['year']) || $p['year'] < $start || $p['year'] > $end) {
            return get_string('invaliddate', 'profilefield_slxddate');
        }
        $minage = (int) ($this->field->param4 ?? 0);
        if ($minage > 0 && self::age_on($p, time()) < $minage) {
            return get_string('minage', 'profilefield_slxddate', $minage);
        }
        return null;
    }

    /**
     * Converts the submitted value to 'YYYY-MM-DD' (or '' when empty or invalid).
     *
     * @param mixed $data
     * @param stdClass $datarecord
     * @return string
     */
    public function edit_save_data_preprocess($data, $datarecord) {
        $p = self::to_parts($data);
        if (!checkdate($p['month'], $p['day'], $p['year'])) {
            return '';
        }
        return sprintf('%04d-%02d-%02d', $p['year'], $p['month'], $p['day']);
    }

    /**
     * Shows the date using the site's short date format.
     *
     * @return string
     */
    public function display_data() {
        $p = self::parse($this->data);
        if (!$p) {
            return get_string('notset', 'profilefield_slxddate');
        }
        $timestamp = make_timestamp($p['year'], $p['month'], $p['day'], 12, 0, 0, 'UTC');
        return userdate($timestamp, get_string('strftimedate', 'langconfig'), 'UTC');
    }

    /**
     * The field is empty when no complete date is stored.
     *
     * @return bool
     */
    public function is_empty() {
        return self::parse($this->data) === null;
    }

    /**
     * Parameter type used when the value comes from web services or uploads.
     *
     * @return array
     */
    public function get_field_properties() {
        return [PARAM_RAW_TRIMMED, NULL_NOT_ALLOWED];
    }
}
