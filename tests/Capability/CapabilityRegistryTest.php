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
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The registry keeps the capabilities whose bundle is installed, in the order of the priorities of their tags, and
 * drops a capability whose required capability is not installed (cropper without file), directly or through another
 * capability.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(CapabilityRegistry::class)]
final class CapabilityRegistryTest extends TestCase
{
  /**
   * testTheInstalledCapabilitiesAreKeptInTheirOrder
   *
   * @return void
   */
  public function testTheInstalledCapabilitiesAreKeptInTheirOrder(): void
  {
    $registry = new CapabilityRegistry([
      $first = $this->capability('first'),
      $this->capability('missing', available: false),
      $second = $this->capability('second'),
    ]);

    self::assertSame(['first' => $first, 'second' => $second], $registry->all());
    self::assertTrue($registry->has('first'));
    self::assertFalse($registry->has('missing'), 'A capability whose bundle is not installed is not proposed.');
    self::assertFalse($registry->has('unknown'));
    self::assertSame($second, $registry->get('second'));
  }

  /**
   * testNoCapability
   *
   * @return void
   */
  public function testNoCapability(): void
  {
    $registry = new CapabilityRegistry([]);

    self::assertSame([], $registry->all());
    self::assertFalse($registry->has(FileCapability::NAME));
    $registry->checkRequires([]);
  }

  /**
   * testTheCapabilitiesAreReadOnce
   * The capabilities can be a generator (tagged iterator): they are read the first time only.
   *
   * @return void
   */
  public function testTheCapabilitiesAreReadOnce(): void
  {
    $capability = $this->createMock(CapabilityInterface::class);
    $capability->expects(self::once())->method('isAvailable')->willReturn(true);
    $capability->method('getName')->willReturn('once');
    $capability->method('getRequires')->willReturn([]);
    $capabilities = (static function () use ($capability): \Generator {
      yield $capability;
    })();
    $registry = new CapabilityRegistry($capabilities);

    $first = array_keys($registry->all());
    $second = array_keys($registry->all());
    self::assertSame(['once'], $first);
    self::assertSame($first, $second, 'The capabilities are read once.');
    self::assertTrue($registry->has('once'));
  }

  /**
   * testACapabilityWhoseRequiredCapabilityIsNotInstalledIsDropped
   *
   * @return void
   */
  public function testACapabilityWhoseRequiredCapabilityIsNotInstalledIsDropped(): void
  {
    $registry = new CapabilityRegistry([
      $this->capability('file', available: false),
      $this->capability('cropper', requires: ['file']),
      $this->capability('domain'),
    ]);

    self::assertSame(['domain'], array_keys($registry->all()));
    self::assertFalse($registry->has('cropper'));
  }

  /**
   * testACapabilityWhoseRequiredCapabilityIsInstalledIsKept
   *
   * @return void
   */
  public function testACapabilityWhoseRequiredCapabilityIsInstalledIsKept(): void
  {
    $registry = new CapabilityRegistry([
      $this->capability('file'),
      $this->capability('cropper', requires: ['file']),
    ]);

    self::assertSame(['file', 'cropper'], array_keys($registry->all()));
  }

  /**
   * testTheTransitiveRequiresAreDropped
   * A needs B, B needs C, C is not installed: B is dropped, then A, whatever their order.
   *
   * @return void
   */
  public function testTheTransitiveRequiresAreDropped(): void
  {
    $registry = new CapabilityRegistry([
      $this->capability('a', requires: ['b']),
      $this->capability('b', requires: ['c']),
      $this->capability('c', available: false),
      $this->capability('domain'),
    ]);
    self::assertSame(['domain'], array_keys($registry->all()));

    $registry = new CapabilityRegistry([
      $this->capability('b', requires: ['c']),
      $this->capability('domain'),
      $this->capability('a', requires: ['b']),
    ]);
    self::assertSame(['domain'], array_keys($registry->all()), 'C is not given at all.');
  }

  /**
   * testTheTransitiveRequiresInstalledAreKept
   *
   * @return void
   */
  public function testTheTransitiveRequiresInstalledAreKept(): void
  {
    $registry = new CapabilityRegistry([
      $this->capability('a', requires: ['b']),
      $this->capability('b', requires: ['c']),
      $this->capability('c'),
    ]);

    self::assertSame(['a', 'b', 'c'], array_keys($registry->all()));
  }

  /**
   * testGetThrowsForACapabilityNotInstalled
   *
   * @return void
   */
  public function testGetThrowsForACapabilityNotInstalled(): void
  {
    $registry = new CapabilityRegistry([$this->capability('file'), $this->capability('domain'), $this->capability('seo', available: false)]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The capability "seo" is not installed (installed: "file", "domain").');

    $registry->get('seo');
  }

  /**
   * testCheckRequiresAcceptsTheRequiredCapabilitiesEnabled
   *
   * @return void
   */
  public function testCheckRequiresAcceptsTheRequiredCapabilitiesEnabled(): void
  {
    $registry = new CapabilityRegistry([$this->capability('file'), $this->capability('cropper', requires: ['file'])]);

    $registry->checkRequires(['file' => true, 'cropper' => true]);
    // A disabled capability needs nothing
    $registry->checkRequires(['file' => false, 'cropper' => false]);
    $registry->checkRequires(['file' => true]);
    // A capability not installed is not checked (the factory refuses it)
    $registry->checkRequires(['seo' => true]);
    $this->addToAssertionCount(1);
  }

  /**
   * testCheckRequiresThrowsWhenARequiredCapabilityIsNotEnabled
   *
   * @return void
   */
  public function testCheckRequiresThrowsWhenARequiredCapabilityIsNotEnabled(): void
  {
    $registry = new CapabilityRegistry([$this->capability('file'), $this->capability('cropper', requires: ['file'])]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The capability "cropper" needs the capability "file": add the option --file.');

    $registry->checkRequires(['file' => false, 'cropper' => true]);
  }

  /**
   * testTheCapabilitiesOfTheInstalledAustralBundles
   * With the Austral bundles installed, the cropper requires the files.
   *
   * @return void
   */
  public function testTheCapabilitiesOfTheInstalledAustralBundles(): void
  {
    AustralBundles::load();
    $registry = new CapabilityRegistry([new TimestampableCapability(), new TranslateCapability(), new FileCapability(), new CropperCapability(), new DomainCapability(), new ComponentsCapability()]);

    self::assertSame(['timestampable', 'translate', 'file', 'cropper', 'domain', 'components'], array_keys($registry->all()));

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The capability "cropper" needs the capability "file": add the option --file.');

    $registry->checkRequires([CropperCapability::NAME => true]);
  }

  /**
   * capability
   *
   * @param string       $name
   * @param bool         $available The bundle of the capability is installed
   * @param list<string> $requires
   *
   * @return CapabilityInterface
   */
  private function capability(string $name, bool $available = true, array $requires = []): CapabilityInterface
  {
    $capability = $this->createStub(CapabilityInterface::class);
    $capability->method('getName')->willReturn($name);
    $capability->method('isAvailable')->willReturn($available);
    $capability->method('getRequires')->willReturn($requires);

    return $capability;
  }
}
