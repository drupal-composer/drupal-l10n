<?php

namespace DrupalComposer\DrupalL10n\Tests;

use Composer\Util\Filesystem;
use PHPUnit\Framework\TestCase;

/**
 * Tests composer plugin functionality.
 */
class PluginTest extends TestCase {

  /**
   * A file system object.
   *
   * @var \Composer\Util\Filesystem
   */
  protected $fs;

  /**
   * A path to temporary directory.
   *
   * @var string
   */
  protected $tmpDir;

  /**
   * The path to this package directory.
   *
   * @var string
   */
  protected $rootDir;

  /**
   * A random string to use as git tag.
   *
   * @var string
   */
  protected $tmpReleaseTag;

  /**
   * SetUp test.
   */
  public function setUp() : void {
    $this->rootDir = realpath(realpath(__DIR__ . '/..'));

    // Prepare temp directory.
    $this->fs = new Filesystem();
    $this->tmpDir = realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'drupal-l10n';
    $this->ensureDirectoryExistsAndClear($this->tmpDir);

    $this->writeTestReleaseTag();
    $this->writeComposerJson();

    chdir($this->tmpDir);
  }

  /**
   * Method tearDown.
   */
  public function tearDown() : void {
    putenv('COMPOSER_CACHE_DIR');
    putenv('COMPOSER_DISABLE_NETWORK');
    $this->fs->removeDirectory($this->tmpDir . '-cache');
    $this->fs->removeDirectory($this->tmpDir);
    $this->git(sprintf('tag -d "%s"', $this->tmpReleaseTag));
  }

  /**
   * Tests a simple composer install and update.
   */
  public function testComposerInstallAndUpdate() {
    $version = '9.5.0';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'core';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $es_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.es.po';

    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist.');
    $this->assertFileDoesNotExist($es_translation_file, 'Spanish translations file should not exist.');
    $this->composer('install');
    $this->assertFileExists($this->tmpDir . DIRECTORY_SEPARATOR . 'core', 'Drupal core is installed.');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');
    $this->assertFileExists($es_translation_file, 'Spanish translations file should exist.');

    // We remove a downloaded file, so we can check the file was downloaded
    // after the custom command drupal-l10n has been executed.
    $this->fs->remove($fr_translation_file);
    $this->composer('drupal:l10n');
    $this->assertFileExists($fr_translation_file, 'French translations file was downloaded by custom command.');

    // We remove a downloaded file and a package, so we can check the file was
    // downloaded after the command install has been executed.
    $this->fs->remove($fr_translation_file);
    $this->fs->removeDirectory($core_directory);
    $this->composer('install');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');

    // Test downloading a new version of the translations.
    $version = '9.5.3';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $es_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.es.po';
    $this->assertFileDoesNotExist($fr_translation_file, "French translations file for version: $version should not exist.");
    $this->assertFileDoesNotExist($es_translation_file, "Spanish translations file for version: $version should not exist.");
    $this->composer('require --update-with-dependencies drupal/core:"' . $version . '"');
    $this->assertFileExists($fr_translation_file, "French translations file for version: $version should exist.");
    $this->assertFileExists($es_translation_file, "Spanish translations file for version: $version should exist.");

    // Test that the translations for a dev version are not downloaded.
    $version = '9.5.x-dev';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $es_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.es.po';
    $this->assertFileDoesNotExist($fr_translation_file, "French translations file for version: $version should not exist.");
    $this->assertFileDoesNotExist($es_translation_file, "Spanish translations file for version: $version should not exist.");
    $this->composer('require --update-with-dependencies drupal/core:"' . $version . '"');
    $this->assertFileDoesNotExist($fr_translation_file, "French translations file for version: $version should not exist.");
    $this->assertFileDoesNotExist($es_translation_file, "Spanish translations file for version: $version should not exist.");
  }

