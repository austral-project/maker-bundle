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

namespace Austral\MakerBundle\Capability;

/**
 * Austral Capability Registry.
 *
 * The capabilities of austral:make:entity whose bundle is installed, in the order of the priorities of their tags.
 * A capability whose required capability is not installed, directly or through another capability, is not kept.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class CapabilityRegistry
{
  /**
   * @var array<string, CapabilityInterface>|null
   */
  private ?array $available = null;

  /**
   * CapabilityRegistry constructor
   *
   * @param iterable<CapabilityInterface> $capabilities All the capabilities (tag "austral_maker.capability")
   */
  public function __construct(private readonly iterable $capabilities)
  {
  }

  /**
   * all
   *
   * @return array<string, CapabilityInterface> The installed capabilities by name
   */
  public function all(): array
  {
    if (null === $this->available)
    {
      $available = [];
      foreach ($this->capabilities as $capability)
      {
        if ($capability->isAvailable())
        {
          $available[$capability->getName()] = $capability;
        }
      }
      // A removed capability can make another one unavailable (A needs B, B needs C): until nothing changes
      $removed = true;
      while ($removed)
      {
        $removed = false;
        foreach ($available as $name => $capability)
        {
          foreach ($capability->getRequires() as $required)
          {
            if (!isset($available[$required]))
            {
              unset($available[$name]);
              $removed = true;
              break;
            }
          }
        }
      }
      $this->available = $available;
    }

    return $this->available;
  }

  /**
   * has
   *
   * @param string $name
   *
   * @return bool
   */
  public function has(string $name): bool
  {
    return isset($this->all()[$name]);
  }

  /**
   * get
   *
   * @param string $name
   *
   * @return CapabilityInterface
   *
   * @throws \InvalidArgumentException when the capability is not installed
   */
  public function get(string $name): CapabilityInterface
  {
    return $this->all()[$name] ?? throw new \InvalidArgumentException(\sprintf('The capability "%s" is not installed (installed: "%s").', $name, implode('", "', array_keys($this->all()))));
  }

  /**
   * checkRequires
   * Checks that the capabilities required by the enabled ones are enabled.
   *
   * @param array<string, bool> $enabled Capability name => enabled
   *
   * @return void
   *
   * @throws \InvalidArgumentException when a required capability is not enabled
   */
  public function checkRequires(array $enabled): void
  {
    foreach ($this->all() as $name => $capability)
    {
      if (!($enabled[$name] ?? false))
      {
        continue;
      }
      foreach ($capability->getRequires() as $required)
      {
        if (!($enabled[$required] ?? false))
        {
          throw new \InvalidArgumentException(\sprintf('The capability "%s" needs the capability "%s": add the option --%s.', $name, $required, $required));
        }
      }
    }
  }
}
