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

namespace Austral\MakerBundle\Tests\Entity;

use Austral\MakerBundle\Entity\ClassBlueprint;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The blueprint of a generated class: imports (not for the classes of its namespace), interfaces, traits (replaced
 * at their place), attributes, properties, constructor, methods and __toString().
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(ClassBlueprint::class)]
final class ClassBlueprintTest extends TestCase
{
  /**
   * testTheNamesOfTheClass
   *
   * @return void
   */
  public function testTheNamesOfTheClass(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Blog\Post', 'app_post', 'Post Entity.');

    self::assertSame('App\Entity\Blog\Post', $blueprint->getClassName());
    self::assertSame('Post', $blueprint->getShortName());
    self::assertSame('App\Entity\Blog', $blueprint->getNamespace());
    self::assertSame('app_post', $blueprint->getTableName());
    self::assertSame('Post Entity.', $blueprint->getDescription());
    self::assertNull($blueprint->getRepository());
    self::assertSame('return $this->id;', $blueprint->getToString());
    self::assertNull($blueprint->getParent());
  }

  /**
   * testAClassWithoutNamespace
   *
   * @return void
   */
  public function testAClassWithoutNamespace(): void
  {
    $blueprint = new ClassBlueprint('Post', 'app_post', 'Post Entity.');

    self::assertSame('Post', $blueprint->getShortName());
    self::assertSame('', $blueprint->getNamespace());
    self::assertSame('Uuid', $blueprint->addUse('Uuid'), 'A class without namespace in the same (global) namespace.');
    self::assertSame([], $blueprint->getUses());
  }

  /**
   * testTheImportsAreSortedWithoutTheClassesOfTheNamespace
   *
   * @return void
   */
  public function testTheImportsAreSortedWithoutTheClassesOfTheNamespace(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');

    self::assertSame('PostTranslate', $blueprint->addUse('App\Entity\PostTranslate'));
    self::assertSame('ORM', $blueprint->addUse('Doctrine\ORM\Mapping', 'ORM'));
    self::assertSame('Uuid', $blueprint->addUse('\Ramsey\Uuid\Uuid'));
    $first = $blueprint->addUse('Austral\EntityBundle\Entity\Entity');
    $second = $blueprint->addUse('Austral\EntityBundle\Entity\Entity');
    self::assertSame('Entity', $first);
    self::assertSame($first, $second, 'A class imported twice keeps its short name.');
    self::assertSame('PostTranslate', $blueprint->addUse('App\Entity\PostTranslate', 'PostAlias'), 'A class already imported keeps its first name.');
    self::assertSame('Uuid', $blueprint->addUse('Ramsey\Uuid\Uuid', 'RamseyUuid'), 'A class already imported keeps its first name.');
    $blueprint->setRepository('App\Repository\PostRepository');

    self::assertSame('PostRepository', $blueprint->getRepository());
    self::assertSame([
      'App\Repository\PostRepository',
      'Austral\EntityBundle\Entity\Entity',
      'Doctrine\ORM\Mapping as ORM',
      'Ramsey\Uuid\Uuid',
    ], $blueprint->getUses());
  }

  /**
   * testTheInterfacesAndTheirTemplate
   *
   * @return void
   */
  public function testTheInterfacesAndTheirTemplate(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $blueprint->addInterface('Austral\Contracts\Entity\EntityInterface')
      ->addInterface('Stringable', false)
      ->addInterface('Austral\Contracts\Entity\EntityInterface');

    self::assertSame(['EntityInterface', 'Stringable'], $blueprint->getInterfaces());
    self::assertSame(['EntityInterface'], $blueprint->getGenericInterfaces());
  }

  /**
   * testATraitIsReplacedAtItsPlace
   *
   * @return void
   */
  public function testATraitIsReplacedAtItsPlace(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $blueprint->addTrait('Vendor\First', false)
      ->addTrait('Vendor\Second')
      ->addTrait('Vendor\Third');

    $blueprint->replaceTrait('\Vendor\Second', 'Other\Replacement', false);

    self::assertSame(['First' => false, 'Replacement' => false, 'Third' => true], $blueprint->getTraits());
    self::assertSame(['Other\Replacement', 'Vendor\First', 'Vendor\Third'], $blueprint->getUses());
    self::assertTrue($blueprint->hasTrait('Other\Replacement'));
    self::assertFalse($blueprint->hasTrait('Vendor\Second'));
  }