  /**
   * Tests that contrib modules are handled.
   *
   * Either if using semver or not.
   */
  public function testContribmodules() {
    $core_version = '9.5.3';
    $contrib_module = 'entity_share';
    $contrib_composer_version = '3.0.0-rc4';
    $contrib_drupal_version = '8.x-3.0-rc4';
    $semver_contrib_module = 'entity_share_cron';
    $semver_contrib_composer_version = '3.0.1';
    $semver_contrib_drupal_version = '3.0.1';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';
    $semver_fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $semver_contrib_module . '-' . $semver_contrib_drupal_version . '.fr.po';

    $this->assertFileDoesNotExist($core_translation_file, 'French translations file should not exist.');
    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist.');
    $this->assertFileDoesNotExist($semver_fr_translation_file, 'French translations file should not exist.');
    $this->composer('install');
    $this->composer('require --update-with-dependencies drupal/core:"' . $core_version . '"');
    $this->composer('require drupal/' . $contrib_module . ':"' . $contrib_composer_version . '" drupal/' . $semver_contrib_module . ':"' . $semver_contrib_composer_version . '"');
    $this->assertFileExists($core_translation_file, 'French translations file should exist.');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');
    $this->assertFileExists($semver_fr_translation_file, 'French translations file should exist.');
  }

  /**
   * Tests that core-only option skips contrib translations.
   */
  public function testCoreOnlyOption() {
    $core_version = '9.5.3';
    $contrib_module = 'entity_share';
    $contrib_composer_version = '3.0.0-rc4';
    $contrib_drupal_version = '8.x-3.0-rc4';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $contrib_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';

    $this->composer('install');
    $this->composer('require --update-with-dependencies drupal/core:"' . $core_version . '"');
    $this->composer('require drupal/' . $contrib_module . ':"' . $contrib_composer_version . '"');
    $this->assertFileExists($core_translation_file, 'Drupal core translation should exist after install.');
    $this->assertFileExists($contrib_translation_file, 'Contrib translation should exist after install.');

    $this->fs->remove($core_translation_file);
    $this->fs->remove($contrib_translation_file);
    $this->assertFileDoesNotExist($core_translation_file, 'Drupal core translation should not exist after removal.');
    $this->assertFileDoesNotExist($contrib_translation_file, 'Contrib translation should not exist after removal.');

    $this->composer('drupal:l10n --core-only');
    $this->assertFileExists($core_translation_file, 'Drupal core translation should exist after --core-only command.');
    $this->assertFileDoesNotExist($contrib_translation_file, 'Contrib translation should not exist after --core-only command.');
  }

  /**
   * Tests that core-only option from composer.json skips contrib translations.
   */
  public function testCoreOnlyOptionFromComposerJson() {
    $composer_json = $this->composerJsonDefaults();
    $composer_json['extra']['drupal-l10n']['core-only'] = TRUE;
    $this->writeComposerJson($composer_json);

    $core_version = '9.5.3';
    $contrib_module = 'entity_share';
    $contrib_composer_version = '3.0.0-rc4';
    $contrib_drupal_version = '8.x-3.0-rc4';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $contrib_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';

    $this->composer('install');
    $this->composer('require --update-with-dependencies drupal/core:"' . $core_version . '"');
    $this->composer('require drupal/' . $contrib_module . ':"' . $contrib_composer_version . '"');
    // With core-only set in composer.json, hooks already skip contrib.
    $this->assertFileExists($core_translation_file, 'Drupal core translation should exist after install.');
    $this->assertFileDoesNotExist($contrib_translation_file, 'Contrib translation should not exist when core-only is set.');

    // Remove core translation to verify drupal:l10n also honours the setting.
    $this->fs->remove($core_translation_file);
    $this->assertFileDoesNotExist($core_translation_file, 'Drupal core translation should not exist after removal.');

    $this->composer('drupal:l10n');
    $this->assertFileExists($core_translation_file, 'Drupal core translation should exist after composer.json core-only mode.');
    $this->assertFileDoesNotExist($contrib_translation_file, 'Contrib translation should not exist after composer.json core-only mode.');
  }

