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

namespace Austral\MakerBundle\Tests\Capability;

use Austral\MakerBundle\Capability\CropperCapability;
use Austral\MakerBundle\Capability\FileCapability;
use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cropped images of entity-file-bundle: CropperInterface and EntityFileCropperTrait on the entity; on a translated
 * entity, on the translation, and the entity reads them with EntityFileCropperTranslateMasterTrait.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(CropperCapability::class)]
final class CropperCapabilityTest extends TestCase
{
  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new CropperCapability();

    self::assertSame('cropper', $capability->getName());
    self::assertSame('Are the images of the entity cropped (cropper of entity-file-bundle)?', $capability->getQuestion());
    self::assertSame([FileCapability::NAME], $capability->getRequires());
    self::assertSame([], $capability->getOptions());
  }

  /**
   * testTheCapabilityIsAvailableWithEntityFileBundle
   *
   * @return void
   */
  public function testTheCapabilityIsAvailableWithEntityFileBundle(): void
  {
    AustralBundles::load();

    self::assertTrue(new CropperCapability()->isAvailable());
  }

  /**
   * testTheImagesOfAnEntityAreCropped
   *
   * @return void
   */
  public function testTheImagesOfAnEntityAreCropped(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $context = new EntityContext($master, null, ['file' => true, 'cropper' => true]);

    new CropperCapability()->apply($context);

    self::assertSame(['CropperInterface'], $master->getInterfaces());
    self::assertSame(['EntityFileCropperTrait' => true], $master->getTraits());
    self::assertSame(['Austral\Contracts\File\CropperInterface', 'Austral\EntityFileBundle\Entity\Traits\EntityFileCropperTrait'], $master->getUses());
    self::assertSame([], new CropperCapability()->getNextSteps($context));
  }

  /**
   * testTheCroppingDataOfATranslatedEntityAreStoredByItsTranslation
   *
   * @return void
   */
  public function testTheCroppingDataOfATranslatedEntityAreStoredByItsTranslation(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $master->addTrait('Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait', false)
      ->addTrait(TranslateCapability::MASTER_TRAIT)
      ->addTrait('Austral\EntityFileBundle\Entity\Traits\EntityFileTrait');
    $translate = new ClassBlueprint('App\Entity\PostTranslate', 'app_post_translate', 'Translation.');

    new CropperCapability()->apply(new EntityContext($master, $translate, ['translate' => true, 'file' => true, 'cropper' => true]));

    self::assertSame(['CropperInterface'], $translate->getInterfaces());
    self::assertSame(['EntityFileCropperTrait' => true], $translate->getTraits());
    self::assertSame(['CropperInterface'], $master->getInterfaces());
    // The trait of the translated entity is replaced at its place
    self::assertSame(['EntityTimestampableTrait' => false, 'EntityFileCropperTranslateMasterTrait' => true, 'EntityFileTrait' => true], $master->getTraits());
    self::assertNotContains(TranslateCapability::MASTER_TRAIT, $master->getUses());
    self::assertContains(CropperCapability::TRANSLATE_MASTER_TRAIT, $master->getUses());
    self::assertFalse($master->hasTrait(TranslateCapability::MASTER_TRAIT));
  }
}
