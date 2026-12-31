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

use Symfony\Bundle\MakerBundle\Str;

/**
 * Austral Admin Field Mapper.
 *
 * The column of the list (list-bundle), the filter (filter-bundle) and the field of the form (form-bundle) of a
 * field of an entity, from its Doctrine type:
 *
 *   string, ascii_string, guid      ValueColumn, search filter, TextField
 *   text                            TextareaField
 *   boolean                         SwitchColumn (changed from the list), BooleanFilter, SwitchField
 *   integer, smallint, bigint,
 *   float, smallfloat, decimal      ValueColumn, NumberField
 *   date*                           DateColumn, DateField
 *   datetime*, datetimetz*          DateColumn with the time, SymfonyField (DateTimeType)
 *   time*                           TimeField
 *   field of an enumeration         ValueColumn, EnumFilter, SelectField
 *   field with an upload attribute  UploadField (entity-file-bundle)
 *   many-to-one, one-to-one         ValueColumn, EntityField
 *
 * The other types (json...), the collections and the fields managed by Austral (id, dates, language, domain,
 * cropping data, position) are not added. A field of the translation has no filter: the filters read the entity.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AdminFieldMapper
{
  public const string VALUE_COLUMN = 'Austral\ListBundle\Column\ValueColumn';

  public const string SWITCH_COLUMN = 'Austral\ListBundle\Column\SwitchColumn';

  public const string DATE_COLUMN = 'Austral\ListBundle\Column\DateColumn';

  public const string BOOLEAN_FILTER = 'Austral\FilterBundle\Filter\BooleanFilter';

  public const string ENUM_FILTER = 'Austral\FilterBundle\Filter\EnumFilter';

  public const string SEARCH_FILTER = 'Austral\FilterBundle\Filter\SearchFilter';

  public const string TEXT_FIELD = 'Austral\FormBundle\Field\TextField';

  public const string TEXTAREA_FIELD = 'Austral\FormBundle\Field\TextareaField';

  public const string SWITCH_FIELD = 'Austral\FormBundle\Field\SwitchField';

  public const string NUMBER_FIELD = 'Austral\FormBundle\Field\NumberField';

  public const string DATE_FIELD = 'Austral\FormBundle\Field\DateField';

  public const string TIME_FIELD = 'Austral\FormBundle\Field\TimeField';

  public const string SYMFONY_FIELD = 'Austral\FormBundle\Field\SymfonyField';

  public const string DATE_TIME_TYPE = 'Symfony\Component\Form\Extension\Core\Type\DateTimeType';

  public const string SELECT_FIELD = 'Austral\FormBundle\Field\SelectField';

  public const string UPLOAD_FIELD = 'Austral\FormBundle\Field\UploadField';

  public const string ENTITY_FIELD = 'Austral\FormBundle\Field\EntityField';

  /**
   * Attributes of entity-file-bundle marking a file field.
   *
   * @var list<string>
   */
  public const array UPLOAD_ATTRIBUTES = [
    'Austral\EntityFileBundle\Attribute\Path',
    'Austral\EntityFileBundle\Attribute\UploadParameters',
  ];

  /**
   * Doctrine types whose column stores one case of an enumeration.
   *
   * @var list<string>
   */
  private const array ENUM_TYPES = ['string', 'ascii_string', 'text', 'integer', 'smallint', 'bigint', 'enum'];

  /**
   * Fields managed by Austral (traits of the capabilities, associations of a translated entity).
   *
   * @var list<string>
   */
  public const array EXCLUDED = [
    'id',
    'created',
    'updated',
    'language',
    'isReferent',
    'master',
    'translates',
    'domainId',
    'cropperData',
    'position',
    'componentsUpdated',
  ];

  /**
   * mapField
   *
   * @param string      $name       Name of the field
   * @param string|null $type       Doctrine type of the field
   * @param bool        $translated the field is a field of the translation of the entity
   * @param bool        $upload     the field has an upload attribute of entity-file-bundle
   * @param string|null $enumClass  FQCN of the enumeration of the field, null when it has none
   *
   * @return AdminField|null Null for an excluded field or a type without column, filter nor field
   */
  public function mapField(string $name, ?string $type, bool $translated = false, bool $upload = false, ?string $enumClass = null): ?AdminField
  {
    if (\in_array($name, self::EXCLUDED, true))
    {
      return null;
    }
    $quoted = var_export($name, true);
    if ($upload)
    {
      return new AdminField($name, formField: "UploadField::create({$quoted})", uses: [self::UPLOAD_FIELD]);
    }

    if (null !== $enumClass)
    {
      return \in_array($type, self::ENUM_TYPES, true) ? $this->mapEnum($name, $enumClass, $translated) : null;
    }

    return match ($type)
    {
      'string', 'ascii_string', 'guid' => new AdminField(
        $name,
        column: "new ValueColumn({$quoted})",
        searchable: !$translated,
        formField: "TextField::create({$quoted})",
        uses: [self::VALUE_COLUMN, self::TEXT_FIELD],
      ),
      'text' => new AdminField($name, formField: "TextareaField::create({$quoted})", uses: [self::TEXTAREA_FIELD]),
      'boolean' => new AdminField(
        $name,
        column: "new SwitchColumn({$quoted}, \$event->toggle({$quoted}))",
        filter: $translated ? null : "new BooleanFilter({$quoted})",
        formField: "SwitchField::create({$quoted})",
        uses: $translated ? [self::SWITCH_COLUMN, self::SWITCH_FIELD] : [self::SWITCH_COLUMN, self::BOOLEAN_FILTER, self::SWITCH_FIELD],
      ),
      'integer', 'smallint', 'bigint', 'float', 'smallfloat', 'decimal' => new AdminField(
        $name,
        column: "new ValueColumn({$quoted})",
        formField: "NumberField::create({$quoted})",
        uses: [self::VALUE_COLUMN, self::NUMBER_FIELD],
      ),
      'date', 'date_immutable' => new AdminField(
        $name,
        column: "new DateColumn({$quoted}, ['date_format' => 'd/m/Y'])",
        formField: "DateField::create({$quoted})",
        uses: [self::DATE_COLUMN, self::DATE_FIELD],
      ),
      // DateField has no time: it would be set to 00:00 each time the form is saved
      'datetime', 'datetime_immutable', 'datetimetz', 'datetimetz_immutable' => new AdminField(
        $name,
        column: "new DateColumn({$quoted}, ['date_format' => 'd/m/Y H:i'])",
        formField: "SymfonyField::create({$quoted}, DateTimeType::class, ['form_options' => ['widget' => 'single_text']])",
        uses: [self::DATE_COLUMN, self::SYMFONY_FIELD, self::DATE_TIME_TYPE],
      ),
      'time', 'time_immutable' => new AdminField($name, formField: "TimeField::create({$quoted})", uses: [self::TIME_FIELD]),
      default => null,
    };
  }

  /**
   * mapAssociation
   * A single valued association (many-to-one, one-to-one): its target in the list and a select in the form.
   *
   * @param string $name        Name of the association
   * @param string $targetClass FQCN of the target entity
   *
   * @return AdminField|null Null for an excluded association
   */
  public function mapAssociation(string $name, string $targetClass): ?AdminField
  {
    if (\in_array($name, self::EXCLUDED, true))
    {
      return null;
    }
    $quoted = var_export($name, true);
    $targetClass = ltrim($targetClass, '\\');
    $targetName = Str::getShortClassName($targetClass);

    return new AdminField(
      $name,
      column: "new ValueColumn({$quoted})",
      formField: "EntityField::create({$quoted}, {$targetName}::class)",
      uses: [self::VALUE_COLUMN, self::ENTITY_FIELD, $targetClass],
    );
  }

  /**
   * mapEnum
   * A case of an enumeration: its value in the list, its cases in the filter and in the form.
   *
   * @param string $name       Name of the field
   * @param string $enumClass  FQCN of the enumeration
   * @param bool   $translated the field is a field of the translation of the entity
   *
   * @return AdminField
   */
  private function mapEnum(string $name, string $enumClass, bool $translated): AdminField
  {
    $quoted = var_export($name, true);
    $enumClass = ltrim($enumClass, '\\');
    $enumName = Str::getShortClassName($enumClass);

    return new AdminField(
      $name,
      column: "new ValueColumn({$quoted})",
      filter: $translated ? null : "new EnumFilter({$quoted}, ['enum' => {$enumName}::class])",
      formField: "SelectField::create({$quoted}, [], ['enum' => {$enumName}::class])",
      uses: [self::VALUE_COLUMN, ...($translated ? [] : [self::ENUM_FILTER]), self::SELECT_FIELD, $enumClass],
    );
  }
}