  /**
   * Tests that excluded packages translations are not downloaded.
   */
  public function testExcludedPackages() {
    $composer_json = $this->composerJsonDefaults();
    $composer_json['extra']['drupal-l10n']['excluded-packages'] = ['drupal/entity_share'];
    $this->writeComposerJson($composer_json);

    $core_version = '9.5.3';
    $excluded_module = 'entity_share';
    $excluded_composer_version = '3.0.0-rc4';
    $excluded_drupal_version = '8.x-3.0-rc4';
    $contrib_module = 'entity_share_cron';
    $contrib_composer_version = '3.0.1';
    $contrib_drupal_version = '3.0.1';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $excluded_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $excluded_module . '-' . $excluded_drupal_version . '.fr.po';
    $contrib_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';

    $this->composer('install');
    $this->composer('require --update-with-dependencies drupal/core:"' . $core_version . '"');
    $this->composer('require drupal/' . $excluded_module . ':"' . $excluded_composer_version . '" drupal/' . $contrib_module . ':"' . $contrib_composer_version . '"');
    $this->assertFileExists($this->tmpDir . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $excluded_module, 'Excluded module is installed.');
    $this->assertFileExists($core_translation_file, 'Drupal core translation should exist.');
    $this->assertFileExists($contrib_translation_file, 'Contrib translation should exist.');
    $this->assertFileDoesNotExist($excluded_translation_file, 'Excluded package translation should not exist.');

    // The custom command also skips excluded packages.
    $this->fs->remove($core_translation_file);
    $this->composer('drupal:l10n');
    $this->assertFileExists($core_translation_file, 'Drupal core translation was downloaded by custom command.');
    $this->assertFileDoesNotExist($excluded_translation_file, 'Excluded package translation should not exist after custom command.');
  }

  /**
   * Tests that translations files are cached.
   */
  public function testCache() {
    $cache_dir = $this->tmpDir . '-cache';
    $this->ensureDirectoryExistsAndClear($cache_dir);
    putenv('COMPOSER_CACHE_DIR=' . $cache_dir);

    $version = '9.5.0';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $es_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.es.po';
    $cache_translations_directory = $cache_dir . '/drupal-l10n/files/translations/all/drupal';
    $fr_cache_file = $cache_translations_directory . '/drupal-' . $version . '.fr.po';
    $es_cache_file = $cache_translations_directory . '/drupal-' . $version . '.es.po';

    $this->composer('install');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');
    $this->assertFileExists($fr_cache_file, 'French translations file should be cached.');
    $this->assertFileEquals($fr_cache_file, $fr_translation_file, 'Cached file is the same as the downloaded file.');
    $this->assertSame(filemtime($fr_cache_file), filemtime($fr_translation_file), 'Downloaded and cached files have the remote modification time.');
    $this->assertLessThan(time() - 3600, filemtime($fr_cache_file), 'Cached file has the remote modification time.');

    // Without network, the up-to-date check falls back to the cached files.
    $this->fs->remove($fr_translation_file);
    $this->fs->remove($es_translation_file);
    $this->fs->remove($es_cache_file);
    putenv('COMPOSER_DISABLE_NETWORK=1');
    $this->composer('drupal:l10n');
    $this->assertFileExists($fr_translation_file, 'French translations file was copied from cache.');
    $this->assertFileDoesNotExist($es_translation_file, 'Spanish translations file could not be downloaded without network.');

    // With network, the missing file is downloaded and cached again.
    putenv('COMPOSER_DISABLE_NETWORK');
    $this->composer('drupal:l10n');
    $this->assertFileExists($es_translation_file, 'Spanish translations file was downloaded.');
    $this->assertFileExists($es_cache_file, 'Spanish translations file was cached.');
  }

