# Custom Sort for Icinga Web 2

Configure the default sorting of Icinga DB Web views without patching Icinga Web or Icinga DB Web. Explicit sort parameters always take precedence.

## Requirements

- Icinga Web 2 with the Zend controller plugin lifecycle.
- Icinga DB Web 1.5.1 or later (module dependency).
- PHP 8.0 or later, subject to the requirements of your Icinga installation.

Tested with Icinga Web 2.14.1, Icinga DB Web 1.5.1 and PHP 8.4 on Debian. Other versions have not been tested.

## Installation

From a checkout of this repository, run as root (adjust paths and group for non-standard installations):

```sh
install -d -m 755 /usr/share/icingaweb2/modules/customsort/library/Customsort
install -m 644 module.info run.php configuration.php README.md LICENSE /usr/share/icingaweb2/modules/customsort/
install -m 644 library/Customsort/*.php /usr/share/icingaweb2/modules/customsort/library/Customsort/
cp -r application /usr/share/icingaweb2/modules/customsort/
install -d -m 2750 -o root -g icingaweb2 /etc/icingaweb2/modules/customsort
test -e /etc/icingaweb2/modules/customsort/config.ini || install -m 660 -o root -g icingaweb2 config.ini.example /etc/icingaweb2/modules/customsort/config.ini
chmod 660 /etc/icingaweb2/modules/customsort/config.ini
icingacli module enable customsort
```

## Configuration

Open **Configuration > Modules > customsort > Settings** to edit the global default for each of the five supported views. Access requires `config/modules` and access to the module. Choose Native default to remove an override. The web server must be able to write the configuration file; no write access to the module source is required. Existing custom sort specifications can be retained using Keep custom.

Alternatively, edit `/etc/icingaweb2/modules/customsort/config.ini`.

```ini
[icingadb/host/services]
sort = "service.display_name asc"

[icingadb/hosts]
sort = "host.display_name asc"

[icingadb/services]
sort = "service.state.severity desc, service.display_name asc"
```

Sections match the module/controller/action exactly. A two-segment section refers to the index action. Only configured views are affected. The shipped example enables just the host detail Services tab; the other examples are optional. Settings are global, not per user.

Use valid ORM columns for each target view. The module checks syntax, not the existence of columns; an unknown column can cause an Icinga DB Web error. Remove or correct such a rule to recover. Missing, unreadable or malformed configuration leaves the native defaults in place.

## How it works

The module registers a Zend front controller plugin and supplies a missing `sort` query parameter after routing, before the target controller runs. Sorting itself is performed by Icinga DB Web's native ORM, including pagination. Original filter expressions are preserved. Requests with an explicit sort parameter, non-GET requests, native JSON API requests, and JSON/CSV exports are not overridden.

Changes apply to new requests without restarting the web server. A URL already carrying a sort parameter retains that value. No JavaScript or upstream source patches are required.

## Tests

Run the following on an Icinga Web installation with the Debian library paths (the integration test uses installed Zend, Guzzle, Icinga Web and IPL libraries):

```sh
php tests/SortConfigTest.php
php tests/DefaultSortPluginTest.php
php tests/SortSettingsTest.php
```

The test suite includes configuration, request and GUI mapping checks. Browser testing covered saving GUI settings, all five configured views, the host Services tab, direct navigation, AJAX, manual sorting, descending order, pagination, unaffected views and disabling/re-enabling the module. Browser network capture also confirmed that automatic refresh preserves explicit sorting.

## Troubleshooting

If a shared URL includes tracking parameters such as `utm_source`, remove them before opening the view. Icinga DB Web can interpret unknown query parameters as ORM filters; Custom Sort does not remove them.

## Disable or uninstall

```sh
icingacli module disable customsort
```

Disabling restores the native default for URLs without an explicit sort. To uninstall, remove the module directory after disabling it. Keep or remove its configuration directory separately as desired.

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).
