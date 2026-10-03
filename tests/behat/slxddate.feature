@profilefield @profilefield_slxddate
Feature: Date (day/month/year) profile field
  In order to record dates such as the date of birth
  As a user
  I need to choose the day, the month and the year in three selectors

  Background:
    Given the following "custom profile fields" exist:
      | datatype | shortname | name          | param1 | param2 | param3 | param4 |
      | slxddate | birthdate | Date of birth | 1920   | 0      | 0      | 14     |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And I log in as "student1"
    And I open my profile in edit mode

  Scenario: A user saves a complete date and sees it on their profile
    When I set the following fields to these values:
      | profile_field_birthdate[day]   | 15    |
      | profile_field_birthdate[month] | March |
      | profile_field_birthdate[year]  | 1990  |
    And I press "Update profile"
    Then I should see "Date of birth"
    And I should see "15 March 1990"
    And I open my profile in edit mode
    And the following fields match these values:
      | profile_field_birthdate[day]   | 15    |
      | profile_field_birthdate[month] | March |
      | profile_field_birthdate[year]  | 1990  |

  Scenario: An incomplete date is rejected
    When I set the field "profile_field_birthdate[day]" to "15"
    And I press "Update profile"
    Then I should see "Select the day, month and year, or leave all three empty."

  Scenario: A date below the minimum age is rejected
    When I set the following fields to these values:
      | profile_field_birthdate[day]   | 1                |
      | profile_field_birthdate[month] | January          |
      | profile_field_birthdate[year]  | ##today##%Y##    |
    And I press "Update profile"
    Then I should see "You must be at least 14 years old."
