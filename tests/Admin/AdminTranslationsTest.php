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

namespace Austral\MakerBundle\Tests\Admin;

use Austral\MakerBundle\Admin\AdminTranslations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The name of a module added to translations/austral.<locale>.yaml: a new file, an existing file (its comments and
 * other keys kept), a module already translated, and a file whose "pages" is not a map.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(AdminTranslations::class)]
final class AdminTranslationsTest extends TestCase
{
  /**
   * The YAML of the name of the module blogPost.
   */
  private const string SNIPPET = <<<'YAML'
    pages:
      names:
        blogPost:
          singular: 'Blog post'
          plural: 'Blog posts'

    YAML;

  /**
   * emptyContents
   *
   * @return iterable<string, array{string|null}>
   */
  public static function emptyContents(): iterable
  {
    yield 'no file' => [null];
    yield 'empty file' => [''];
    yield 'blank file' => ["\n  \n"];
  }

  /**
   * invalidContents
   *
   * @return iterable<string, array{string}>
   */
  public static function invalidContents(): iterable
  {
    yield 'pages is a string' => ["pages: Pages\n"];
    yield 'pages.names is a string' => ["pages:\n  names: Names\n"];
  }

  /**
   * contentsWithoutPages
   *
   * @return iterable<string, array{string, string}>
   */
  public static function contentsWithoutPages(): iterable
  {
    $pages2 = "pages:\n  names:\n    blogPost:\n      singular: 'Blog post'\n      plural: 'Blog posts'\n";
    $pages4 = "pages:\n    names:\n        blogPost:\n            singular: 'Blog post'\n            plural: 'Blog posts'\n";
    yield 'indented by 2 spaces' => ["# Fields\nfields:\n  title: Title\n", "# Fields\nfields:\n  title: Title\n".$pages2];
    yield 'indented by 4 spaces' => ["fields:\n    title: Title\n", "fields:\n    title: Title\n".$pages4];
    yield 'without indented line' => ['title: Title', "title: Title\n".$pages2];
  }

  /**
   * testTheFilesOfTheLanguages
   *
   * @return void
   */
  public function testTheFilesOfTheLanguages(): void
  {
    $translations = new AdminTranslations();

    self::assertSame(['en', 'fr'], AdminTranslations::LOCALES);
    self::assertSame('translations/austral.en.yaml', $translations->getPath('en'));
    self::assertSame('translations/austral.fr.yaml', $translations->getPath('fr'));
  }

  /**
   * testANewFile
   *
   * @param string|null $contents
   *
   * @return void
   */
  #[DataProvider('emptyContents')]
  public function testANewFile(?string $contents): void
  {
    $newContents = new AdminTranslations()->add($contents, 'blogPost', 'Blog post', 'Blog posts');

    self::assertSame(self::SNIPPET, $newContents);
    self::assertSame(self::SNIPPET, new AdminTranslations()->getSnippet('blogPost', 'Blog post', 'Blog posts'));
  }

  /**
   * testTheModuleIsAddedToAnExistingFile
   *
   * @return void
   */
  public function testTheModuleIsAddedToAnExistingFile(): void
  {
    $contents = <<<'YAML'
      # Names of the modules
      pages:
        names:
          page:
            singular: Page
            plural: Pages
      fields:
        title: Title

      YAML;

    $newContents = new AdminTranslations()->add($contents, 'blogPost', 'Blog post', 'Blog posts');

    $expected = <<<'YAML'
      # Names of the modules
      pages:
        names:
          page:
            singular: Page
            plural: Pages
          blogPost:
            singular: 'Blog post'
            plural: 'Blog posts'
      fields:
        title: Title

      YAML;
    self::assertSame($expected, $newContents);
  }

  /**
   * testThePagesAreAddedToAFileWithoutPages
   * The key "pages" is added at the end of the file, with the indentation of the file.
   *
   * @param string $contents
   * @param string $expected
   *
   * @return void
   */
  #[DataProvider('contentsWithoutPages')]
  public function testThePagesAreAddedToAFileWithoutPages(string $contents, string $expected): void
  {
    $newContents = new AdminTranslations()->add($contents, 'blogPost', 'Blog post', 'Blog posts');

    self::assertSame($expected, $newContents);
  }

  /**
   * testAModuleAlreadyTranslatedIsNotChanged
   *
   * @return void
   */
  public function testAModuleAlreadyTranslatedIsNotChanged(): void
  {
    $contents = "pages:\n  names:\n    blogPost:\n      singular: Article\n      plural: Articles\n";

    self::assertNull(new AdminTranslations()->add($contents, 'blogPost', 'Blog post', 'Blog posts'));
  }

  /**
   * testTheKeysOfThePagesMustBeMaps
   *
   * @param string $contents
   *
   * @return void
   */
  #[DataProvider('invalidContents')]
  public function testTheKeysOfThePagesMustBeMaps(string $contents): void
  {
    $this->expectException(\UnexpectedValueException::class);
    $this->expectExceptionMessage('The keys "pages" and "pages.names" of the translations must be maps.');

    new AdminTranslations()->add($contents, 'blogPost', 'Blog post', 'Blog posts');
  }
}
