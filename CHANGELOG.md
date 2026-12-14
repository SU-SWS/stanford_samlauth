# Stanford SamlAuth

2.2.3
--------------------------------------------------------------------------------
_Release Date: 2026-12-14_
- Send the account created email through the mail manager instead of _user_mail_notify(), deprecated in Drupal 11.5
- Label pull requests major, minor or patch from the info.yml version change (#51)

2.2.2
--------------------------------------------------------------------------------
_Release Date: 2026-12-09_

- Update unit test due to contrib updates

2.2.1
--------------------------------------------------------------------------------
_Release Date: 2026-11-23_

- Fix phpcs and PHPStan findings and fail CI on them
- Replace github actions tests with shared test runner

2.2.0
--------------------------------------------------------------------------------
_Release Date: 2026-09-24_

- Fix PHP 8.4 and Drupal deprecation issues

2.1.3
--------------------------------------------------------------------------------
_Release Date: 2026-05-05_

- Don't force a redirect back to the homepage

2.1.2
--------------------------------------------------------------------------------
_Release Date: 2026-04-28_

- Use lite workgroup api endpoint

2.1.1
--------------------------------------------------------------------------------
_Release Date: 2026-04-28_

- Update workgroup api response structure

2.1.0
--------------------------------------------------------------------------------
_Release Date: 2025-09-22_

- Block access to user registration and password reset routes if saml settings are appropriate.

2.0.0
--------------------------------------------------------------------------------
_Release Date: 2025-08-08_

- Moved hooks from module file to class based hooks.
- Requires Drupal >=11.1

1.2.1
--------------------------------------------------------------------------------
_Release Date: 2025-02-25_

- Fix validation error with empty field value.

1.2.0
--------------------------------------------------------------------------------
_Release Date: 2025-02-25_

- Add constraint plugin and field validation plugin to support sunet validation on fields

1.1.0
--------------------------------------------------------------------------------
_Release Date: 2024-12-03_

- SHS-5811: Add "logout" button block with destination return to current page.

1.0.10
--------------------------------------------------------------------------------
_Release Date: 2024-09-16_

- Updated unit test to install path_alias entity.

1.0.9
--------------------------------------------------------------------------------
_Release Date: 2024-05-29_

- Store workgroup api responses during the login to avoid unneeded requests.

1.0.8
--------------------------------------------------------------------------------
_Release Date: 2024-05-28_

- Adjusted Dependency versions

1.0.7
--------------------------------------------------------------------------------
_Release Date: 2024-04-23_

- Fixed update hook number.

1.0.6
--------------------------------------------------------------------------------
_Release Date: 2024-04-22_

- Add configurable workgroup api timeout and increase it (#12)


1.0.4
--------------------------------------------------------------------------------
_Release Date: 2024-03-29_

- Fix saml login block to only use the path, not query params.

1.0.3
--------------------------------------------------------------------------------
_Release Date: 2023-09-28_

- Handle basic sunets without a mail attribute.
- Fixed empty role population during install.

1.0.2
--------------------------------------------------------------------------------
_Release Date: 2023-08-08_

- Update unit tests for D10.

1.0.1
--------------------------------------------------------------------------------
_Release Date: 2023-08-07_

- Use Saml attributes for role mapping and authoriztion
- Use a controller to handle redirecting legacy simplesamlphp routes.

1.0.0
--------------------------------------------------------------------------------
_Release Date: 2023-08-05_

- Initial release
