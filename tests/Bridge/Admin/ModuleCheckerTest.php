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

namespace Austral\MakerBundle\Tests\Bridge\Admin;

use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\MakerBundle\Bridge\Admin\ModuleChecker;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;

/**
 * The key and the parent of a new module, checked with the modules of the application: catalog, its child products
 * (route "articles") and page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(ModuleChecker::class)]
final class ModuleCheckerTest extends TestCase
{
  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    AustralBundles::load();
  }

  /**
   * valid
   *
   * @return iterable<string, array{string, string|null}>
   */
  public static function valid(): iterable
  {
    yield 'root' => ['blog-post', null];
    yield 'under a module' => ['tags', 'catalog'];
    yield 'under a module with another route, given by its keys' => ['tags', 'catalog/products'];
    yield 'a key used under another parent' => ['products', null];
    yield 'a page of the admin, under a module' => ['login', 'catalog'];
  }

  /**
   * testAValidModule
   *
   * @param string      $key
   * @param string|null $parent
   *
   * @return void
   */
  #[DataProvider('valid')]
  #[DoesNotPerformAssertions]
  public function testAValidModule(string $key, ?string $parent): void
  {
    self::checker()->check($key, $parent);
  }

  /**
   * refused
   *
   * @return iterable<string, array{string, string|null, string}>
   */
  public static function refused(): iterable
  {
    yield 'characters' => ['blog post', null, 'The key "blog post" of the module must contain only letters, digits, "_" and "-"'];
    yield 'a path' => ['catalog/post', null, 'The key "catalog/post" of the module must contain only'];
    yield 'page of the admin' => ['login', null, 'The key "login" is the one of a page of the admin (login, logout, me, password, two-factor)'];
    yield 'unknown parent' => ['post', 'shop', 'The parent "shop" is not a module of the admin: change --parent. Modules: catalog, catalog/products, page.'];
    yield 'route of the parent instead of its key' => ['post', 'catalog/articles', 'The parent "catalog/articles" is not a module of the admin'];
    yield 'key already used' => ['page', null, 'The admin has already a module "page"'];
    yield 'key already used under the parent' => ['products', 'catalog', 'The admin has already a module "catalog/products"'];
    yield 'URL already used under the parent' => ['articles', 'catalog', 'The admin has already a module "catalog/articles"'];
  }

  /**
   * testAModuleIsRefused
   *
   * @param string      $key
   * @param string|null $parent
   * @param string      $message
   *
   * @return void
   */
  #[DataProvider('refused')]
  public function testAModuleIsRefused(string $key, ?string $parent, string $message): void
  {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage($message);

    self::checker()->check($key, $parent);
  }

  /**
   * testWithoutTheRegistryOnlyTheKeyIsChecked
   *
   * @return void
   */
  public function testWithoutTheRegistryOnlyTheKeyIsChecked(): void
  {
    $checker = new ModuleChecker();
    $checker->check('page', 'shop');

    $this->expectException(\InvalidArgumentException::class);
    $checker->check('é', null);
  }

  /**
   * checker
   *
   * @return ModuleChecker
   */
  private static function checker(): ModuleChecker
  {
    return new ModuleChecker(new ModuleRegistry([
      'catalog' => ['key' => 'catalog', 'path' => 'catalog', 'parent' => null],
      'catalog/articles' => ['key' => 'products', 'path' => 'catalog/articles', 'parent' => 'catalog'],
      'page' => ['key' => 'page', 'path' => 'page', 'parent' => null],
    ]));
  }
}
