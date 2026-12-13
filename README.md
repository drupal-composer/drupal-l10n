# drupal-l10n

[![CI](https://github.com/drupal-composer/drupal-l10n/actions/workflows/tests.yml/badge.svg?branch=2.0.x)](https://github.com/drupal-composer/drupal-l10n/actions/workflows/tests.yml)

Composer plugin for automatically downloading Drupal translation files when
using Composer to manage Drupal projects.

This plugin is useful when you want to package your project and then deploy this
package on a target environment and that this environment does not have access
to a localization server. So you have to prepare the translations before
deploying.

It avoids you to have to put the localization files under your VCS or to have a
local site to download the translations.

## Usage

Run `composer require drupal-composer/drupal-l10n` in your composer project
before installing or updating `drupal/core`.

Once drupal-l10n is required by your project, it will automatically download the
translations files whenever `composer update` download new versions of Drupal
projects installed. It also runs on `composer require` command.

You can manually download the localization files according to your configuration
by using `composer drupal:l10n`.

If you only need Drupal core translations (for example so Drush can detect and
install languages), use:

`composer drupal:l10n --core-only`

Downloaded translations files are cached in the `drupal-l10n` folder of the
Composer cache directory, so they can be shared between projects. Each time a
translation file is needed, the plugin asks localize.drupal.org if the file has
changed since it has been cached, and only downloads it again if it has. The
Composer `cache-read-only`, `cache-files-ttl` and `cache-files-maxsize` settings
and the `--no-cache` option are respected.

## Configuration

You can configure the plugin by providing some settings in the `extra` section
of your root `composer.json`.

```json
{
  "extra": {
    "drupal-l10n": {
      "destination": "translations/contrib",
      "core-only": true,
      "download-on-install": false,
      "download-on-update": true,
      "excluded-packages": [
        "drupal/my_module"
      ],
      "languages": [
        "fr",
        "es"
      ]
    }
  }
}
```

The `destination` parameter may be used to specify the destination folder of the
translation files. By default the destination is
`sites/default/files/translations`.

The `languages` parameter specify the languages you want to retrieve.

The `core-only` parameter (default `false`) limits downloads to Drupal core
translations only, and skips contrib modules/themes/profiles.

The `download-on-install` parameter (default `true`) enables the automatic
download of translations when running `composer install` with a lock file.
Disable it, for example, if translations files are under version control and
should only change when packages are updated.

The `download-on-update` parameter (default `true`) enables the automatic
download of translations when running `composer update`, `composer require`,
`composer remove` or `composer install` without a lock file.

If both parameters are disabled, translations files are only downloaded by
running `composer drupal:l10n`.

The `excluded-packages` parameter (default `[]`) is a list of package names for
which translations are never downloaded, for example to provide your own
translations for a project.

## Drupal configuration

You can say to Drupal to not download translations files by updating your
configuration on the pages:
* `/admin/config/regional/translate/settings`: `Local files only` option
* `/admin/config/media/file-system`: `Interface translations directory` field

or by putting the following lines in your settings.php file:

```php
$config['locale.settings']['translation']['path'] = 'translations/contrib';
$config['locale.settings']['translation']['use_source'] = 'local';
```
