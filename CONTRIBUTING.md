# Contributing to CustomSort

Contributions are welcome.

## Reporting bugs and requesting features

Search [existing issues](https://github.com/DanielVd/icingaweb2-module-customsort/issues) before opening a new one.

For bug reports, include:

- Icinga Web, Icinga DB Web, PHP and CustomSort versions.
- The affected view and relevant sorting configuration.
- Steps to reproduce, expected behavior and actual behavior.
- Relevant error messages or logs, with credentials and private information removed.

For feature requests, describe the use case and expected behavior.

## Development

Fork the repository and create a branch from `main`. Use a separate Icinga Web test installation whenever possible.

- Follow PSR-12 and the existing PHP coding style.
- Keep changes focused and write code and comments in English.
- Preserve explicit sorting, filters, pagination, automatic refresh and native permission checks.
- Do not modify upstream Icinga source files.

## Testing

Run these commands from the repository root on a compatible Debian-style Icinga Web installation:

```bash
find . -type f \( -name '*.php' -o -name '*.phtml' \) -exec php -l {} \;
php tests/SortConfigTest.php
php tests/DefaultSortPluginTest.php
php tests/SortSettingsTest.php
```

The request integration tests use the installed Icinga Web, Zend, Guzzle and IPL libraries. Add regression tests for behavioral changes. For changes affecting the settings interface or request handling, also verify the relevant views and permissions in a test instance.

## Pull requests

- Explain the problem, the proposed change and the test results.
- Reference the related issue, if one exists.
- Update documentation when behavior or configuration changes.
- Use [Conventional Commits](https://www.conventionalcommits.org/), for example `fix: preserve explicit sorting` or `docs: clarify installation`.

## License

Contributions are licensed under the project's [GPL-3.0-or-later license](LICENSE).
