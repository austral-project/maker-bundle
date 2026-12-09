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

use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\Entity\ClassBlueprint;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A translated entity (entity-translate-bundle): the entity gets the attribute Translate, TranslateMasterInterface,
 * EntityTranslateMasterTrait, the association "translates" and the abstract methods of the trait; its translation
 * gets TranslateChildInterface, EntityTranslateChildTrait and the association "master".
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(TranslateCapability::class)]
final class TranslateCapabilityTest extends TestCase
{
  /**
   * testTheCapabilityIsDescribed
   *
   * @return void
   */
  public function testTheCapabilityIsDescribed(): void
  {
    $capability = new TranslateCapability();

    self::assertSame('translate', $capability->getName());
    self::assertSame('Is the entity translated (its translated fields in a second entity "...Translate", one by language)?', $capability->getQuestion());
    self::assertSame([], $capability->getRequires());
    self::assertSame([], $capability->getOptions());
  }

  /**
   * testTheCapabilityIsAvailableWithEntityTranslateBundle
   *
   * @return void
   */
  public function testTheCapabilityIsAvailableWithEntityTranslateBundle(): void
  {
    AustralBundles::load();

    self::assertTrue(new TranslateCapability()->isAvailable());
  }

  /**
   * testNothingIsAddedWithoutTranslationClass
   *
   * @return void
   */
  public function testNothingIsAddedWithoutTranslationClass(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $context = new EntityContext($master, null, ['translate' => true]);

    new TranslateCapability()->apply($context);

    self::assertSame([], $master->getUses());
    self::assertSame([], $master->getTraits());
    self::assertSame([], new TranslateCapability()->getNextSteps($context));
  }

  /**
   * testTheEntityAndItsTranslationAreLinked
   *
   * @return void
   */
  public function testTheEntityAndItsTranslationAreLinked(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $translate = new ClassBlueprint('App\Entity\PostTranslate', 'app_post_translate', 'Translation.');
    $context = new EntityContext($master, $translate, ['translate' => true]);

    new TranslateCapability()->apply($context);

    // The entity
    self::assertSame(['#[Translate(relationClass: PostTranslate::class)]'], $master->getClassAttributes());
    self::assertSame(['TranslateMasterInterface'], $master->getInterfaces());
    self::assertSame(['EntityTranslateMasterTrait' => true], $master->getTraits());
    self::assertSame([
      'Austral\Contracts\Translate\TranslateChildInterface',
      'Austral\Contracts\Translate\TranslateMasterInterface',
      'Austral\EntityTranslateBundle\Attribute\Translate',
      'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait',
      'Doctrine\Common\Collections\ArrayCollection',
      'Doctrine\Common\Collections\Collection',
    ], $master->getUses(), 'The translation is in the same namespace: not imported.');
    self::assertSame(['$this->translates = new ArrayCollection();'], $master->getConstructorLines());
    $properties = implode("\n", $master->getProperties());
    self::assertStringContainsString("#[ORM\\OneToMany(targetEntity: PostTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]", $properties);
    self::assertStringContainsString('  protected Collection $translates;', $properties);
    self::assertStringContainsString('@var Collection<int, TranslateChildInterface<object>>', $properties);
    $methods = implode("\n", $master->getMethods());
    self::assertStringContainsString('  public function getTranslateClassname(): string', $methods);
    self::assertStringContainsString('    return PostTranslate::class;', $methods);
    self::assertStringContainsString('  public function createNewTranslateByLanguage(): PostTranslate', $methods);
    self::assertStringContainsString('    $translate = new PostTranslate();', $methods);
    self::assertSame('return $this->id;', $master->getToString(), 'The __toString() of the entity is not changed.');

    // The translation
    self::assertSame(['TranslateChildInterface'], $translate->getInterfaces());
    self::assertSame(['EntityTranslateChildTrait' => true], $translate->getTraits());
    self::assertSame([
      'Austral\Contracts\Translate\TranslateChildInterface',
      'Austral\Contracts\Translate\TranslateMasterInterface',
      'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait',
    ], $translate->getUses());
    $properties = implode("\n", $translate->getProperties());
    self::assertStringContainsString("#[ORM\\ManyToOne(targetEntity: Post::class, inversedBy: 'translates')]", $properties);
    self::assertStringContainsString("#[ORM\\JoinColumn(name: 'master_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]", $properties);
    self::assertStringContainsString('  protected TranslateMasterInterface $master;', $properties);

    self::assertSame(['Add the translated fields to <info>PostTranslate</info> and the other ones to <info>Post</info>.'], new TranslateCapability()->getNextSteps($context));
  }

  /**
   * testATranslationOfAnotherNamespaceIsImported
   *
   * @return void
   */
  public function testATranslationOfAnotherNamespaceIsImported(): void
  {
    $master = new ClassBlueprint('App\Entity\Post', 'app_post', 'Post Entity.');
    $translate = new ClassBlueprint('App\Entity\Translation\PostTranslate', 'app_post_translate', 'Translation.');

    new TranslateCapability()->apply(new EntityContext($master, $translate, ['translate' => true]));

    self::assertContains('App\Entity\Translation\PostTranslate', $master->getUses());
    self::assertContains('App\Entity\Post', $translate->getUses());
  }
}