  /**
   * testAMissingTraitIsAddedAtTheEnd
   *
   * @return void
   */
  public function testAMissingTraitIsAddedAtTheEnd(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $blueprint->addTrait('Vendor\First');

    $blueprint->replaceTrait('Vendor\Missing', 'Other\Replacement');

    self::assertSame(['First' => true, 'Replacement' => true], $blueprint->getTraits());
  }

  /**
   * testTheCodeOfTheClass
   *
   * @return void
   */
  public function testTheCodeOfTheClass(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $blueprint->addClassAttribute('#[First]')
      ->addClassAttribute('#[Second]')
      ->addProperty("  protected string \$name;\n\n")
      ->addConstructorLine("  \$this->name = '';  ")
      ->addMethod("  public function getName(): string\n  {\n    return \$this->name;\n  }\n")
      ->setToString('  return $this->name;  ');

    self::assertSame(['#[First]', '#[Second]'], $blueprint->getClassAttributes());
    self::assertSame(['  protected string $name;'], $blueprint->getProperties());
    self::assertSame(["\$this->name = '';"], $blueprint->getConstructorLines());
    self::assertSame(["  public function getName(): string\n  {\n    return \$this->name;\n  }"], $blueprint->getMethods());
    self::assertSame('return $this->name;', $blueprint->getToString());
  }

  /**
   * testTheParentIsImported
   *
   * @return void
   */
  public function testTheParentIsImported(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');

    self::assertSame($blueprint, $blueprint->setParent('\Austral\EntityBundle\Entity\Entity'));
    self::assertSame('Entity', $blueprint->getParent());
    self::assertSame(['Austral\EntityBundle\Entity\Entity'], $blueprint->getUses());
  }

  /**
   * conflictingClasses
   *
   * @return iterable<string, array{string, string, string, string}>
   */
  public static function conflictingClasses(): iterable
  {
    yield 'Collection' => ['App\Entity\Collection', 'Doctrine\Common\Collections\Collection', 'DoctrineCollection', 'Doctrine\Common\Collections\Collection as DoctrineCollection'];
    yield 'Entity' => ['App\Entity\Entity', 'Austral\EntityBundle\Entity\Entity', 'AustralEntity', 'Austral\EntityBundle\Entity\Entity as AustralEntity'];
    yield 'Uuid' => ['App\Entity\Uuid', 'Ramsey\Uuid\Uuid', 'RamseyUuid', 'Ramsey\Uuid\Uuid as RamseyUuid'];
    yield 'class of the namespace' => ['App\Entity\Blog\Post', 'App\Entity\Post', 'AppPost', 'App\Entity\Post as AppPost'];
  }

  /**
   * testAClassWithTheNameOfTheEntityIsAliased
   *
   * @param string $className Class of the entity
   * @param string $class     Imported class, with the short name of the entity
   * @param string $alias
   * @param string $use
   *
   * @return void
   */
  #[DataProvider('conflictingClasses')]
  public function testAClassWithTheNameOfTheEntityIsAliased(string $className, string $class, string $alias, string $use): void
  {
    $blueprint = new ClassBlueprint($className, 'app_entity', 'Entity.');

    self::assertSame($alias, $blueprint->addUse($class));
    self::assertSame($alias, $blueprint->addUse('\\'.$class), 'The alias is kept.');
    self::assertSame([$use], $blueprint->getUses());
  }

  /**
   * testTheAliasesOfSeveralClassesWithTheSameName
   *
   * @return void
   */
  public function testTheAliasesOfSeveralClassesWithTheSameName(): void
  {
    $blueprint = new ClassBlueprint('App\Entity\Collection', 'app_collection', 'Collection Entity.');

    self::assertSame('DoctrineCollection', $blueprint->addUse('Doctrine\Common\Collections\Collection'));
    self::assertSame('CollectionsCollection', $blueprint->addUse('Doctrine\Other\Collections\Collection'), 'The first candidate is taken: the namespace closest to the class.');
    self::assertSame('ORM', $blueprint->addUse('Vendor\Mapping', 'ORM'));
    self::assertSame('VendorORM', $blueprint->addUse('Vendor\ORM', 'ORM'), 'A taken alias is replaced.');
    self::assertSame('Collection2', $blueprint->addUse('Collection'), 'A number when every candidate is taken.');
    self::assertSame([
      'Collection as Collection2',
      'Doctrine\Common\Collections\Collection as DoctrineCollection',
      'Doctrine\Other\Collections\Collection as CollectionsCollection',
      'Vendor\Mapping as ORM',
      'Vendor\ORM as VendorORM',
    ], $blueprint->getUses());
  }
}