  /**
   * Tests that the download can be disabled on install from a lock file.
   */
  public function testDownloadOnInstallDisabled() {
    $composer_json = $this->composerJsonDefaults();
    $composer_json['extra']['drupal-l10n']['download-on-install'] = FALSE;
    $this->writeComposerJson($composer_json);

    $version = '9.5.0';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'core';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';

    // Without a lock file, "composer install" is an update.
    $this->composer('install');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist after install without lock file.');

    // Install from the lock file.
    $this->fs->remove($fr_translation_file);
    $this->fs->removeDirectory($core_directory);
    $this->composer('install');
    $this->assertFileExists($core_directory, 'Drupal core is installed.');
    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist after install from lock file.');

    // An update still downloads translations.
    $version = '9.5.3';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $this->composer('require --update-with-dependencies drupal/core:"' . $version . '"');
    $this->assertFileExists($fr_translation_file, "French translations file for version: $version should exist after update.");

    // The custom command still downloads translations.
    $this->fs->remove($fr_translation_file);
    $this->composer('drupal:l10n');
    $this->assertFileExists($fr_translation_file, 'French translations file was downloaded by custom command.');
  }

  /**
   * Tests that the download can be disabled on update.
   */
  public function testDownloadOnUpdateDisabled() {
    $composer_json = $this->composerJsonDefaults();
    $composer_json['extra']['drupal-l10n']['download-on-update'] = FALSE;
    $this->writeComposerJson($composer_json);

    $version = '9.5.0';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'core';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';

    // Without a lock file, "composer install" is an update.
    $this->composer('install');
    $this->assertFileExists($core_directory, 'Drupal core is installed.');
    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist after install without lock file.');

    // Install from the lock file still downloads translations.
    $this->fs->removeDirectory($core_directory);
    $this->composer('install');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist after install from lock file.');

    // An update does not download translations.
    $version = '9.5.3';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $version . '.fr.po';
    $this->composer('require --update-with-dependencies drupal/core:"' . $version . '"');
    $this->assertFileDoesNotExist($fr_translation_file, "French translations file for version: $version should not exist after update.");

    // The custom command still downloads translations.
    $this->composer('drupal:l10n');
    $this->assertFileExists($fr_translation_file, 'French translations file was downloaded by custom command.');
  }

  /**
   * Tests that on Drupal 7, core and contrib modules are handled.
   */
  public function testDrupal7() {
    $core_version = '7.78.0';
    $contrib_module = 'views';
    $contrib_composer_version = '3.24.0';
    $contrib_drupal_version = '7.x-3.24';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';

    $this->assertFileDoesNotExist($core_translation_file, 'French translations file should not exist.');
    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist.');
    $this->composer('install');
    $this->composer('remove drupal/core');
    // Set Drupal repository to target Drupal 7.
    $this->composer('config repositories.drupal composer https://packages.drupal.org/7');
    $this->composer('require drupal/drupal:"' . $core_version . '"');
    $this->composer('require drupal/' . $contrib_module . ':"' . $contrib_composer_version . '"');
    $this->assertFileExists($core_translation_file, 'French translations file should exist.');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');
  }

  /**
   * Tests that on Drupal 10, core and contrib modules are handled.
   */
  public function testDrupal10() {
    $core_version = '10.0.3';
    $contrib_module = 'speedboxes';
    $contrib_composer_version = '1.3.0';
    $contrib_drupal_version = '8.x-1.3';
    $translations_directory = $this->tmpDir . DIRECTORY_SEPARATOR . 'translations' . DIRECTORY_SEPARATOR . 'contrib';
    $core_translation_file = $translations_directory . DIRECTORY_SEPARATOR . 'drupal-' . $core_version . '.fr.po';
    $fr_translation_file = $translations_directory . DIRECTORY_SEPARATOR . $contrib_module . '-' . $contrib_drupal_version . '.fr.po';

    $this->assertFileDoesNotExist($core_translation_file, 'French translations file should not exist.');
    $this->assertFileDoesNotExist($fr_translation_file, 'French translations file should not exist.');
    $this->composer('install');
    $this->composer('require --update-with-dependencies drupal/core:"' . $core_version . '"');
    $this->composer('require drupal/' . $contrib_module . ':"' . $contrib_composer_version . '"');
    $this->assertFileExists($core_translation_file, 'French translations file should exist.');
    $this->assertFileExists($fr_translation_file, 'French translations file should exist.');
  }

