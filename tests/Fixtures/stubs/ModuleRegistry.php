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

namespace Austral\AdminBundle\Module;

/**
 * Stub of Austral\AdminBundle\Module\ModuleRegistry (class of the Austral Admin Bundle), loaded by
 * Fixtures\AustralBundles::load() when the bundle is not installed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ModuleRegistry
{
  /**
   * ModuleRegistry constructor
   *
   * @param array<string, array<string, mixed>> $rawDefinitions Definitions by path, the parents first
   */
  public function __construct(private readonly array $rawDefinitions = [])
  {
  }

  /**
   * all
   *
   * @return array<string, ModuleDefinition> By path
   */
  public function all(): array
  {
    return array_map(ModuleDefinition::fromArray(...), $this->rawDefinitions);
  }

  /**
   * has
   *
   * @param string $path
   *
   * @return bool
   */
  public function has(string $path): bool
  {
    return isset($this->rawDefinitions[$path]);
  }
}
