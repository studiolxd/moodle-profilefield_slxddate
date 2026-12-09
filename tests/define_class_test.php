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
use profile_define_slxddate;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/user/profile/definelib.php');
require_once($CFG->dirroot . '/user/profile/field/slxddate/define.class.php');

#[CoversClass(profile_define_slxddate::class)]
/**
 * Unit tests for the settings of the Date (day/month/year) profile field.
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \profile_define_slxddate
 */
final class define_class_test extends \advanced_testcase {
    /**
     * The settings form adds the four specific settings with their defaults.
     */
    public function test_define_form_specific(): void {
        $mform = new \MoodleQuickForm('test', 'post', '');
        (new profile_define_slxddate())->define_form_specific($mform);

        foreach (['param1', 'param2', 'param3', 'param4', 'defaultdata'] as $name) {
            $this->assertTrue($mform->elementExists($name), $name);
        }
        $this->assertEquals(1920, $mform->getElement('param1')->getValue());
        $this->assertEquals(0, $mform->getElement('param2')->getValue());
        $this->assertEquals(0, $mform->getElement('param4')->getValue());
        $this->assertSame('hidden', $mform->getElement('defaultdata')->getType());
    }

    /**
     * Data provider for {@see test_define_validate_specific}.
     *
     * @return array
     */
    public static function validate_provider(): array {
        $valid = ['param1' => '1920', 'param2' => '0', 'param3' => '0', 'param4' => '0'];
        return [
            'defaults' => [$valid, []],
            'future dates allowed' => [['param2' => '5'] + $valid, []],
            'minimum age' => [['param4' => '14'] + $valid, []],
            'first year too old' => [['param1' => '1799'] + $valid, ['param1']],
            'first year after last year' => [['param1' => (string) ((int) date('Y') - 10), 'param2' => '-14'] + $valid, ['param1']],
            'negative minimum age' => [['param4' => '-1'] + $valid, ['param4']],
            'minimum age too high' => [['param4' => '121'] + $valid, ['param4']],
            'minimum age not a number' => [['param4' => 'abc'] + $valid, ['param4']],
            'empty minimum age' => [['param4' => ''] + $valid, ['param4']],
            'missing minimum age' => [array_diff_key($valid, ['param4' => 1]), []],
        ];
    }

    /**
     * The year range and the minimum age are validated.
     *
     * @dataProvider validate_provider
     * @param array $data Submitted settings.
     * @param string[] $errorfields Settings expected to have an error.
     */
    #[DataProvider('validate_provider')]
    public function test_define_validate_specific(array $data, array $errorfields): void {
        $errors = (new profile_define_slxddate())->define_validate_specific($data, []);
        $this->assertEqualsCanonicalizing($errorfields, array_keys($errors));
        foreach ($errors as $field => $message) {
            $identifier = $field === 'param1' ? 'invalidyearrange' : 'invalidminimumage';
            $this->assertSame(get_string($identifier, 'profilefield_slxddate'), $message);
        }
    }
}
