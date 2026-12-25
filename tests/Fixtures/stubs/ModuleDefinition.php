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
 * Stub of Austral\AdminBundle\Module\ModuleDefinition (class of the Austral Admin Bundle), loaded by
 * Fixtures\AustralBundles::load() when the bundle is not installed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class ModuleDefinition
{
  /**
   * ModuleDefinition constructor
   *
   * @param array<string, mixed> $definition
   */
  private function __construct(private array $definition)
  {
  }

  /**
   * fromArray
   *
   * @param array<string, mixed> $definition
   *
   * @return self
   */
  public static function fromArray(array $definition): self
  {
    return new self($definition);
  }

  /**
   * getKey
   *
   * @return string
   */
  public function getKey(): string
  {
    return $this->definition['key'];
  }

  /**
   * getPath
   *
   * @return string
   */
  public function getPath(): string
  {
    return $this->definition['path'];
  }

  /**
   * getParentPath
   *
   * @return string|null
   */
  public function getParentPath(): ?string
  {
    return $this->definition['parent'];
  }
}
