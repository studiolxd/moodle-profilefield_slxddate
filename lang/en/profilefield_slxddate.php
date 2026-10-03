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
 * Strings for the Date (day/month/year) profile field.
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['day'] = 'Day';
$string['endyearoffset'] = 'Last year (relative to the current year)';
$string['endyearoffset_help'] = 'Last year shown, counted from the current year. Use a negative number to set a minimum age (for example, -14 for a date of birth), 0 for the current year, or a positive number to allow future dates.';
$string['incompletedate'] = 'Select the day, month and year, or leave all three empty.';
$string['invaliddate'] = 'This date is not valid.';
$string['invalidminimumage'] = 'The minimum age must be a whole number between 0 and 120.';
$string['invalidyearrange'] = 'The first year must be between 1800 and the last year.';
$string['minage'] = 'You must be at least {$a} years old.';
$string['minimumage'] = 'Minimum age (years)';
$string['minimumage_help'] = 'Minimum age, in years, required for the date entered (for example, 14 for a date of birth). Use 0 for no minimum. The year list should normally reach the current year (last year offset 0), so younger people can pick their real date and see the minimum age message.';
$string['month'] = 'Month';
$string['notset'] = 'Not set';
$string['pluginname'] = 'Date (day/month/year)';
$string['privacy:metadata:profilefield_slxddate:data'] = 'Date user profile field user data';
$string['privacy:metadata:profilefield_slxddate:dataformat'] = 'The format of Date user profile field user data';
$string['privacy:metadata:profilefield_slxddate:fieldid'] = 'The ID of the profile field';
$string['privacy:metadata:profilefield_slxddate:tableexplanation'] = 'Additional profile data';
$string['privacy:metadata:profilefield_slxddate:userid'] = 'The ID of the user whose data is stored by the Date user profile field';
$string['startyear'] = 'First year';
$string['year'] = 'Year';
$string['yearorder'] = 'Year order';
$string['yearorderasc'] = 'Oldest first';
$string['yearorderdesc'] = 'Newest first';
