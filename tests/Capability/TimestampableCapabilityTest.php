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

use Austral\MakerBundle\Capability\TimestampableCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The dates of creation and of update: the trait EntityTimestampableTrait of entity-bundle (not generic).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(TimestampableCapability::class)]
final class TimestampableCapabilityTest extends TestCase
{
  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new TimestampableCapability();

    self::assertSame('timestampable', $capability->getName());
    self::assertSame('Add the dates of creation and of update (fields "created" and "updated")?', $capability->getQuestion());
    self::assertSame([], $capability->getRequires());
    self::assertSame([], $capability->getOptions());
  }

  /**
   * testTheCapabilityIsAvailableWithEntityBundle
   *
   * @return void
   */
  public function testTheCapabilityIsAvailableWithEntityBundle(): void
  {
    AustralBundles::load();

    self::assertTrue(new TimestampableCapability()->isAvailable());
  }

  /**
   * testTheTraitIsAddedToTheEntity
   *
   * @return void
   */
  public function testTheTraitIsAddedToTheEntity(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $translate = new ClassBlueprint('App\Entity\PostTranslate', 'app_post_translate', 'Translation.');
    $context = new EntityContext($master, $translate, ['timestampable' => true]);

    new TimestampableCapability()->apply($context);

    self::assertSame(['EntityTimestampableTrait' => false], $master->getTraits());
    self::assertSame(['Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait'], $master->getUses());
    self::assertSame([], $master->getInterfaces());
    self::assertSame([], $translate->getTraits(), 'The dates are on the entity, not on its translation.');
    self::assertSame([], new TimestampableCapability()->getNextSteps($context));
  }
}
