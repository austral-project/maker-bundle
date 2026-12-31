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

use Austral\MakerBundle\Capability\CapabilityInterface;
use Austral\MakerBundle\Capability\CapabilityRegistry;
use Austral\MakerBundle\Capability\ComponentsCapability;
use Austral\MakerBundle\Capability\CropperCapability;
use Austral\MakerBundle\Capability\DomainCapability;
use Austral\MakerBundle\Capability\FileCapability;
use Austral\MakerBundle\Capability\TimestampableCapability;
use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\Entity\EntityContextFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Without the Austral bundles (the dependencies of maker-bundle only), no capability is available. Each test runs in
 * a separate process: the other tests declare the classes of the bundles (Fixtures\AustralBundles).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(TimestampableCapability::class)]
#[CoversClass(TranslateCapability::class)]
#[CoversClass(FileCapability::class)]
#[CoversClass(CropperCapability::class)]
#[CoversClass(DomainCapability::class)]
#[CoversClass(ComponentsCapability::class)]
#[CoversClass(CapabilityRegistry::class)]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CapabilitiesNotInstalledTest extends TestCase
{
  /**
   * capabilities
   *
   * @return iterable<string, array{class-string<CapabilityInterface>, list<string>}>
   */
  public static function capabilities(): iterable
  {
    yield 'timestampable' => [TimestampableCapability::class, [TimestampableCapability::TRAIT]];
    yield 'translate' => [TranslateCapability::class, [TranslateCapability::ATTRIBUTE, TranslateCapability::MASTER_TRAIT, TranslateCapability::CHILD_TRAIT]];
    yield 'file' => [FileCapability::class, [FileCapability::TRAIT]];
    yield 'cropper' => [CropperCapability::class, [CropperCapability::TRAIT]];
    yield 'domain' => [DomainCapability::class, [DomainCapability::ATTRIBUTE, DomainCapability::TRAIT]];
    yield 'components' => [ComponentsCapability::class, [ComponentsCapability::INTERFACE, ComponentsCapability::TRAIT]];
  }

  /**
   * testTheCapabilityIsNotAvailableWithoutItsBundle
   *
   * @param class-string<CapabilityInterface> $class
   * @param list<string>                      $classes Classes of the bundle read by the capability
   *
   * @return void
   */
  #[DataProvider('capabilities')]
  public function testTheCapabilityIsNotAvailableWithoutItsBundle(string $class, array $classes): void
  {
    foreach ($classes as $bundleClass)
    {
      if (class_exists($bundleClass) || interface_exists($bundleClass) || trait_exists($bundleClass))
      {
        self::markTestSkipped(\sprintf('The bundle of "%s" is installed.', $bundleClass));
      }
    }

    $capability = new $class();

    self::assertFalse($capability->isAvailable());
  }

  /**
   * testTheRegistryIsEmptyWithoutTheBundles
   *
   * @return void
   */
  public function testTheRegistryIsEmptyWithoutTheBundles(): void
  {
    if (trait_exists(FileCapability::TRAIT))
    {
      self::markTestSkipped('entity-file-bundle is installed.');
    }
    $registry = new CapabilityRegistry([new TimestampableCapability(), new TranslateCapability(), new FileCapability(), new CropperCapability(), new DomainCapability(), new ComponentsCapability()]);

    self::assertSame([], $registry->all());

    // A capability of a bundle not installed cannot be enabled
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The capability "translate" is not installed (installed: "").');

    new EntityContextFactory($registry)->create('App\Entity\Post', 'App\Repository\PostRepository', 'App\Entity\PostTranslate', 'App\Repository\PostTranslateRepository', [TranslateCapability::NAME => true]);
  }
}
