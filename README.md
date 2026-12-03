# sLMS

[![Latest Stable Version](https://img.shields.io/packagist/v/seiger/slms?label=version)](https://packagist.org/packages/seiger/slms)
[![Evolution CMS version requirement](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FSeiger%2FsLMS%2Fmain%2Fcomposer.json&query=%24.require%5B%27evolution-cms%2Fevolution%27%5D&label=CMS&prefix=Evolution%20&color=brightgreen)](https://github.com/evolution-cms/evolution)
[![PHP: 8.4, 8.5 and 8.6](https://img.shields.io/badge/PHP-8.4_%7C_8.5_%7C_8.6-777BB4?logo=php&logoColor=white)](#compatibility)
[![License](https://img.shields.io/packagist/l/seiger/slms)](https://packagist.org/packages/seiger/slms)
[![Issues](https://img.shields.io/github/issues/Seiger/sLMS)](https://github.com/Seiger/sLMS/issues)
[![Stars](https://img.shields.io/packagist/stars/seiger/slms)](https://packagist.org/packages/seiger/slms)
[![Total Downloads](https://img.shields.io/packagist/dt/seiger/slms)](https://packagist.org/packages/seiger/slms)
![Made in Ukraine](https://img.shields.io/badge/made_in-Ukraine-ffd700.svg?labelColor=0057b7)

sLMS is a learning management package for Evolution CMS. It is being developed to manage courses, lessons, enrolments, progress, assessments, and certificates.

In the manager, **Modules → Courses** opens the course overview. Use the **Courses** tab to manage courses and open their modules. Lectures can be edited in the module list. Each module supports zero or more trainers and one optional test with questions and answer options.

Courses have their own `position`: edit the Order field, use arrows or drag catalogue rows. The default order is position followed by ID; new courses append.

Course settings include shared materials for every lecture. Lectures can also keep their own attachments; `$lesson->materials()` returns the combined list without duplicate file URLs.

Course titles open a public URL in a new tab. Configure its site-relative base path in the **Configuration** tab; see [configuration](docs/en/configuration.md). The site supplies the corresponding course route and template.

Defaults stay in `config/sLMSSettings.php`; only changed settings create a site override in `core/custom/config/seiger/settings/sLMS.php`. The Seiger packages role group provides separate `slms` and `slms_settings` permissions for module access and configuration.

Signed-in learners can take tests in published modules, save a draft, and submit it for scoring.

## Installation

After the package is available on Packagist, run the following command from the Evolution CMS `core` directory. Use `dev-main` while the package is on its development branch.

```sh
php artisan package:installrequire seiger/slms dev-main
```

Once version 0.1.0 is tagged, use `^0.1` for installations that track tagged releases.

Evolution CMS discovers `Seiger\sLMS\sLMSServiceProvider` during package installation.

Run the sLMS schema migration from the Evolution CMS `core` directory before opening the course manager. It creates missing tables and preserves existing data.

When updating an installation with an authoritative Composer class map, run `composer dump-autoload --classmap-authoritative` from `core` before the package migrations.

```sh
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Compatibility

sLMS requires Evolution CMS ^3.5 and Evo UI ^1.3. It supports PHP 8.4, 8.5, and 8.6.

## Documentation

See the [package documentation](docs/README.md) for setup, course management, and the data model.

## License

sLMS is distributed under the GNU General Public License v3.0 or later. See [LICENSE](LICENSE).
