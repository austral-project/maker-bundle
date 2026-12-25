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

namespace Austral\MakerBundle\Tests\Fixtures;

use Doctrine\Persistence\Mapping\ClassMetadata;

/**
 * Doctrine metadata of a fixture entity, written by the test: its fields with their type and its associations.
 *
 * @template T of object
 *
 * @implements ClassMetadata<T>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class FakeClassMetadata implements ClassMetadata
{
  /**
   * FakeClassMetadata constructor
   *
   * @param class-string<T>                                         $name         Class of the entity
   * @param array<string, string>                                   $fields       Name of the field => Doctrine type
   * @param array<string, array{target: string|null, single: bool}> $associations Name of the association => target and single valued
   * @param list<string>                                            $identifier   Names of the identifier fields
   * @param string                                                  $tableName    Name of the table
   */
  public function __construct(
    private readonly string $name,
    private readonly array $fields = [],
    private readonly array $associations = [],
    private readonly array $identifier = ['id'],
    private readonly string $tableName = '',
  ) {
  }

  /**
   * getTableName
   * A method of the metadata of the ORM, not of the interface.
   *
   * @return string
   */
  public function getTableName(): string
  {
    return $this->tableName;
  }

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * {@inheritDoc}
   */
  public function getIdentifier(): array
  {
    return $this->identifier;
  }

  /**
   * {@inheritDoc}
   */
  public function getReflectionClass(): \ReflectionClass
  {
    return new \ReflectionClass($this->name);
  }

  /**
   * {@inheritDoc}
   */
  public function isIdentifier(string $fieldName): bool
  {
    return \in_array($fieldName, $this->identifier, true);
  }

  /**
   * {@inheritDoc}
   */
  public function hasField(string $fieldName): bool
  {
    return isset($this->fields[$fieldName]);
  }

  /**
   * {@inheritDoc}
   */
  public function hasAssociation(string $fieldName): bool
  {
    return isset($this->associations[$fieldName]);
  }

  /**
   * {@inheritDoc}
   */
  public function isSingleValuedAssociation(string $fieldName): bool
  {
    return $this->associations[$fieldName]['single'] ?? false;
  }

  /**
   * {@inheritDoc}
   */
  public function isCollectionValuedAssociation(string $fieldName): bool
  {
    return isset($this->associations[$fieldName]) && !$this->associations[$fieldName]['single'];
  }

  /**
   * {@inheritDoc}
   */
  public function getFieldNames(): array
  {
    return array_keys($this->fields);
  }

  /**
   * {@inheritDoc}
   */
  public function getIdentifierFieldNames(): array
  {
    return $this->identifier;
  }

  /**
   * {@inheritDoc}
   */
  public function getAssociationNames(): array
  {
    return array_keys($this->associations);
  }

  /**
   * {@inheritDoc}
   */
  public function getTypeOfField(string $fieldName): ?string
  {
    return $this->fields[$fieldName] ?? null;
  }

  /**
   * {@inheritDoc}
   */
  public function getAssociationTargetClass(string $assocName): ?string
  {
    return $this->associations[$assocName]['target'] ?? null;
  }

  /**
   * {@inheritDoc}
   */
  public function isAssociationInverseSide(string $assocName): bool
  {
    return false;
  }

  /**
   * {@inheritDoc}
   */
  public function getAssociationMappedByTargetField(string $assocName): string
  {
    return '';
  }

  /**
   * {@inheritDoc}
   */
  public function getIdentifierValues(object $object): array
  {
    return [];
  }
}
