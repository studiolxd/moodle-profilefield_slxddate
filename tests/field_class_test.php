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

namespace profilefield_slxddate;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use profile_field_slxddate;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/user/profile/field/slxddate/field.class.php');

#[CoversClass(profile_field_slxddate::class)]
/**
 * Unit tests for the Date (day/month/year) profile field.
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \profile_field_slxddate
 */
final class field_class_test extends \advanced_testcase {
    /** @var int Sort order of the next field created by {@see create_field()}. */
    protected int $sortorder = 0;

    /**
     * Creates a date profile field.
     *
     * @param array $settings Field settings overriding the defaults.
     * @return \stdClass The user_info_field record.
     */
    protected function create_field(array $settings = []): \stdClass {
        global $DB;
        $generator = $this->getDataGenerator();
        // Explicit sort orders: the generator's MAX(sortorder) on empty tables triggers PHP 8.5 deprecations in core.
        $categoryid = $DB->get_field('user_info_category', 'id', ['name' => 'Testing'])
            ?: $generator->create_custom_profile_field_category(['name' => 'Testing', 'sortorder' => 1])->id;
        return $generator->create_custom_profile_field($settings + [
            'datatype' => 'slxddate',
            'shortname' => 'birthdate',
            'name' => 'Date of birth',
            'categoryid' => $categoryid,
            'sortorder' => ++$this->sortorder,
            'param1' => 1900,
            'param2' => 0,
            'param3' => 0,
            'param4' => 0,
        ]);
    }

    /**
     * Builds a user object with a submitted value for the field, as the profile form does.
     *
     * @param profile_field_slxddate $field
     * @param mixed $value
     * @return \stdClass
     */
    protected function submission(profile_field_slxddate $field, mixed $value): \stdClass {
        return (object) ['id' => $field->userid, $field->inputname => $value];
    }

    /**
     * Saving from the form stores a 'YYYY-MM-DD' string and loading it fills the three selectors.
     */
    public function test_save_and_load(): void {
        global $DB;
        $this->resetAfterTest();
        $fieldrecord = $this->create_field();
        $user = $this->getDataGenerator()->create_user();

        $field = new profile_field_slxddate($fieldrecord->id, $user->id);
        $field->edit_save_data($this->submission($field, ['day' => 5, 'month' => 3, 'year' => 1990]));

        $stored = $DB->get_field('user_info_data', 'data', ['userid' => $user->id, 'fieldid' => $fieldrecord->id]);
        $this->assertSame('1990-03-05', $stored);
        $this->assertSame('1990-03-05', profile_user_record($user->id)->birthdate);

        $field = new profile_field_slxddate($fieldrecord->id, $user->id);
        $this->assertFalse($field->is_empty());
        $loaded = (object) [];
        $field->edit_load_user_data($loaded);
        $this->assertSame(['day' => 5, 'month' => 3, 'year' => 1990], $loaded->{$field->inputname});
    }

    /**
     * Data provider for {@see test_edit_save_data_preprocess}.
     *
     * @return array
     */
    public static function preprocess_provider(): array {
        return [
            'complete date' => [['day' => '29', 'month' => '2', 'year' => '2024'], '2024-02-29'],
            'impossible date' => [['day' => 30, 'month' => 2, 'year' => 2024], ''],
            'not a leap year' => [['day' => 29, 'month' => 2, 'year' => 2023], ''],
            'all empty' => [['day' => '', 'month' => '', 'year' => ''], ''],
            'partial' => [['day' => 1, 'month' => '', 'year' => 2000], ''],
            'string value' => ['2001-12-31', '2001-12-31'],
            'malformed string' => ['31/12/2001', ''],
            'null' => [null, ''],
        ];
    }

    /**
     * Submitted values are normalised to 'YYYY-MM-DD' or to an empty string.
     *
     * @dataProvider preprocess_provider
     * @param mixed $value Submitted value.
     * @param string $expected Value to store.
     */
    #[DataProvider('preprocess_provider')]
    public function test_edit_save_data_preprocess(mixed $value, string $expected): void {
        $field = new profile_field_slxddate();
        $this->assertSame($expected, $field->edit_save_data_preprocess($value, new \stdClass()));
    }

    /**
     * Display uses the site date format, and an empty value shows "Not set".
     */
    public function test_display_data_and_is_empty(): void {
        $this->resetAfterTest();
        $field = new profile_field_slxddate();

        $field->data = '1990-03-05';
        $this->assertFalse($field->is_empty());
        $expected = userdate(make_timestamp(1990, 3, 5, 12, 0, 0, 'UTC'), get_string('strftimedate', 'langconfig'), 'UTC');
        $this->assertSame($expected, $field->display_data());
        $this->assertStringContainsString('1990', $field->display_data());

        foreach (['', null, 'not a date'] as $empty) {
            $field->data = $empty;
            $this->assertTrue($field->is_empty());
            $this->assertSame(get_string('notset', 'profilefield_slxddate'), $field->display_data());
        }
    }

