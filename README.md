# CustomSort for Icinga Web 2

**Your views. Your default sorting.**

CustomSort adds configurable default sorting to Icinga DB Web. Set the order once in the native Icinga Web settings and keep the freedom to sort any list manually.

[![Release](https://img.shields.io/github/v/release/DanielVd/icingaweb2-module-customsort)](https://github.com/DanielVd/icingaweb2-module-customsort/releases/latest)
[![License](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)
[![Icinga DB Web](https://img.shields.io/badge/Icinga%20DB%20Web-1.5.1%20%7C%201.5.2-blue)](#compatibility)

## Features

- Configure defaults directly from the Icinga Web interface.
- Set an independent sorting field and direction for each supported view.
- Preserve explicit sorting, filters, pagination and automatic refresh.
- Use native Icinga DB Web queries: no client-side reordering or upstream patches.
- Restore native defaults individually or disable the entire module.

## Settings

Open **Configuration > Modules > customsort > Settings**.

![CustomSort settings in Icinga Web](docs/settings.png)

| View | Available sorting |
| --- | --- |
| Host Details - Services | Name, Severity, Current State, Last State Change |
| Hosts | Name, Severity, Current State, Last State Change |
| Services | Name, Severity, Current State, Last State Change, Host |
| Host Groups | Name, Severity, Total Hosts |
| Service Groups | Name, Severity, Total Services |

Choose **Ascending** or **Descending**, then save. Select **Native default** to remove an override. Changes apply to the next request, without a service restart. Settings are global; a sort explicitly selected by a user always takes precedence.

## Installation

The following example assumes a Debian-style Icinga Web installation. Run as root; adjust paths and group names for other distributions.

```bash
git clone --branch v0.1.0 --depth 1 \
  https://github.com/DanielVd/icingaweb2-module-customsort.git \
  /usr/share/icingaweb2/modules/customsort

install -d -m 2750 -o root -g icingaweb2 /etc/icingaweb2/modules/customsort

test -e /etc/icingaweb2/modules/customsort/config.ini || \
  install -m 660 -o root -g icingaweb2 \
  /usr/share/icingaweb2/modules/customsort/config.ini.example \
  /etc/icingaweb2/modules/customsort/config.ini

icingacli module enable customsort
```

The example configuration enables alphabetical sorting for the Services tab of host details. All other views retain their native defaults until configured.

The web server needs write access to the configuration file for GUI changes, not to the module source. The directory can remain read-only to the web server if the file already exists. Access to Settings requires the native `config/modules` permission and access to the module.

## Configuration from the command line

The GUI and manual configuration share the same file:

```text
/etc/icingaweb2/modules/customsort/config.ini
```

```ini
[icingadb/host/services]
sort = "service.display_name asc"

[icingadb/hosts]
sort = "host.display_name asc"

[icingadb/services]
sort = "service.state.severity desc, service.display_name asc"

[icingadb/hostgroups]
sort = "display_name asc"

[icingadb/servicegroups]
sort = "display_name asc"
```

Sections match `module/controller/action`; two-segment names refer to the index action. Multiple columns are supported. Existing custom specifications can be retained using **Keep custom** in the GUI.

Use valid ORM columns for the target view. The module validates syntax, not the existence of columns. Missing, unreadable or malformed configuration falls back to native defaults. If a valid-looking but unknown column causes an ORM error, correct or remove that rule.

## Compatibility

CustomSort uses the Zend front-controller lifecycle and native IPL sorting. Tested on Debian with PHP 8.4 and Icinga PHP Library 1.2.2.

| Icinga Web | Icinga DB Web | Result |
| --- | --- | --- |
| 2.14.1 | 1.5.1 | Production and browser tests passed |
| 2.14.1 | 1.5.2 | Isolated package upgrade and HTTP tests passed |

The module declares Icinga DB Web 1.5.1 as its minimum dependency. Other versions are not certified. Future Icinga upgrades may require a new compatibility check.

## Verification

Run the test suite on a compatible Debian-style Icinga Web installation:

```bash
php tests/SortConfigTest.php
php tests/DefaultSortPluginTest.php
php tests/SortSettingsTest.php
```

The 88 automated checks cover configuration, request handling and GUI option mapping. Additional live tests cover browser navigation, explicit sorting, pagination, automatic refresh, permissions and module disable/re-enable.

The permission and package compatibility checks used a separate loopback web instance with independent authentication, roles, configuration, storage and sessions. Non-admin GET and POST requests to Settings returned HTTP 403 while the service view retained the configured sort. The configuration remained unchanged. Icinga DB Web 1.5.2 was extracted and exercised against the same Icinga Web installation without replacing production packages.

## Upgrade and rollback

The module code and configuration live in separate directories. To upgrade a Git-based installation, fetch tags and check out the desired release:

```bash
git -C /usr/share/icingaweb2/modules/customsort fetch --tags
git -C /usr/share/icingaweb2/modules/customsort checkout v0.1.0
```

For a manually installed copy, replace the module source with the new release files. Keep the existing configuration directory. Check Settings and a configured view after an Icinga or CustomSort upgrade.

To restore the native sorting behavior without losing settings:

```bash
icingacli module disable customsort
```

Re-enable the module to restore the saved defaults. To uninstall, disable the module and remove its source directory; remove the configuration separately only if it is no longer needed.

## Implementation notes

CustomSort adds a missing `sort` parameter after routing and before the target controller executes. The native ORM performs sorting. Existing query filters are preserved, and explicit sort parameters, non-GET requests, native JSON API requests, and JSON/CSV exports are not overridden.

If a shared link contains tracking parameters such as `utm_source`, remove them before opening an Icinga DB Web view. They can be interpreted as unknown ORM filters independently of CustomSort.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for reporting issues, development guidelines and testing.

## License

[GPL-3.0-or-later](LICENSE).
