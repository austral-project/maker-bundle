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

use Austral\MakerBundle\Admin\AdminField;
use Austral\MakerBundle\Admin\AdminFieldMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The column, filter and form field of a field of an entity, from its Doctrine type.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(AdminFieldMapper::class)]
#[CoversClass(AdminField::class)]
final class AdminFieldMapperTest extends TestCase
{
  /**
   * types
   *
   * @return iterable<string, array{string, string|null, string|null, bool, string|null, list<string>}>
   */
  public static function types(): iterable
  {
    foreach (['string', 'ascii_string', 'guid'] as $type)
    {
      yield $type => [$type, "new ValueColumn('name')", null, true, "TextField::create('name')", [AdminFieldMapper::VALUE_COLUMN, AdminFieldMapper::TEXT_FIELD]];
    }
    yield 'text' => ['text', null, null, false, "TextareaField::create('name')", [AdminFieldMapper::TEXTAREA_FIELD]];
    yield 'boolean' => ['boolean', "new SwitchColumn('name', \$event->toggle('name'))", "new BooleanFilter('name')", false, "SwitchField::create('name')", [AdminFieldMapper::SWITCH_COLUMN, AdminFieldMapper::BOOLEAN_FILTER, AdminFieldMapper::SWITCH_FIELD]];
    foreach (['integer', 'smallint', 'bigint', 'float', 'smallfloat', 'decimal'] as $type)
    {
      yield $type => [$type, "new ValueColumn('name')", null, false, "NumberField::create('name')", [AdminFieldMapper::VALUE_COLUMN, AdminFieldMapper::NUMBER_FIELD]];
    }
    foreach (['date', 'date_immutable', 'datetime', 'datetime_immutable', 'datetimetz', 'datetimetz_immutable'] as $type)
    {
      yield $type => [$type, "new DateColumn('name', ['date_format' => 'd/m/Y'])", null, false, "DateField::create('name')", [AdminFieldMapper::DATE_COLUMN, AdminFieldMapper::DATE_FIELD]];
    }
    foreach (['time', 'time_immutable'] as $type)
    {
      yield $type => [$type, null, null, false, "TimeField::create('name')", [AdminFieldMapper::TIME_FIELD]];
    }
  }

  /**
   * testTheFieldOfAType
   *
   * @param string       $type
   * @param string|null  $column
   * @param string|null  $filter
   * @param bool         $searchable
   * @param string|null  $formField
   * @param list<string> $uses
   *
   * @return void
   */
  #[DataProvider('types')]
  public function testTheFieldOfAType(string $type, ?string $column, ?string $filter, bool $searchable, ?string $formField, array $uses): void
  {
    $field = new AdminFieldMapper()->mapField('name', $type);

    self::assertNotNull($field);
    self::assertSame('name', $field->name);
    self::assertSame($column, $field->column);
    self::assertSame($filter, $field->filter);
    self::assertSame($searchable, $field->searchable);
    self::assertSame($formField, $field->formField);
    self::assertSame($uses, $field->uses);
  }

  /**
   * testAFieldOfTheTranslationHasNoFilter
   *
   * @return void
   */
  public function testAFieldOfTheTranslationHasNoFilter(): void
  {
    $mapper = new AdminFieldMapper();

    $title = $mapper->mapField('title', 'string', translated: true);
    self::assertNotNull($title);
    self::assertFalse($title->searchable, 'The search filter reads the entity.');
    self::assertSame("new ValueColumn('title')", $title->column);

    $isActive = $mapper->mapField('isActive', 'boolean', translated: true);
    self::assertNotNull($isActive);
    self::assertNull($isActive->filter);
    self::assertSame([AdminFieldMapper::SWITCH_COLUMN, AdminFieldMapper::SWITCH_FIELD], $isActive->uses);
  }

  /**
   * testAnUploadFieldIsAnUploadWhateverItsType
   *
   * @return void
   */
  public function testAnUploadFieldIsAnUploadWhateverItsType(): void
  {
    $field = new AdminFieldMapper()->mapField('image', 'string', upload: true);

    self::assertEquals(new AdminField('image', formField: "UploadField::create('image')", uses: [AdminFieldMapper::UPLOAD_FIELD]), $field);
  }

  /**
   * testTheNameIsQuoted
   *
   * @return void
   */
  public function testTheNameIsQuoted(): void
  {
    $field = new AdminFieldMapper()->mapField("it's", 'text');

    self::assertNotNull($field);
    self::assertSame("TextareaField::create('it\\'s')", $field->formField);
  }

  /**
   * testATypeWithoutFieldIsNotAdded
   *
   * @return void
   */
  public function testATypeWithoutFieldIsNotAdded(): void
  {
    $mapper = new AdminFieldMapper();

    self::assertNull($mapper->mapField('metadata', 'json'));
    self::assertNull($mapper->mapField('values', 'simple_array'));
    self::assertNull($mapper->mapField('unknown', null));
  }

  /**
   * testTheFieldsManagedByAustralAreNotAdded
   *
   * @return void
   */
  public function testTheFieldsManagedByAustralAreNotAdded(): void
  {
    $mapper = new AdminFieldMapper();

    foreach (AdminFieldMapper::EXCLUDED as $name)
    {
      self::assertNull($mapper->mapField($name, 'string'), $name);
      self::assertNull($mapper->mapField($name, 'string', upload: true), $name);
      self::assertNull($mapper->mapAssociation($name, 'App\Entity\Post'), $name);
    }
  }

  /**
   * testASingleValuedAssociation
   *
   * @return void
   */
  public function testASingleValuedAssociation(): void
  {
    $mapper = new AdminFieldMapper();

    self::assertEquals(new AdminField(
      'category',
      column: "new ValueColumn('category')",
      formField: "EntityField::create('category', Category::class)",
      uses: [AdminFieldMapper::VALUE_COLUMN, AdminFieldMapper::ENTITY_FIELD, 'App\Entity\Category'],
    ), $mapper->mapAssociation('category', '\App\Entity\Category'));

    $field = $mapper->mapAssociation('owner', 'User');
    self::assertNotNull($field);
    self::assertSame("EntityField::create('owner', User::class)", $field->formField);
    self::assertSame('User', $field->uses[2]);
  }
}
