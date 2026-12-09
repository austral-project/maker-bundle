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

use Austral\Contracts\File\FileInterface;
use Austral\MakerBundle\Entity\EntityContext;

/**
 * Austral File Capability.
 *
 * An entity with files uploaded by entity-file-bundle: the interface FileInterface and the trait EntityFileTrait.
 * They are on the entity, also when it is translated (the attributes of the fields of the translation are read
 * with the ones of the entity).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class FileCapability implements CapabilityInterface
{
  public const string NAME = 'file';

  public const string TRAIT = 'Austral\EntityFileBundle\Entity\Traits\EntityFileTrait';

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
    return 'Does the entity have files (uploads of entity-file-bundle)?';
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
    $context->getMaster()
      ->addInterface(FileInterface::class)
      ->addTrait(self::TRAIT);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    return [
      'Add the attributes of the file fields (<info>use Austral\EntityFileBundle\Attribute as AustralFile;</info>): #[AustralFile\Path], #[AustralFile\UploadParameters], #[AustralFile\ImageSize].',
    ];
  }
}
