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

use Austral\MakerBundle\Entity\ClassBlueprint;

/**
 * Austral Admin Blueprint.
 *
 * What the template Admin.tpl.php writes for the Admin class of an entity: its imports, its attribute AsAdminModule
 * and the bodies of configureListMapper(), configureFilterMapper() and configureFormMapper().
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class AdminBlueprint
{
  /**
   * AdminBlueprint constructor
   *
   * @param string       $entityName       Short name of the entity
   * @param string       $attribute        Code of the attribute AsAdminModule
   * @param string       $translationKey   Key of the translations of the module (pages.names.<key>)
   * @param list<string> $uses             FQCN imported by the Admin class
   * @param list<string> $columns          Code of the columns of the list
   * @param list<string> $filters          Code of the filters
   * @param list<string> $searchProperties Properties of the search filter
   * @param list<string> $formFields       Code of the fields of the form
   */
  public function __construct(
    public string $entityName,
    public string $attribute,
    public string $translationKey,
    public array $uses,
    public array $columns,
    public array $filters,
    public array $searchProperties,
    public array $formFields,
  ) {
  }

  /**
   * getUses
   *
   * @return list<string> The imports, sorted alphabetically
   */
  public function getUses(): array
  {
    return ClassBlueprint::sortUses(array_values(array_unique($this->uses)));
  }

  /**
   * renderList
   *
   * @return string Body of configureListMapper()
   */
  public function renderList(): string
  {
    if ([] === $this->columns)
    {
      return "    // Add the columns of the list: \$event->getMapper()->add(new ValueColumn('name'));";
    }

    return self::chain('$event->getMapper()', $this->columns);
  }

  /**
   * renderFilters
   *
   * @return string Body of configureFilterMapper()
   */
  public function renderFilters(): string
  {
    $filters = $this->filters;
    if ([] !== $this->searchProperties)
    {
      array_unshift($filters, \sprintf("new SearchFilter('search', ['properties' => [%s]])", implode(', ', array_map(static fn (string $property): string => var_export($property, true), $this->searchProperties))));
    }
    if ([] === $filters)
    {
      return "    // Add the filters: \$event->getMapper()->filter()->add(new SearchFilter('search', ['properties' => ['name']]));";
    }

    return self::chain('$event->getMapper()->filter()', $filters);
  }

  /**
   * renderForm
   *
   * @return string Body of configureFormMapper()
   */
  public function renderForm(): string
  {
    if ([] === $this->formFields)
    {
      return "    // Add the fields of the form: \$event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')->add(TextField::create('name'));";
    }

    return self::chain("\$event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')", $this->formFields);
  }

  /**
   * chain
   *
   * @param string       $start First call of the chain
   * @param list<string> $items Arguments of the calls of add()
   *
   * @return string
   */
  private static function chain(string $start, array $items): string
  {
    $lines = ["    {$start}"];
    foreach ($items as $item)
    {
      $lines[] = "      ->add({$item})";
    }

    return implode("\n", $lines).';';
  }
}
