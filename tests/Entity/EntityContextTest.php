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

namespace Austral\MakerBundle\Tests\Entity;

use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The context of the generation: the classes, the enabled capabilities and their options.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(EntityContext::class)]
final class EntityContextTest extends TestCase
{
  /**
   * testAnEntityWithoutTranslation
   *
   * @return void
   */
  public function testAnEntityWithoutTranslation(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $context = new EntityContext($master);

    self::assertSame($master, $context->getMaster());
    self::assertNull($context->getTranslate());
    self::assertFalse($context->isTranslated());
    self::assertFalse($context->isEnabled('file'));
    self::assertFalse($context->getOption('domain-for-all'));
    self::assertTrue($context->getOption('domain-auto-id', true), 'The default value of an option not given.');
  }

  /**
   * testATranslatedEntityWithCapabilitiesAndOptions
   *
   * @return void
   */
  public function testATranslatedEntityWithCapabilitiesAndOptions(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $translate = new ClassBlueprint('App\Entity\PostTranslate', 'app_post_translate', 'Translation.');
    $context = new EntityContext($master, $translate, ['translate' => true, 'file' => false], ['domain-auto-id' => false]);

    self::assertSame($translate, $context->getTranslate());
    self::assertTrue($context->isTranslated());
    self::assertTrue($context->isEnabled('translate'));
    self::assertFalse($context->isEnabled('file'));
    self::assertFalse($context->getOption('domain-auto-id', true));
  }
}
