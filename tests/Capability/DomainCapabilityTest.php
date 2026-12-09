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

use Austral\MakerBundle\Capability\DomainCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An entity filtered by domain (domain-bundle): the attribute DomainFilter with the values of its options, the
 * interface FilterByDomainInterface, the trait FilterByDomainTrait, and the property domainIds of an entity of several
 * domains.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(DomainCapability::class)]
final class DomainCapabilityTest extends TestCase
{
  /**
   * options
   *
   * @return iterable<string, array{array<string, bool>, string, bool}>
   */
  public static function options(): iterable
  {
    yield 'default values' => [[], '#[DomainFilter(autoDomainId: true, forAllDomainEnabled: false, autoAttachement: true)]', false];
    yield 'one domain, all domains' => [['domain-auto-id' => true, 'domain-for-all' => true], '#[DomainFilter(autoDomainId: true, forAllDomainEnabled: true, autoAttachement: true)]', false];
    yield 'all domains' => [['domain-auto-id' => false, 'domain-for-all' => true], '#[DomainFilter(autoDomainId: false, forAllDomainEnabled: true, autoAttachement: true)]', false];
    yield 'not attached' => [['domain-auto-attachement' => false], '#[DomainFilter(autoDomainId: true, forAllDomainEnabled: false, autoAttachement: false)]', false];
    yield 'several domains' => [['domain-auto-id' => false, 'domain-for-all' => false], '#[DomainFilter(autoDomainId: false, forAllDomainEnabled: false, autoAttachement: true)]', true];
    yield 'several domains, not attached' => [['domain-auto-id' => false, 'domain-for-all' => false, 'domain-auto-attachement' => false], '#[DomainFilter(autoDomainId: false, forAllDomainEnabled: false, autoAttachement: false)]', true];
  }

  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new DomainCapability();

    self::assertSame('domain', $capability->getName());
    self::assertSame('Is the entity filtered by domain (domain-bundle)?', $capability->getQuestion());
    self::assertSame([], $capability->getRequires());
    self::assertSame([
      'domain-auto-id' => [
        'question' => 'Does the entity belong to one domain, the current one when it is created (autoDomainId)?',
        'default' => true,
      ],
      'domain-for-all' => [
        'question' => 'Can the entity belong to all the domains (forAllDomainEnabled)?',
        'default' => false,
      ],
      'domain-auto-attachement' => [
        'question' => 'Is the entity attached to the current domain when it has none (autoAttachement)?',
        'default' => true,
      ],
    ], $capability->getOptions());
  }

  /**
   * testTheCapabilityIsAvailableWithDomainBundle
   *
   * @return void
   */
  public function testTheCapabilityIsAvailableWithDomainBundle(): void
  {
    AustralBundles::load();

    self::assertTrue(new DomainCapability()->isAvailable());
  }

  /**
   * testTheEntityIsFilteredByDomain
   * An entity of several domains (neither autoDomainId nor forAllDomainEnabled) gets the property domainIds and its
   * accessors; no step is left to the developer.
   *
   * @param array<string, bool> $options
   * @param string              $attribute
   * @param bool                $severalDomains
   *
   * @return void
   */
  #[DataProvider('options')]
  public function testTheEntityIsFilteredByDomain(array $options, string $attribute, bool $severalDomains): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $context = new EntityContext($master, null, ['domain' => true], $options);

    new DomainCapability()->apply($context);

    self::assertSame([$attribute], $master->getClassAttributes());
    self::assertSame(['FilterByDomainInterface'], $master->getInterfaces());
    self::assertSame(['FilterByDomainTrait' => true], $master->getTraits());
    self::assertSame([
      'Austral\Contracts\Domain\FilterByDomainInterface',
      'Austral\DomainBundle\Attribute\DomainFilter',
      'Austral\DomainBundle\Entity\Traits\FilterByDomainTrait',
    ], $master->getUses());
    self::assertSame([], new DomainCapability()->getNextSteps($context));
    if (!$severalDomains)
    {
      self::assertSame([], $master->getProperties());
      self::assertSame([], $master->getMethods());

      return;
    }
    $properties = implode("\n", $master->getProperties());
    self::assertStringContainsString("  #[ORM\\Column(name: 'domain_ids', type: 'json')]\n".'  protected array $domainIds = [];', $properties);
    self::assertStringContainsString('@var list<string>', $properties);
    $methods = implode("\n", $master->getMethods());
    self::assertStringContainsString("  public function getDomainIds(): array\n  {\n".'    return $this->domainIds;'."\n  }", $methods);
    self::assertStringContainsString('  public function setDomainIds(array $domainIds): static', $methods);
    self::assertStringContainsString('    $this->domainIds = $domainIds;', $methods);
    self::assertCount(2, $master->getMethods());
  }
}
