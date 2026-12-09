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

use Austral\MakerBundle\Capability\FileCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The files of entity-file-bundle: the interface FileInterface and the trait EntityFileTrait, on the entity also when
 * it is translated.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(FileCapability::class)]
final class FileCapabilityTest extends TestCase
{
  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new FileCapability();

    self::assertSame('file', $capability->getName());
    self::assertSame('Does the entity have files (uploads of entity-file-bundle)?', $capability->getQuestion());
    self::assertSame([], $capability->getRequires());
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

    self::assertTrue(new FileCapability()->isAvailable());
  }

  /**
   * testTheInterfaceAndTheTraitAreAddedToTheEntity
   *
   * @return void
   */
  public function testTheInterfaceAndTheTraitAreAddedToTheEntity(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $translate = new ClassBlueprint('App\Entity\PostTranslate', 'app_post_translate', 'Translation.');
    $context = new EntityContext($master, $translate, ['file' => true]);

    new FileCapability()->apply($context);

    self::assertSame(['FileInterface'], $master->getInterfaces());
    self::assertSame(['FileInterface'], $master->getGenericInterfaces());
    self::assertSame(['EntityFileTrait' => true], $master->getTraits());
    self::assertSame(['Austral\Contracts\File\FileInterface', 'Austral\EntityFileBundle\Entity\Traits\EntityFileTrait'], $master->getUses());
    self::assertSame([], $translate->getInterfaces(), 'The files are read on the entity.');
  }

  /**
   * testTheNextStepsGiveTheAttributesOfTheFileFields
   *
   * @return void
   */
  public function testTheNextStepsGiveTheAttributesOfTheFileFields(): void
  {
    $steps = new FileCapability()->getNextSteps(new EntityContext(new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.')));

    self::assertCount(1, $steps);
    self::assertStringContainsString('use Austral\EntityFileBundle\Attribute as AustralFile;', $steps[0]);
    self::assertStringContainsString('#[AustralFile\Path], #[AustralFile\UploadParameters], #[AustralFile\ImageSize]', $steps[0]);
  }
}
