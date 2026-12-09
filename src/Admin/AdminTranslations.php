<?php

/*
 * This file is part of the Austral Maker Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\MakerBundle\Admin;

use Symfony\Bundle\MakerBundle\Util\YamlSourceManipulator;
use Symfony\Component\Yaml\Yaml;

/**
 * Austral Admin Translations.
 *
 * Adds the name of a module (pages.names.<key>.singular / .plural) to a file of translations of the domain
 * "austral" of the application (translations/austral.<locale>.yaml). An existing file is changed with
 * YamlSourceManipulator, which keeps its comments and its format.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AdminTranslations
{
  /**
   * Languages of the files of translations changed by austral:make:admin.
   *
   * @var list<string>
   */
  public const array LOCALES = ['en', 'fr'];

  /**
   * getPath
   *
   * @param string $locale
   *
   * @return string Path of the file of translations, relative to the directory of the project
   */
  public function getPath(string $locale): string
  {
    return "translations/austral.{$locale}.yaml";
  }

  /**
   * add
   *
   * @param string|null $contents Contents of the file, null or empty when it does not exist
   * @param string      $key      Translation key of the module
   * @param string      $singular
   * @param string      $plural
   *
   * @return string|null The new contents, null when the module is already translated
   *
   * @throws \UnexpectedValueException when "pages" or "pages.names" is not a map
   */
  public function add(?string $contents, string $key, string $singular, string $plural): ?string
  {
    if (null === $contents || '' === trim($contents))
    {
      return $this->getSnippet($key, $singular, $plural);
    }

    $manipulator = new YamlSourceManipulator($contents);
    $data = $manipulator->getData();
    if (!\array_key_exists('pages', $data))
    {
      // YamlSourceManipulator indents a new root key by 4 spaces: the key is added at the end, with the indentation of
      // the file
      return rtrim($contents, "\n")."\n".$this->dump($key, $singular, $plural, self::detectIndentation($contents));
    }
    $pages = $data['pages'] ?? [];
    $names = \is_array($pages) ? ($pages['names'] ?? []) : null;
    if (!\is_array($pages) || !\is_array($names))
    {
      throw new \UnexpectedValueException('The keys "pages" and "pages.names" of the translations must be maps.');
    }
    if (isset($names[$key]))
    {
      return null;
    }
    $names[$key] = ['singular' => $singular, 'plural' => $plural];
    $pages['names'] = $names;
    $data['pages'] = $pages;
    $manipulator->setData($data);

    return $manipulator->getContents();
  }

  /**
   * getSnippet
   *
   * @param string $key      Translation key of the module
   * @param string $singular
   * @param string $plural
   *
   * @return string The YAML to add by hand when the file cannot be changed
   */
  public function getSnippet(string $key, string $singular, string $plural): string
  {
    return $this->dump($key, $singular, $plural, 2);
  }

  /**
   * dump
   *
   * @param string $key         Translation key of the module
   * @param string $singular
   * @param string $plural
   * @param int    $indentation Number of spaces of an indentation level
   *
   * @return string The YAML of the name of the module, from the root key "pages"
   */
  private function dump(string $key, string $singular, string $plural, int $indentation): string
  {
    return Yaml::dump(['pages' => ['names' => [$key => ['singular' => $singular, 'plural' => $plural]]]], 4, $indentation);
  }

  /**
   * detectIndentation
   *
   * @param string $contents YAML
   *
   * @return int Number of spaces of the first indented line, 2 when no line is indented
   */
  private static function detectIndentation(string $contents): int
  {
    if (1 === preg_match('/^( +)[^\s#]/m', $contents, $matches))
    {
      return \strlen($matches[1]);
    }

    return 2;
  }
}
