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

use Austral\Contracts\Domain\FilterByDomainInterface;
use Austral\MakerBundle\Entity\EntityContext;

/**
 * Austral Domain Capability.
 *
 * An entity filtered by domain (domain-bundle): the attribute DomainFilter, the interface FilterByDomainInterface
 * and the trait FilterByDomainTrait (field "domainId"). The options give the values of autoDomainId,
 * forAllDomainEnabled and autoAttachement. An entity of several domains (neither autoDomainId nor
 * forAllDomainEnabled) gets the field "domainIds" and its methods getDomainIds() / setDomainIds(), required by the
 * EntityMappingListener of domain-bundle.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class DomainCapability implements CapabilityInterface
{
  public const string NAME = 'domain';

  public const string OPTION_AUTO_DOMAIN_ID = 'domain-auto-id';

  public const string OPTION_FOR_ALL_DOMAINS = 'domain-for-all';

  public const string OPTION_AUTO_ATTACHEMENT = 'domain-auto-attachement';

  public const string ATTRIBUTE = 'Austral\DomainBundle\Attribute\DomainFilter';

  public const string TRAIT = 'Austral\DomainBundle\Entity\Traits\FilterByDomainTrait';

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
    return 'Is the entity filtered by domain (domain-bundle)?';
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
    return [
      self::OPTION_AUTO_DOMAIN_ID => [
        'question' => 'Does the entity belong to one domain, the current one when it is created (autoDomainId)?',
        'default' => true,
      ],
      self::OPTION_FOR_ALL_DOMAINS => [
        'question' => 'Can the entity belong to all the domains (forAllDomainEnabled)?',
        'default' => false,
      ],
      self::OPTION_AUTO_ATTACHEMENT => [
        'question' => 'Is the entity attached to the current domain when it has none (autoAttachement)?',
        'default' => true,
      ],
    ];
  }

  /**
   * {@inheritDoc}
   */
  public function isAvailable(): bool
  {
    return class_exists(self::ATTRIBUTE) && trait_exists(self::TRAIT);
  }

  /**
   * {@inheritDoc}
   */
  public function apply(EntityContext $context): void
  {
    $master = $context->getMaster();
    $attribute = $master->addUse(self::ATTRIBUTE);
    $master->addClassAttribute(\sprintf(
      '#[%s(autoDomainId: %s, forAllDomainEnabled: %s, autoAttachement: %s)]',
      $attribute,
      self::export($context->getOption(self::OPTION_AUTO_DOMAIN_ID, true)),
      self::export($context->getOption(self::OPTION_FOR_ALL_DOMAINS)),
      self::export($context->getOption(self::OPTION_AUTO_ATTACHEMENT, true)),
    ))
      ->addInterface(FilterByDomainInterface::class)
      ->addTrait(self::TRAIT);

    if (!self::hasSeveralDomains($context))
    {
      return;
    }
    $master->addProperty(<<<'PHP'
        /**
         * @var list<string> Ids of the domains of the entity
         */
        #[ORM\Column(name: 'domain_ids', type: 'json')]
        protected array $domainIds = [];
      PHP)
      ->addMethod(<<<'PHP'
          /**
           * getDomainIds
           *
           * @return list<string>
           */
          public function getDomainIds(): array
          {
            return $this->domainIds;
          }
        PHP)
      ->addMethod(<<<'PHP'
          /**
           * setDomainIds
           *
           * @param list<string> $domainIds
           *
           * @return $this
           */
          public function setDomainIds(array $domainIds): static
          {
            $this->domainIds = $domainIds;

            return $this;
          }
        PHP);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    return [];
  }

  /**
   * hasSeveralDomains
   *
   * @param EntityContext $context
   *
   * @return bool The entity belongs to several domains: neither autoDomainId nor forAllDomainEnabled
   */
  private static function hasSeveralDomains(EntityContext $context): bool
  {
    return !$context->getOption(self::OPTION_AUTO_DOMAIN_ID, true) && !$context->getOption(self::OPTION_FOR_ALL_DOMAINS);
  }

  /**
   * export
   *
   * @param bool $value
   *
   * @return string The value in PHP code
   */
  private static function export(bool $value): string
  {
    return $value ? 'true' : 'false';
  }
}
