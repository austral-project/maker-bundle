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

use Austral\MakerBundle\Capability\ComponentsCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The content blocks of content-block-bundle: the interface ComponentsInterface and the trait EntityComponentsTrait,
 * on the entity, or on its translation when it is translated (blocks by language).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(ComponentsCapability::class)]
final class ComponentsCapabilityTest extends TestCase
{
  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new ComponentsCapability();

    self::assertSame('components', $capability->getName());
    self::assertSame('Does the entity have content blocks (content-block-bundle)?', $capability->getQuestion());
    self::assertSame([], $capability->getRequires());
    self::assertSame([], $capability->getOptions());
  }

  /**
   * testTheCapabilityIsAvailableWithContentBlockBundle
   *
   * @return void
   */
  public function testTheCapabilityIsAvailableWithContentBlockBundle(): void
  {
    AustralBundles::load();

    self::assertTrue(new ComponentsCapability()->isAvailable());
  }

  /**
   * testTheInterfaceAndTheTraitAreAddedToTheEntity
   *
   * @return void
   */
  public function testTheInterfaceAndTheTraitAreAddedToTheEntity(): void
  {
    $master = new ClassBlueprint('App\Entity\Page', 'app_page', 'Page Entity.');
    $context = new EntityContext($master, null, ['components' => true]);

    new ComponentsCapability()->apply($context);

    self::assertSame(['ComponentsInterface'], $master->getInterfaces());
    self::assertSame([], $master->getGenericInterfaces());
    self::assertSame(['EntityComponentsTrait' => false], $master->getTraits());
    self::assertSame(['Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface', 'Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait'], $master->getUses());
    self::assertSame([
      'The blocks of <info>Page</info> are edited in the area "master": <info>austral:make:admin</info> adds its editor (ContentBlockField) to the form. Declare the other areas in <info>austral_content_block.areas.Page</info>.',
    ], new ComponentsCapability()->getNextSteps($context));
  }

  /**
   * testTheBlocksOfATranslatedEntityAreOnItsTranslation
   *
   * @return void
   */
  public function testTheBlocksOfATranslatedEntityAreOnItsTranslation(): void
  {
    $master = new ClassBlueprint('App\Entity\Page', 'app_page', 'Page Entity.');
    $translate = new ClassBlueprint('App\Entity\PageTranslate', 'app_page_translate', 'Translation.');
    $context = new EntityContext($master, $translate, ['translate' => true, 'components' => true]);

    new ComponentsCapability()->apply($context);

    self::assertSame(['ComponentsInterface'], $translate->getInterfaces());
    self::assertSame(['EntityComponentsTrait' => false], $translate->getTraits());
    self::assertSame([], $master->getInterfaces(), 'The entity renders the blocks of its current translation.');
    self::assertSame([], $master->getTraits());
    self::assertStringContainsString('<info>austral_content_block.areas.PageTranslate</info>', new ComponentsCapability()->getNextSteps($context)[0]);
  }
}
