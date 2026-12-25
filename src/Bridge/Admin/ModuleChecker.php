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

namespace Austral\MakerBundle\Bridge\Admin;

use Austral\AdminBundle\Module\ModuleDefinition;
use Austral\AdminBundle\Module\ModuleRegistry;

/**
 * Austral Module Checker.
 *
 * Checks the key and the parent of a new admin module before its Admin class is written: admin-bundle refuses them at
 * the compilation of the container, every command of the console would then fail. The modules of the application are read
 * from the registry of admin-bundle; without it, only the names are checked.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ModuleChecker
{
  /**
   * A key of a module, used in the URLs of the admin.
   */
  private const string KEY = '/^[A-Za-z0-9][A-Za-z0-9_-]*$/';

  /**
   * First segments of the URLs of the pages of the admin: refused for a module without parent.
   *
   * @var list<string>
   */
  private const array RESERVED = ['login', 'logout', 'me', 'password', 'two-factor'];

  /**
   * ModuleChecker constructor
   *
   * @param ModuleRegistry|null $registry
   */
  public function __construct(private readonly ?ModuleRegistry $registry = null)
  {
  }

  /**
   * check
   *
   * @param string      $key    Key of the new module
   * @param string|null $parent Keys of its parent joined by "/", null for none
   *
   * @return void
   *
   * @throws \InvalidArgumentException when the key is not valid or already used, or when the parent is not a module
   */
  public function check(string $key, ?string $parent): void
  {
    if (!preg_match(self::KEY, $key))
    {
      throw new \InvalidArgumentException(\sprintf('The key "%s" of the module must contain only letters, digits, "_" and "-": change --key.', $key));
    }
    if (null === $parent && \in_array($key, self::RESERVED, true))
    {
      throw new \InvalidArgumentException(\sprintf('The key "%s" is the one of a page of the admin (%s): give another one with --key.', $key, implode(', ', self::RESERVED)));
    }
    if (null === $this->registry)
    {
      return;
    }

    $modules = $this->modules($this->registry);
    if (null !== $parent && !isset($modules[$parent]))
    {
      throw new \InvalidArgumentException(\sprintf('The parent "%s" is not a module of the admin: change --parent. Modules: %s.', $parent, [] !== $modules ? implode(', ', array_keys($modules)) : 'none'));
    }
    $keys = null !== $parent ? "{$parent}/{$key}" : $key;
    if (isset($modules[$keys]) || $this->registry->has(null !== $parent ? "{$modules[$parent]->getPath()}/{$key}" : $key))
    {
      throw new \InvalidArgumentException(\sprintf('The admin has already a module "%s": give another key with --key.', $keys));
    }
  }

  /**
   * modules
   * The attribute AsAdminModule gives the keys of a parent, which can be other than its path (option "route").
   *
   * @param ModuleRegistry $registry
   *
   * @return array<string, ModuleDefinition> The modules by their keys and the ones of their parents, joined by "/"
   */
  private function modules(ModuleRegistry $registry): array
  {
    $keys = [];
    $modules = [];
    foreach ($registry->all() as $path => $definition)
    {
      $parent = $definition->getParentPath();
      $keys[$path] = null !== $parent ? "{$keys[$parent]}/{$definition->getKey()}" : $definition->getKey();
      $modules[$keys[$path]] = $definition;
    }

    return $modules;
  }
}
