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

use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\MakerBundle\Entity\EntityContext;

/**
 * Austral Translate Capability.
 *
 * A translated entity (entity-translate-bundle): the fields of the entity which change with the language are in a
 * second entity, "<Name>Translate", one by language. The entity gets the attribute Translate, the interface
 * TranslateMasterInterface, the trait EntityTranslateMasterTrait and the association "translates"; the translation
 * gets the interface TranslateChildInterface, the trait EntityTranslateChildTrait and the association "master".
 * The translation class is created by EntityContextFactory when this capability is enabled.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class TranslateCapability implements CapabilityInterface
{
  public const string NAME = 'translate';

  public const string ATTRIBUTE = 'Austral\EntityTranslateBundle\Attribute\Translate';

  public const string MASTER_TRAIT = 'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait';

  public const string CHILD_TRAIT = 'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait';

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
    return 'Is the entity translated (its translated fields in a second entity "...Translate", one by language)?';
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
    return [];
  }

  /**
   * {@inheritDoc}
   */
  public function isAvailable(): bool
  {
    return class_exists(self::ATTRIBUTE) && trait_exists(self::MASTER_TRAIT) && trait_exists(self::CHILD_TRAIT);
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
      return;
    }

    // The entity
    $translateName = $master->addUse($translate->getClassName());
    $attribute = $master->addUse(self::ATTRIBUTE);
    $collection = $master->addUse('Doctrine\Common\Collections\Collection');
    $arrayCollection = $master->addUse('Doctrine\Common\Collections\ArrayCollection');
    $childInterface = $master->addUse(TranslateChildInterface::class);
    $master->addClassAttribute("#[{$attribute}(relationClass: {$translateName}::class)]")
      ->addInterface(TranslateMasterInterface::class)
      ->addTrait(self::MASTER_TRAIT)
      ->addProperty(<<<PHP
          /**
           * @var {$collection}<int, {$childInterface}<object>>
           */
          #[ORM\\OneToMany(targetEntity: {$translateName}::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
          protected {$collection} \$translates;
        PHP)
      ->addConstructorLine("\$this->translates = new {$arrayCollection}();")
      ->addMethod(<<<PHP
          /**
           * getTranslateClassname
           *
           * @return class-string<{$translateName}>
           */
          public function getTranslateClassname(): string
          {
            return {$translateName}::class;
          }
        PHP)
      ->addMethod(<<<PHP
          /**
           * createNewTranslateByLanguage
           * A new translation in the current language, the referent when it is the first one.
           *
           * @return {$translateName}
           */
          public function createNewTranslateByLanguage(): {$translateName}
          {
            \$translate = new {$translateName}();
            \$translate->setMaster(\$this);
            \$translate->setIsReferent(0 === \\count(\$this->getTranslatesByLanguage()));
            \$translate->setLanguage(\$this->getLanguageCurrent());
            \$this->setTranslateCurrent(\$translate);

            return \$translate;
          }
        PHP);

    // The translation
    $masterName = $translate->addUse($master->getClassName());
    $masterInterface = $translate->addUse(TranslateMasterInterface::class);
    $translate->addInterface(TranslateChildInterface::class)
      ->addTrait(self::CHILD_TRAIT)
      ->addProperty(<<<PHP
          /**
           * @var {$masterInterface}<object>
           */
          #[ORM\\ManyToOne(targetEntity: {$masterName}::class, inversedBy: 'translates')]
          #[ORM\\JoinColumn(name: 'master_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
          protected {$masterInterface} \$master;
        PHP);
  }

  /**
   * {@inheritDoc}
   */
  public function getNextSteps(EntityContext $context): array
  {
    $translate = $context->getTranslate();

    return null === $translate ? [] : [
      \sprintf('Add the translated fields to <info>%s</info> and the other ones to <info>%s</info>.', $translate->getShortName(), $context->getMaster()->getShortName()),
    ];
  }
}
