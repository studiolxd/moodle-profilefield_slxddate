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

namespace profilefield_slxddate\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Unit tests for the privacy provider of the Date (day/month/year) profile field.
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \profilefield_slxddate\privacy\provider
 */
final class provider_test extends provider_testcase {
    /** @var \stdClass First date field. */
    protected \stdClass $birthdate;

    /** @var \stdClass Second date field. */
    protected \stdClass $startdate;

    /** @var \stdClass Field of another type, which must never be touched. */
    protected \stdClass $textfield;

    /**
     * Creates two date fields and a text field.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        // Explicit sort orders: the generator's MAX(sortorder) on empty tables triggers PHP 8.5 deprecations in core.
        $category = $generator->create_custom_profile_field_category(['name' => 'Testing', 'sortorder' => 1]);
        $fields = [
            'birthdate' => ['datatype' => 'slxddate', 'name' => 'Date of birth', 'description' => 'Birth'],
            'startdate' => ['datatype' => 'slxddate', 'name' => 'Start date', 'description' => 'Start'],
            'textfield' => ['datatype' => 'text', 'name' => 'Nickname'],
        ];
        $sortorder = 0;
        foreach ($fields as $shortname => $data) {
            $this->$shortname = $generator->create_custom_profile_field($data + [
                'shortname' => $shortname,
                'categoryid' => $category->id,
                'sortorder' => ++$sortorder,
            ]);
        }
    }

    /**
     * Creates a user with values in the three fields.
     *
     * @return \stdClass The user.
     */
    protected function create_user_with_data(): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $values = [
            $this->birthdate->id => '1990-03-05',
            $this->startdate->id => '2026-09-01',
            $this->textfield->id => 'Nick',
        ];
        foreach ($values as $fieldid => $data) {
            $record = ['userid' => $user->id, 'fieldid' => $fieldid, 'data' => $data, 'dataformat' => FORMAT_PLAIN];
            $DB->insert_record('user_info_data', $record);
        }
        return $user;
    }

    /**
     * Returns the values stored for a user, indexed by field id.
     *
     * @param int $userid
     * @return array
     */
    protected function stored_values(int $userid): array {
        global $DB;
        return $DB->get_records_menu('user_info_data', ['userid' => $userid], 'fieldid', 'fieldid, data');
    }

    /**
     * The metadata describes the user_info_data table.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('profilefield_slxddate'))->get_collection();
        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertSame('user_info_data', $item->get_name());
        $this->assertEqualsCanonicalizing(['userid', 'fieldid', 'data', 'dataformat'], array_keys($item->get_privacy_fields()));
        $this->assertSame('privacy:metadata:profilefield_slxddate:tableexplanation', $item->get_summary());
    }

    /**
     * Only users with a value in a date field have the user context listed.
     */
    public function test_get_contexts_for_userid(): void {
        $user = $this->create_user_with_data();
        $other = $this->getDataGenerator()->create_user();

        $contextlist = provider::get_contexts_for_userid($user->id);
        $this->assertSame([\context_user::instance($user->id)->id], array_map('intval', $contextlist->get_contextids()));
        $this->assertCount(0, provider::get_contexts_for_userid($other->id));
    }

    /**
     * Only the owner of the user context is listed, and only if they have a date value.
     */
    public function test_get_users_in_context(): void {
        $user = $this->create_user_with_data();
        $other = $this->getDataGenerator()->create_user();

        $userlist = new userlist(\context_user::instance($user->id), 'profilefield_slxddate');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user->id], $userlist->get_userids());

        $userlist = new userlist(\context_user::instance($other->id), 'profilefield_slxddate');
        provider::get_users_in_context($userlist);
        $this->assertCount(0, $userlist);

        $userlist = new userlist(\context_system::instance(), 'profilefield_slxddate');
        provider::get_users_in_context($userlist);
        $this->assertCount(0, $userlist);
    }

    /**
     * Every date field is exported in its own subcontext.
     */
    public function test_export_user_data(): void {
        $user = $this->create_user_with_data();
        $context = \context_user::instance($user->id);

        $this->export_context_data_for_user($user->id, $context, 'profilefield_slxddate');

        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $pluginname = get_string('pluginname', 'profilefield_slxddate');
        $birth = $writer->get_data([$pluginname, 'birthdate']);
        $this->assertEquals((object) ['name' => 'Date of birth', 'description' => 'Birth', 'data' => '1990-03-05'], $birth);
        $start = $writer->get_data([$pluginname, 'startdate']);
        $this->assertEquals((object) ['name' => 'Start date', 'description' => 'Start', 'data' => '2026-09-01'], $start);
    }

    /**
     * Nothing is exported for another user's context.
     */
    public function test_export_user_data_other_context(): void {
        $user = $this->create_user_with_data();
        $other = $this->create_user_with_data();
        $context = \context_user::instance($other->id);

        provider::export_user_data(new approved_contextlist($user, 'profilefield_slxddate', [$context->id]));
        $this->assertFalse(writer::with_context($context)->has_any_data());
    }

    /**
     * Deleting a user context removes only the date values of that user.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        $user = $this->create_user_with_data();
        $other = $this->create_user_with_data();

        provider::delete_data_for_all_users_in_context(\context_user::instance($user->id));
        provider::delete_data_for_all_users_in_context(\context_system::instance());

        $this->assertSame([$this->textfield->id => 'Nick'], $this->stored_values($user->id));
        $this->assertCount(3, $this->stored_values($other->id));
    }

    /**
     * Deleting for a user removes only their date values.
     */
    public function test_delete_data_for_user(): void {
        $user = $this->create_user_with_data();
        $other = $this->create_user_with_data();
        $contextids = [\context_user::instance($user->id)->id, \context_user::instance($other->id)->id];

        provider::delete_data_for_user(new approved_contextlist($user, 'profilefield_slxddate', $contextids));

        $this->assertSame([$this->textfield->id => 'Nick'], $this->stored_values($user->id));
        $this->assertCount(3, $this->stored_values($other->id));
    }

    /**
     * Deleting for a userlist removes the date values only when the context owner is approved.
     */
    public function test_delete_data_for_users(): void {
        $user = $this->create_user_with_data();
        $other = $this->create_user_with_data();
        $context = \context_user::instance($user->id);

        provider::delete_data_for_users(new approved_userlist($context, 'profilefield_slxddate', [$other->id]));
        $this->assertCount(3, $this->stored_values($user->id));

        provider::delete_data_for_users(new approved_userlist($context, 'profilefield_slxddate', [$user->id]));
        $this->assertSame([$this->textfield->id => 'Nick'], $this->stored_values($user->id));
        $this->assertCount(3, $this->stored_values($other->id));
    }
}
