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

use Austral\MakerBundle\Capability\ComponentsCapability;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Symfony\Bundle\MakerBundle\Str;
use Symfony\Component\String\UnicodeString;

/**
 * Austral Admin Blueprint Factory.
 *
 * Reads the Doctrine metadata of an entity (and of its translation) and creates the blueprint of its Admin class:
 * the columns, filters and fields of its fields (AdminFieldMapper), the editor of its content blocks (area "master")
 * when it or its translation has some, the attribute AsAdminModule and the key of its translations. The key of the
 * module and the key of its translations are computed as admin-bundle does (AsAdminModule::getKey(),
 * ModuleDefinition::getTranslationKey()).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AdminBlueprintFactory
{
  public const string ADMIN = 'Austral\AdminBundle\Admin\Admin';

  public const string AS_ADMIN_MODULE = 'Austral\AdminBundle\Attribute\AsAdminModule';

  public const string LIST_EVENT = 'Austral\AdminBundle\Event\ListAdminEvent';

  public const string FILTER_EVENT = 'Austral\AdminBundle\Event\FilterAdminEvent';

  public const string FORM_EVENT = 'Austral\AdminBundle\Event\FormAdminEvent';

  public const string CONTENT_BLOCK_FIELD = 'Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField';

  /**
   * AdminBlueprintFactory constructor
   *
   * @param AdminFieldMapper $mapper
   */
  public function __construct(private readonly AdminFieldMapper $mapper)
  {
  }

  /**
   * create
   *
   * @param ClassMetadata<object>      $metadata           Metadata of the entity
   * @param ClassMetadata<object>|null $translateMetadata  Metadata of its translation, null when it is not translated
   * @param string                     $adminClass         FQCN of the Admin class
   * @param string                     $entityManagerClass FQCN of the entity manager of the entity (its service id)
   * @param string|null                $key                Key of the module, from the name of the Admin class when null
   * @param string|null                $parent             Keys of the parent module joined by "/"
   *
   * @return AdminBlueprint
   */
  public function create(ClassMetadata $metadata, ?ClassMetadata $translateMetadata, string $adminClass, string $entityManagerClass, ?string $key = null, ?string $parent = null): AdminBlueprint
  {
    $code = $this->collectCode($this->collectFields($metadata, $translateMetadata), $metadata->hasField('updated'), $entityManagerClass);
    if ($this->hasComponents($metadata, $translateMetadata))
    {
      $code['formFields'][] = "ContentBlockField::create('master')";
      $code['uses'][] = self::CONTENT_BLOCK_FIELD;
    }
    $parent = null !== $parent && '' !== trim($parent, '/') ? trim($parent, '/') : null;
    $moduleKey = $key ?? self::moduleKey($adminClass);
    $entityClass = $metadata->getName();
    // An entity with the short name of an imported class (Admin) is written with its full name
    $isImported = !\in_array(Str::getShortClassName($entityClass), array_map(Str::getShortClassName(...), array_diff($code['uses'], [$entityClass])), true);

    return new AdminBlueprint(
      Str::getShortClassName($entityClass),
      $this->moduleAttribute($entityManagerClass, $isImported ? Str::getShortClassName($entityClass) : "\\{$entityClass}", $key, $parent),
      self::translationKey(null !== $parent ? "{$parent}/{$moduleKey}" : $moduleKey),
      $isImported ? [...$code['uses'], $entityClass] : $code['uses'],
      $code['columns'],
      $code['filters'],
      $code['searchProperties'],
      $code['formFields'],
    );
  }

  /**
   * moduleKey
   * The key of a module declared by AsAdminModule without key (AsAdminModule::getKey()): the name of the Admin class
   * without "Admin", in kebab case (BlogPostAdmin: blog-post).
   *
   * @param string $adminClass FQCN of the Admin class
   *
   * @return string
   */
  public static function moduleKey(string $adminClass): string
  {
    $name = (string) preg_replace('/Admin$/', '', Str::getShortClassName($adminClass));

    return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', '' !== $name ? $name : 'admin'));
  }

  /**
   * translationKey
   * The key of the translations of a module (ModuleDefinition::getTranslationKey()): its path in camel case.
   *
   * @param string $path Keys of the module and of its parents, joined by "/" (catalog/blog-post)
   *
   * @return string
   */
  public static function translationKey(string $path): string
  {
    return new UnicodeString($path)->camel()->toString();
  }

  /**
   * collectFields
   * The fields of the entity, then the ones of its translation (a field of the entity is not replaced): its fields
   * (not the identifier) and its single valued associations.
   *
   * @param ClassMetadata<object>      $metadata          Metadata of the entity
   * @param ClassMetadata<object>|null $translateMetadata Metadata of its translation
   *
   * @return array<string, AdminField> Name of the field => field
   */
  private function collectFields(ClassMetadata $metadata, ?ClassMetadata $translateMetadata): array
  {
    $fields = [];
    foreach ([$metadata, $translateMetadata] as $index => $classMetadata)
    {
      if (null === $classMetadata)
      {
        continue;
      }
      $translated = 1 === $index;
      foreach ($classMetadata->getFieldNames() as $name)
      {
        if (isset($fields[$name]) || $classMetadata->isIdentifier($name))
        {
          continue;
        }
        $field = $this->mapper->mapField($name, $classMetadata->getTypeOfField($name), $translated, $this->isUpload($classMetadata, $name), $this->enumClass($classMetadata, $name));
        if (null !== $field)
        {
          $fields[$name] = $field;
        }
      }
      foreach ($classMetadata->getAssociationNames() as $name)
      {
        $targetClass = $classMetadata->getAssociationTargetClass($name);
        if (isset($fields[$name]) || null === $targetClass || !$classMetadata->isSingleValuedAssociation($name))
        {
          continue;
        }
        $field = $this->mapper->mapAssociation($name, $targetClass);
        if (null !== $field)
        {
          $fields[$name] = $field;
        }
      }
    }

    return $fields;
  }

  /**
   * collectCode
   * The code of the columns, filters and fields of the form of the fields, and the classes it uses.
   *
   * @param array<string, AdminField> $fields             The fields of the entity and of its translation
   * @param bool                      $updated            the entity has the date of update (column "updated")
   * @param string                    $entityManagerClass FQCN of the entity manager of the entity
   *
   * @return array{uses: list<string>, columns: list<string>, filters: list<string>, searchProperties: list<string>, formFields: list<string>}
   */
  private function collectCode(array $fields, bool $updated, string $entityManagerClass): array
  {
    $uses = [self::ADMIN, self::AS_ADMIN_MODULE, self::LIST_EVENT, self::FILTER_EVENT, self::FORM_EVENT, ltrim($entityManagerClass, '\\')];
    $columns = [];
    $filters = [];
    $searchProperties = [];
    $formFields = [];
    foreach ($fields as $field)
    {
      array_push($uses, ...$field->uses);
      if (null !== $field->column)
      {
        $columns[] = $field->column;
      }
      if (null !== $field->filter)
      {
        $filters[] = $field->filter;
      }
      if ($field->searchable)
      {
        $searchProperties[] = $field->name;
      }
      if (null !== $field->formField)
      {
        $formFields[] = $field->formField;
      }
    }
    if ([] !== $searchProperties)
    {
      $uses[] = AdminFieldMapper::SEARCH_FILTER;
    }
    if ($updated)
    {
      $columns[] = "new DateColumn('updated', ['date_format' => 'd/m/Y'])";
      $uses[] = AdminFieldMapper::DATE_COLUMN;
    }

    return [
      'uses' => $uses,
      'columns' => $columns,
      'filters' => $filters,
      'searchProperties' => $searchProperties,
      'formFields' => $formFields,
    ];
  }

  /**
   * moduleAttribute
   * The class of the entity is given: admin-bundle does not find it from an entity manager of the application, and the
   * EntityField of the other forms needs it to create and edit the entity.
   *
   * @param string      $entityManagerClass FQCN of the entity manager of the entity
   * @param string      $entity             Name of the class of the entity in the code
   * @param string|null $key                Key of the module, none in the attribute when null
   * @param string|null $parent             Keys of the parent module joined by "/", none when null
   *
   * @return string Code of the attribute AsAdminModule
   */
  private function moduleAttribute(string $entityManagerClass, string $entity, ?string $key, ?string $parent): string
  {
    $arguments = [];
    if (null !== $key)
    {
      $arguments[] = 'key: '.var_export($key, true);
    }
    if (null !== $parent)
    {
      $arguments[] = 'parent: '.var_export($parent, true);
    }
    $arguments[] = \sprintf('entityManager: %s::class', Str::getShortClassName(ltrim($entityManagerClass, '\\')));
    $arguments[] = "entity: {$entity}::class";

    return \sprintf('#[AsAdminModule(%s)]', implode(', ', $arguments));
  }

  /**
   * hasComponents
   *
   * @param ClassMetadata<object>      $metadata          Metadata of the entity
   * @param ClassMetadata<object>|null $translateMetadata Metadata of its translation
   *
   * @return bool The entity or its translation has content blocks (ComponentsInterface of content-block-bundle)
   */
  private function hasComponents(ClassMetadata $metadata, ?ClassMetadata $translateMetadata): bool
  {
    foreach ([$metadata, $translateMetadata] as $classMetadata)
    {
      if (null !== $classMetadata && is_a($classMetadata->getName(), ComponentsCapability::INTERFACE, true))
      {
        return true;
      }
    }

    return false;
  }

  /**
   * enumClass
   * The enumeration is the type of the property, as Doctrine reads it.
   *
   * @param ClassMetadata<object> $metadata
   * @param string                $name     Name of the field
   *
   * @return string|null FQCN of the enumeration of the field, null when it has none
   */
  private function enumClass(ClassMetadata $metadata, string $name): ?string
  {
    $class = $metadata->getReflectionClass();
    if (!$class->hasProperty($name))
    {
      return null;
    }
    $type = $class->getProperty($name)->getType();

    return $type instanceof \ReflectionNamedType && is_a($type->getName(), \BackedEnum::class, true) ? $type->getName() : null;
  }

  /**
   * isUpload
   *
   * @param ClassMetadata<object> $metadata
   * @param string                $name     Name of the field
   *
   * @return bool The property has an upload attribute of entity-file-bundle
   */
  private function isUpload(ClassMetadata $metadata, string $name): bool
  {
    $class = $metadata->getReflectionClass();
    if (!$class->hasProperty($name))
    {
      return false;
    }
    foreach ($class->getProperty($name)->getAttributes() as $attribute)
    {
      if (\in_array($attribute->getName(), AdminFieldMapper::UPLOAD_ATTRIBUTES, true))
      {
        return true;
      }
    }

    return false;
  }
}