    /**
     * Data provider for {@see test_edit_validate_field}.
     *
     * @return array
     */
    public static function validate_provider(): array {
        $empty = ['day' => '', 'month' => '', 'year' => ''];
        return [
            'optional and empty' => [[], $empty, null],
            'required and empty' => [['required' => 1], $empty, 'required'],
            'incomplete' => [[], ['day' => 1, 'month' => 1, 'year' => ''], 'incompletedate'],
            'impossible date' => [[], ['day' => 31, 'month' => 4, 'year' => 2000], 'invaliddate'],
            'before first year' => [['param1' => 1950], ['day' => 1, 'month' => 1, 'year' => 1949], 'invaliddate'],
            'after last year' => [['param2' => -14], ['day' => 1, 'month' => 1, 'year' => (int) date('Y')], 'invaliddate'],
            'valid' => [['required' => 1], ['day' => 15, 'month' => 6, 'year' => 1985], null],
        ];
    }

    /**
     * The submitted date is checked for completeness, calendar validity and year range.
     *
     * @dataProvider validate_provider
     * @param array $settings Field settings.
     * @param array $value Submitted value.
     * @param string|null $error Expected error string identifier, or null when valid.
     */
    #[DataProvider('validate_provider')]
    public function test_edit_validate_field(array $settings, array $value, ?string $error): void {
        $this->resetAfterTest();
        $fieldrecord = $this->create_field($settings);
        $user = $this->getDataGenerator()->create_user();
        $field = new profile_field_slxddate($fieldrecord->id, $user->id);

        $errors = $field->edit_validate_field($this->submission($field, $value));

        if ($error === null) {
            $this->assertSame([], $errors);
        } else {
            $component = $error === 'required' ? 'moodle' : 'profilefield_slxddate';
            $this->assertSame([$field->inputname => get_string($error, $component)], $errors);
        }
    }

    /**
     * Fields not present in the submission (e.g. hidden from the user) are not validated.
     */
    public function test_edit_validate_field_not_submitted(): void {
        $this->resetAfterTest();
        $fieldrecord = $this->create_field(['required' => 1]);
        $field = new profile_field_slxddate($fieldrecord->id, 0);
        $this->assertSame([], $field->edit_validate_field((object) ['id' => 0]));
    }

    /**
     * The minimum age is checked against the exact birthday.
     */
    public function test_edit_validate_field_minimum_age(): void {
        $this->resetAfterTest();
        $fieldrecord = $this->create_field(['param4' => 18]);
        $user = $this->getDataGenerator()->create_user();
        $field = new profile_field_slxddate($fieldrecord->id, $user->id);
        $parts = function (int $time): array {
            return ['day' => (int) date('j', $time), 'month' => (int) date('n', $time), 'year' => (int) date('Y', $time)];
        };

        // Turned 18 yesterday.
        $old = $parts(strtotime('-18 years -1 day'));
        $this->assertSame([], $field->edit_validate_field($this->submission($field, $old)));

        // Turns 18 tomorrow.
        $young = $parts(strtotime('-18 years +1 day'));
        $expected = [$field->inputname => get_string('minage', 'profilefield_slxddate', 18)];
        $this->assertSame($expected, $field->edit_validate_field($this->submission($field, $young)));
    }

    /**
     * The form gets a group of three selectors with an empty first option and the configured year order.
     */
    public function test_edit_field_add(): void {
        $this->resetAfterTest();
        $thisyear = (int) date('Y');

        foreach ([0 => [$thisyear, 1900], 1 => [1900, $thisyear]] as $order => [$first, $last]) {
            $fieldrecord = $this->create_field(['shortname' => 'date' . $order, 'param3' => $order]);
            $field = new profile_field_slxddate($fieldrecord->id, 0);
            $mform = new \MoodleQuickForm('test', 'post', '');
            $field->edit_field_add($mform);

            $this->assertTrue($mform->elementExists($field->inputname));
            $selects = [];
            foreach ($mform->getElement($field->inputname)->getElements() as $element) {
                $values = array_column(array_column($element->_options, 'attr'), 'value');
                $selects[$element->getName()] = $values;
            }
            $this->assertSame(['day', 'month', 'year'], array_keys($selects));
            $this->assertCount(32, $selects['day']);
            $this->assertCount(13, $selects['month']);
            $this->assertCount($thisyear - 1900 + 2, $selects['year']);
            $this->assertSame('', (string) $selects['year'][0]);
            $this->assertEquals($first, $selects['year'][1]);
            $this->assertEquals($last, end($selects['year']));
        }
    }

    /**
     * A locked field is frozen for users who cannot update other users.
     */
    public function test_edit_field_set_locked(): void {
        $this->resetAfterTest();
        $fieldrecord = $this->create_field(['locked' => 1]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $field = new profile_field_slxddate($fieldrecord->id, $user->id);
        $mform = new \MoodleQuickForm('test', 'post', '');
        $field->edit_field_add($mform);
        $field->edit_field_set_locked($mform);
        $this->assertTrue($mform->getElement($field->inputname)->isFrozen());

        $this->setAdminUser();
        $mform = new \MoodleQuickForm('test', 'post', '');
        $field->edit_field_add($mform);
        $field->edit_field_set_locked($mform);
        $this->assertFalse($mform->getElement($field->inputname)->isFrozen());
    }

    /**
     * Web services and uploads pass the value as a trimmed raw string.
     */
    public function test_get_field_properties(): void {
        $field = new profile_field_slxddate();
        $this->assertSame([PARAM_RAW_TRIMMED, NULL_NOT_ALLOWED], $field->get_field_properties());
    }
}
