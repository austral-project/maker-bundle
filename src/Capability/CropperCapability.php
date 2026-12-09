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

use Austral\Contracts\File\CropperInterface;
use Austral\MakerBundle\Entity\EntityContext;

/**
 * Austral Cropper Capability.
 *
 * The images of the entity are cropped (entity-file-bundle): the interface CropperInterface and the trait
 * EntityFileCropperTrait. On a translated entity, the cropping data are stored by the translation, and the entity
 * reads them with EntityFileCropperTranslateMasterTrait (instead of EntityTranslateMasterTrait). Applied after the
 * capabilities "file" and "translate".
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class CropperCapability implements CapabilityInterface
{
  public const string NAME = 'cropper';

  public const string TRAIT = 'Austral\EntityFileBundle\Entity\Traits\EntityFileCropperTrait';

  public const string TRANSLATE_MASTER_TRAIT = 'Austral\EntityFileBundle\Bridge\EntityTranslate\Entity\Traits\EntityFileCropperTranslateMasterTrait';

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
    return 'Are the images of the entity cropped (cropper of entity-file-bundle)?';
  }

  /**
   * {@inheritDoc}
   */
  public function getRequires(): array
  {
    return [FileCapability::NAME];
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
    $master = $context->getMaster();
    $translate = $context->getTranslate();
    if (null === $translate)
    {
      $master->addInterface(CropperInterface::class)
        ->addTrait(self::TRAIT);

      return;
    }

    $translate->addInterface(CropperInterface::class)
      ->addTrait(self::TRAIT);
    // The entity reads the cropping data of its current translation
    $master->addInterface(CropperInterface::class)
      ->replaceTrait(TranslateCapability::MASTER_TRAIT, self::TRANSLATE_MASTER_TRAIT);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    return [];
  }
}
