# Date (day/month/year) profile field — `profilefield_slxddate`

A custom user profile field type for Moodle that asks for a date with three
separate selectors (day, month and year), each with an empty first option.

Compared with the core *Date/Time* field:

- An optional date can simply be left blank: there is no "Enable" checkbox.
- The value is stored as a plain `YYYY-MM-DD` string, not as a timestamp, so it
  never shifts with time zones (useful for dates of birth).
- An optional **minimum age** can be required (for example, 14 years for a date
  of birth), checked against the exact birthday.
- The year list can be shown newest first or oldest first.

Partial dates (for example, only the day) and impossible dates (31 April,
29 February in a non-leap year) are rejected with a clear message. The date is
shown on the profile using the site's short date format.

## Requirements

- Moodle 4.5 to 5.3 (`$plugin->requires = 2024100700`, `$plugin->supported = [405, 503]`).
- PHP 8.1 or later (the minimum your Moodle version requires).
- No other plugins are needed.

## Installation

1. Copy this folder to `user/profile/field/slxddate` (`public/user/profile/field/slxddate` in Moodle 5.1 or later), or install the ZIP from
   *Site administration > Plugins > Install plugins*.
2. Visit *Site administration > Notifications*, or run
   `php admin/cli/upgrade.php`, to finish the installation.

## Configuration

Go to *Site administration > Users > Accounts > User profile fields* and create a
new field of type **Date (day/month/year)**. Besides the common profile field
settings (short name, name, required, locked, visibility, sign-up page...), it
has these settings:

| Setting | Stored in | Description |
|---|---|---|
| First year | `param1` | First year in the list (absolute, between 1800 and the last year). Default 1920. |
| Last year (relative to the current year) | `param2` | Last year in the list, counted from the current year: negative to cap it (e.g. `-14`), `0` for the current year or positive to allow future dates. |
| Minimum age (years) | `param4` | Minimum age required by the date, from 0 (no minimum) to 120. Keep the last year at `0` so younger people can pick their real date and see the message. |
| Year order | `param3` | `Newest first` or `Oldest first`. |

The field has no default value. Web services and user uploads accept the value
as a `YYYY-MM-DD` string; any other value is stored as empty.

## Privacy

The plugin stores the dates in the core `user_info_data` table and implements
the Privacy API: the data is described, exported (one subcontext per field) and
deleted on request.

## Development

- PHPUnit tests: `tests/*_test.php` and `tests/privacy/provider_test.php`.
- Behat tests: `tests/behat/slxddate.feature` (tag `@profilefield_slxddate`).
- Continuous integration with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/)
  in `.github/workflows/ci.yml`.

## License

2026 Studio LXD

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program. If not, see <https://www.gnu.org/licenses/>.
