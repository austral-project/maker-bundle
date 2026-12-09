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

use Austral\MakerBundle\Entity\EntityContext;

/**
 * Austral Timestampable Capability.
 *
 * The dates of creation and of update of the entity ("created", "updated", filled by Gedmo), with the trait
 * EntityTimestampableTrait of entity-bundle.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class TimestampableCapability implements CapabilityInterface
{
  public const string NAME = 'timestampable';

  public const string TRAIT = 'Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait';

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return self::NAME;
  }

  /**
   * {@inheritDoc}
   */
  public function getQuestion(): string
  {
    return 'Add the dates of creation and of update (fields "created" and "updated")?';
  }

  /**
   * {@inheritDoc}
   */
  public function getRequires(): array
  {
    return [];
  }

  /**
   * {@inheritDoc}
   */
  public function getOptions(): array
  {
    return [];
  }

  /**
   * {@inheritDoc}
   */
  public function isAvailable(): bool
  {
    return trait_exists(self::TRAIT);
  }

  /**
   * {@inheritDoc}
   */
  public function apply(EntityContext $context): void
  {
    $context->getMaster()->addTrait(self::TRAIT, false);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    return [];
  }
}
