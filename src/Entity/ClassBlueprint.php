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

namespace Austral\MakerBundle\Entity;

use Symfony\Bundle\MakerBundle\Str;

/**
 * Austral Class Blueprint.
 *
 * What the template Entity.tpl.php writes for one entity class: its imports, parent class, interfaces, traits, class
 * attributes, properties, lines of the constructor, methods and body of __toString(). The capabilities fill it, the
 * template renders it. The code blocks (properties, methods) are indented by 2 spaces, without trailing new line.
 * An imported class whose short name is already used (the generated class, a class of its namespace or another
 * import) gets an alias: write the name returned by addUse() in the code.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ClassBlueprint
{
  /**
   * @var array<string, string|null> Imported classes: FQCN => alias
   */
  private array $uses = [];

  /**
   * @var array<string, string> Names used in the code (lowercase, as PHP compares them) => FQCN
   */
  private array $names = [];

  /**
   * @var string|null Name of the parent class in the code
   */
  private ?string $parent = null;

  /**
   * @var array<string, bool> Implemented interfaces: name in the code => generic (template "T of object")
   */
  private array $interfaces = [];

  /**
   * @var array<string, bool> Used traits: name in the code => generic (template "T of object")
   */
  private array $traits = [];

  /**
   * @var list<string>
   */
  private array $classAttributes = [];

  /**
   * @var list<string>
   */
  private array $properties = [];

  /**
   * @var list<string>
   */
  private array $constructorLines = [];

  /**
   * @var list<string>
   */
  private array $methods = [];

  /**
   * @var string|null Name of the repository class in the code
   */
  private ?string $repository = null;

  /**
   * @var string
   */
  private string $toString = 'return $this->id;';

  /**
   * ClassBlueprint constructor
   *
   * @param string $className   FQCN of the generated class
   * @param string $tableName   Name of the Doctrine table
   * @param string $description First line of the docblock of the class
   */
  public function __construct(
    private readonly string $className,
    private readonly string $tableName,
    private readonly string $description,
  ) {
    $this->names[strtolower($this->getShortName())] = ltrim($this->className, '\\');
  }

  /**
   * getClassName
   *
   * @return string FQCN of the generated class
   */
  public function getClassName(): string
  {
    return $this->className;
  }

  /**
   * getShortName
   *
   * @return string
   */
  public function getShortName(): string
  {
    return Str::getShortClassName(ltrim($this->className, '\\'));
  }

  /**
   * getNamespace
   *
   * @return string
   */
  public function getNamespace(): string
  {
    return self::namespaceOf(ltrim($this->className, '\\'));
  }

  /**
   * getTableName
   *
   * @return string
   */
  public function getTableName(): string
  {
    return $this->tableName;
  }

  /**
   * getDescription
   *
   * @return string
   */
  public function getDescription(): string
  {
    return $this->description;
  }

  /**
   * setParent
   *
   * @param string $class FQCN of the parent class
   *
   * @return $this
   */
  public function setParent(string $class): self
  {
    $this->parent = $this->addUse($class);

    return $this;
  }

  /**
   * getParent
   *
   * @return string|null Name of the parent class in the code, null without parent
   */
  public function getParent(): ?string
  {
    return $this->parent;
  }

  /**
   * setRepository
   *
   * @param string $class FQCN of the repository of the entity
   *
   * @return $this
   */
  public function setRepository(string $class): self
  {
    $this->repository = $this->addUse($class);

    return $this;
  }

  /**
   * getRepository
   *
   * @return string|null Name of the repository class in the code
   */
  public function getRepository(): ?string
  {
    return $this->repository;
  }

  /**
   * addUse
   * Imports a class (nothing for a class of the same namespace) and returns the name to write in the code. When the
   * name is already used by another class, the class is imported with an alias (Doctrine\Common\Collections\Collection
   * in a class "Collection": DoctrineCollection).
   *
   * @param string      $class FQCN
   * @param string|null $alias
   *
   * @return string The name of the class in the code: its alias or its short name
   */
  public function addUse(string $class, ?string $alias = null): string
  {
    $class = ltrim($class, '\\');
    $existing = $this->nameOf($class);
    if (null !== $existing)
    {
      return $existing;
    }

    $shortName = Str::getShortClassName($class);
    if (null === $alias && self::namespaceOf($class) === $this->getNamespace() && !isset($this->names[strtolower($shortName)]))
    {
      $this->names[strtolower($shortName)] = $class;

      return $shortName;
    }

    $name = $alias ?? $shortName;
    if (isset($this->names[strtolower($name)]))
    {
      $name = $this->uniqueAlias($class);
    }
    $this->uses[$class] = $name === $shortName ? null : $name;
    $this->names[strtolower($name)] = $class;

    return $name;
  }

  /**
   * getUses
   *
   * @return list<string> The imports, sorted alphabetically ("Doctrine\ORM\Mapping as ORM" for an alias)
   */
  public function getUses(): array
  {
    $uses = [];
    foreach ($this->uses as $class => $alias)
    {
      $uses[] = null !== $alias ? "{$class} as {$alias}" : $class;
    }

    return self::sortUses($uses);
  }

  /**
   * sortUses
   * Sorts import statements in alphabetical order, as PHP-CS-Fixer does (ordered_imports).
   *
   * @param list<string> $uses FQCN, followed by " as <alias>" for an alias
   *
   * @return list<string>
   */
  public static function sortUses(array $uses): array
  {
    usort($uses, static fn (string $first, string $second): int => strcasecmp(str_replace('\\', ' ', $first), str_replace('\\', ' ', $second)));

    return $uses;
  }

  /**
   * addInterface
   *
   * @param string $interface FQCN
   * @param bool   $generic   the interface has a template "T of object" (@implements Interface<object>)
   *
   * @return $this
   */
  public function addInterface(string $interface, bool $generic = true): self
  {
    $this->interfaces[$this->addUse($interface)] = $generic;

    return $this;
  }

  /**
   * getInterfaces
   *
   * @return list<string> Names of the interfaces in the code
   */
  public function getInterfaces(): array
  {
    return array_keys($this->interfaces);
  }

  /**
   * getGenericInterfaces
   *
   * @return list<string> Names of the interfaces with a template (written "@implements Interface<object>")
   */
  public function getGenericInterfaces(): array
  {
    return array_keys(array_filter($this->interfaces));
  }

  /**
   * addTrait
   *
   * @param string $trait   FQCN
   * @param bool   $generic the trait has a template "T of object" (@use Trait<object>)
   *
   * @return $this
   */
  public function addTrait(string $trait, bool $generic = true): self
  {
    $this->traits[$this->addUse($trait)] = $generic;

    return $this;
  }

  /**
   * replaceTrait
   * Replaces a trait by another one at the same place (added at the end when the trait is not used).
   *
   * @param string $trait       FQCN of the replaced trait
   * @param string $replacement FQCN of the new trait
   * @param bool   $generic     the new trait has a template "T of object"
   *
   * @return $this
   */
  public function replaceTrait(string $trait, string $replacement, bool $generic = true): self
  {
    $trait = ltrim($trait, '\\');
    $name = $this->nameOf($trait);
    if (null === $name || !\array_key_exists($name, $this->traits))
    {
      return $this->addTrait($replacement, $generic);
    }
    unset($this->uses[$trait], $this->names[strtolower($name)]);
    $replacementName = $this->addUse($replacement);
    $traits = [];
    foreach ($this->traits as $traitName => $isGeneric)
    {
      if ($traitName === $name)
      {
        $traits[$replacementName] = $generic;
      }
      else
      {
        $traits[$traitName] = $isGeneric;
      }
    }
    $this->traits = $traits;

    return $this;
  }

  /**
   * getTraits
   *
   * @return array<string, bool> Names of the traits in the code => generic
   */
  public function getTraits(): array
  {
    return $this->traits;
  }

  /**
   * hasTrait
   *
   * @param string $trait FQCN
   *
   * @return bool
   */
  public function hasTrait(string $trait): bool
  {
    $name = $this->nameOf(ltrim($trait, '\\'));

    return null !== $name && \array_key_exists($name, $this->traits);
  }

  /**
   * addClassAttribute
   *
   * @param string $attribute Code of the attribute, e.g. "#[Translate(relationClass: PostTranslate::class)]"
   *
   * @return $this
   */
  public function addClassAttribute(string $attribute): self
  {
    $this->classAttributes[] = $attribute;

    return $this;
  }

  /**
   * getClassAttributes
   *
   * @return list<string>
   */
  public function getClassAttributes(): array
  {
    return $this->classAttributes;
  }

  /**
   * addProperty
   *
   * @param string $code Docblock, attributes and declaration of the property, indented by 2 spaces
   *
   * @return $this
   */
  public function addProperty(string $code): self
  {
    $this->properties[] = rtrim($code);

    return $this;
  }

  /**
   * getProperties
   *
   * @return list<string>
   */
  public function getProperties(): array
  {
    return $this->properties;
  }

  /**
   * addConstructorLine
   *
   * @param string $line Statement added to the constructor, e.g. "$this->translates = new ArrayCollection();"
   *
   * @return $this
   */
  public function addConstructorLine(string $line): self
  {
    $this->constructorLines[] = trim($line);

    return $this;
  }

  /**
   * getConstructorLines
   *
   * @return list<string>
   */
  public function getConstructorLines(): array
  {
    return $this->constructorLines;
  }

  /**
   * addMethod
   *
   * @param string $code Docblock and method, indented by 2 spaces
   *
   * @return $this
   */
  public function addMethod(string $code): self
  {
    $this->methods[] = rtrim($code);

    return $this;
  }

  /**
   * getMethods
   *
   * @return list<string>
   */
  public function getMethods(): array
  {
    return $this->methods;
  }

  /**
   * setToString
   *
   * @param string $statement Body of __toString(), e.g. "return $this->id;"
   *
   * @return $this
   */
  public function setToString(string $statement): self
  {
    $this->toString = trim($statement);

    return $this;
  }

  /**
   * getToString
   *
   * @return string
   */
  public function getToString(): string
  {
    return $this->toString;
  }

  /**
   * nameOf
   *
   * @param string $class FQCN, without leading "\"
   *
   * @return string|null The name of the class in the code, null when it is not imported nor used
   */
  private function nameOf(string $class): ?string
  {
    if (\array_key_exists($class, $this->uses))
    {
      return $this->uses[$class] ?? Str::getShortClassName($class);
    }
    $shortName = Str::getShortClassName($class);

    return ($this->names[strtolower($shortName)] ?? null) === $class ? $shortName : null;
  }

  /**
   * uniqueAlias
   * An alias not used yet: the short name prefixed by the vendor (DoctrineCollection), then by the parent
   * namespaces, then numbered.
   *
   * @param string $class FQCN
   *
   * @return string
   */
  private function uniqueAlias(string $class): string
  {
    $parts = explode('\\', $class);
    $shortName = (string) array_pop($parts);
    $candidates = [];
    if ([] !== $parts)
    {
      $candidates[] = $parts[0].$shortName;
    }
    for ($index = \count($parts) - 1; $index >= 0; --$index)
    {
      $candidates[] = implode('', \array_slice($parts, $index)).$shortName;
    }
    foreach ($candidates as $candidate)
    {
      if (!isset($this->names[strtolower($candidate)]))
      {
        return $candidate;
      }
    }
    $number = 2;
    while (isset($this->names[strtolower($shortName.$number)]))
    {
      ++$number;
    }

    return $shortName.$number;
  }

  /**
   * namespaceOf
   *
   * @param string $class FQCN, without leading "\"
   *
   * @return string The namespace of the class, empty for a class without namespace
   */
  private static function namespaceOf(string $class): string
  {
    return str_contains($class, '\\') ? Str::getNamespace($class) : '';
  }
}