  /**
   * Writes the default composer json to the temp directory.
   */
  protected function writeComposerJson(?array $composer_json = NULL) {
    if (is_null($composer_json)) {
      $composer_json = $this->composerJsonDefaults();
    }
    $json = json_encode($composer_json, JSON_PRETTY_PRINT);
    // Write composer.json.
    file_put_contents($this->tmpDir . '/composer.json', $json);
  }

  /**
   * Writes a tag for the current commit.
   *
   * So we can reference it directly in the composer.json.
   */
  protected function writeTestReleaseTag() {
    // Tag the current state.
    $this->tmpReleaseTag = '999.0.' . time();
    $this->git(sprintf('tag -a "%s" -m "%s"', $this->tmpReleaseTag, 'Tag for testing this exact commit'));
  }

  /**
   * Provides the default composer.json data.
   *
   * @return array
   *   An array to be transformed into JSON.
   */
  protected function composerJsonDefaults() {
    return [
      'repositories' => [
        'this_package' => [
          'type' => 'vcs',
          'url' => $this->rootDir,
        ],
        'drupal' => [
          'type' => 'composer',
          'url' => 'https://packages.drupal.org/8',
        ],
      ],
      'require' => [
        'drupal-composer/drupal-l10n' => $this->tmpReleaseTag,
        'composer/installers' => '2.*',
        'drupal/core' => '9.5.0',
      ],
      'config'=> [
        'allow-plugins' => [
          'composer/installers' => TRUE,
          'drupal-composer/drupal-l10n' => TRUE,
        ],
        // Tests rely on fixed old versions which are not installable on
        // recent PHP versions and which have security advisories. Their code
        // is never executed, only their translations are downloaded.
        'platform' => [
          'php' => '8.1.0',
        ],
        'policy' => [
          'advisories' => [
            'block' => FALSE,
          ],
        ],
      ],
      'extra' => [
        'drupal-l10n' => [
          'destination' => 'translations/contrib',
          'languages' => [
            'fr',
            'es',
          ],
        ],
      ],
      'minimum-stability' => 'dev',
      'prefer-stable' => TRUE,
    ];
  }

  /**
   * Wrapper for the composer command.
   *
   * @param string $command
   *   Composer command name, arguments and/or options.
   *
   * @throws \Exception
   *   Throws an exception if there is an error during composer command
   *   execution.
   */
  protected function composer($command) {
    chdir($this->tmpDir);
    passthru(escapeshellcmd($this->rootDir . '/vendor/bin/composer ' . $command), $exit_code);
    if ($exit_code !== 0) {
      throw new \Exception('Composer returned a non-zero exit code');
    }
  }

  /**
   * Wrapper for git command in the root directory.
   *
   * @param string $command
   *   Git command name, arguments and/or options.
   *
   * @throws \Exception
   *   Throws an exception if there is an error during git command execution.
   */
  protected function git($command) {
    chdir($this->rootDir);
    passthru(escapeshellcmd('git ' . $command), $exit_code);
    if ($exit_code !== 0) {
      throw new \Exception('Git returned a non-zero exit code');
    }
  }

  /**
   * Makes sure the given directory exists and has no content.
   *
   * @param string $directory
   *   The directory to check.
   */
  protected function ensureDirectoryExistsAndClear($directory) {
    if (is_dir($directory)) {
      $this->fs->removeDirectory($directory);
    }
    mkdir($directory, 0777, TRUE);
  }

}
