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
 * Austral Components Capability.
 *
 * An entity with content blocks (content-block-bundle): the interface ComponentsInterface and the trait
 * EntityComponentsTrait. On a translated entity, they are on the translation: the blocks are by language, and the
 * entity renders the blocks of its current translation. For blocks shared by the languages, move them to the entity.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ComponentsCapability implements CapabilityInterface
{
  public const string NAME = 'components';

  public const string INTERFACE = 'Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface';

  public const string TRAIT = 'Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait';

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
    return 'Does the entity have content blocks (content-block-bundle)?';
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
    return interface_exists(self::INTERFACE) && trait_exists(self::TRAIT);
  }

  /**
   * {@inheritDoc}
   */
  public function apply(EntityContext $context): void
  {
    ($context->getTranslate() ?? $context->getMaster())
      ->addInterface(self::INTERFACE, false)
      ->addTrait(self::TRAIT, false);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    $owner = $context->getTranslate() ?? $context->getMaster();

    return [
      \sprintf('The blocks of <info>%s</info> are edited in the area "master": <info>austral:make:admin</info> adds its editor (ContentBlockField) to the form. Declare the other areas in <info>austral_content_block.areas.%s</info>.', $owner->getShortName(), $owner->getShortName()),
    ];
  }
}
