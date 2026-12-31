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

namespace Austral\MakerBundle\Tests\DependencyInjection;

use Austral\MakerBundle\Admin\AdminBlueprintFactory;
use Austral\MakerBundle\Admin\AdminFieldMapper;
use Austral\MakerBundle\Admin\AdminTranslations;
use Austral\MakerBundle\AustralMakerBundle;
use Austral\MakerBundle\Bridge\Admin\ModuleChecker;
use Austral\MakerBundle\Capability\CapabilityRegistry;
use Austral\MakerBundle\Capability\ComponentsCapability;
use Austral\MakerBundle\Capability\CropperCapability;
use Austral\MakerBundle\Capability\DomainCapability;
use Austral\MakerBundle\Capability\FileCapability;
use Austral\MakerBundle\Capability\TimestampableCapability;
use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\DependencyInjection\AustralMakerExtension;
use Austral\MakerBundle\Entity\EntityContextFactory;
use Austral\MakerBundle\Maker\MakeAdmin;
use Austral\MakerBundle\Maker\MakeEntity;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MakerBundle\DependencyInjection\CompilerPass\MakeCommandRegistrationPass;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The services are defined explicitly (no autowire, no autoconfigure): a missing or misnamed argument only shows up
 * when the container is compiled or the service is created. This test loads the extension, checks every definition
 * and its tags, compiles the container and creates every service, with and without Doctrine; then it compiles the
 * makers with symfony/maker-bundle, which turns them into the commands austral:make:entity and austral:make:admin.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(AustralMakerExtension::class)]
#[CoversClass(AustralMakerBundle::class)]
final class ContainerTest extends TestCase
{
  /**
   * Services of the bundle (id = class).
   *
   * @var list<class-string>
   */
  private const array SERVICES = [
    TimestampableCapability::class,
    TranslateCapability::class,
    FileCapability::class,
    CropperCapability::class,
    DomainCapability::class,
    ComponentsCapability::class,
    CapabilityRegistry::class,
    EntityContextFactory::class,
    AdminFieldMapper::class,
    AdminBlueprintFactory::class,
    AdminTranslations::class,
    ModuleChecker::class,
    MakeEntity::class,
    MakeAdmin::class,
  ];

  /**
   * Capabilities and the priority of their tag (order of the questions and of their application).
   *
   * @var array<class-string, int>
   */
  private const array CAPABILITIES = [
    TimestampableCapability::class => 500,
    TranslateCapability::class => 400,
    FileCapability::class => 300,
    CropperCapability::class => 200,
    DomainCapability::class => 100,
    ComponentsCapability::class => 50,
  ];

  /**
   * services
   *
   * @return iterable<string, array{class-string}>
   */
  public static function services(): iterable
  {
    foreach (self::SERVICES as $class)
    {
      yield $class => [$class];
    }
  }

  /**
   * servicesWithDoctrine
   *
   * @return iterable<string, array{class-string, bool}>
   */
  public static function servicesWithDoctrine(): iterable
  {
    foreach ([false, true] as $withDoctrine)
    {
      foreach (self::SERVICES as $class)
      {
        yield ($withDoctrine ? 'with doctrine: ' : '').$class => [$class, $withDoctrine];
      }
    }
  }

  /**
   * testTheExtensionHasTheAliasAndTheNamespaceOfTheBundle
   *
   * @return void
   */
  public function testTheExtensionHasTheAliasAndTheNamespaceOfTheBundle(): void
  {
    $extension = new AustralMakerExtension();

    self::assertSame('austral_maker', $extension->getAlias());
    self::assertSame('https://austral.dev/schema/dic/austral_maker', $extension->getNamespace());
    self::assertInstanceOf(AustralMakerExtension::class, new AustralMakerBundle()->getContainerExtension());
  }

  /**
   * testTheResourcesAreAtTheRootOfTheBundle
   *
   * @return void
   */
  public function testTheResourcesAreAtTheRootOfTheBundle(): void
  {
    $path = new AustralMakerBundle()->getPath();

    self::assertSame(\dirname(__DIR__, 2), $path);
    self::assertFileExists($path.'/config/services.yaml');
    foreach (['Admin', 'Entity', 'EntityManager', 'Repository'] as $template)
    {
      self::assertFileExists($path.'/templates/maker/'.$template.'.tpl.php');
      self::assertFileExists(MakeEntity::TEMPLATES.'/'.$template.'.tpl.php');
    }
  }

  /**
   * testTheServiceIsExplicitAndPrivate
   *
   * @param class-string $class
   *
   * @return void
   */
  #[DataProvider('services')]
  public function testTheServiceIsExplicitAndPrivate(string $class): void
  {
    $definition = self::loadExtension()->getDefinition($class);

    // The id is the class (the class is not written in config/services.yaml)
    self::assertContains($definition->getClass(), [null, $class]);
    self::assertTrue(class_exists($class), $class);
    self::assertFalse($definition->isAutowired(), 'No autowire.');
    self::assertFalse($definition->isAutoconfigured(), 'No autoconfigure.');
    self::assertFalse($definition->isPublic(), 'The services of a maker are private.');
    self::assertFalse($definition->isAbstract());
  }

  /**
   * testTheBundleDefinesNoOtherService
   *
   * @return void
   */
  public function testTheBundleDefinesNoOtherService(): void
  {
    $container = self::loadExtension();
    $ids = [];
    foreach ($container->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\'))
      {
        $ids[] = $id;
      }
    }
    sort($ids);
    $expected = self::SERVICES;
    sort($expected);

    self::assertSame($expected, $ids);
    self::assertSame([], array_keys(array_filter($container->getAliases(), static fn ($alias): bool => str_starts_with((string) $alias, 'Austral\\'))), 'No alias: a maker is not used by the application.');
  }

  /**
   * testTheCapabilitiesAreTaggedWithTheirPriority
   *
   * @return void
   */
  public function testTheCapabilitiesAreTaggedWithTheirPriority(): void
  {
    $container = self::loadExtension();

    $tagged = $container->findTaggedServiceIds('austral_maker.capability');
    self::assertSame(array_keys(self::CAPABILITIES), array_keys($tagged));
    foreach (self::CAPABILITIES as $class => $priority)
    {
      self::assertSame([['priority' => $priority]], $tagged[$class], $class);
      self::assertFalse($container->getDefinition($class)->hasTag('maker.command'), $class);
    }
    // A required capability is applied first: "file" before "cropper", "translate" before "cropper"
    self::assertGreaterThan(self::CAPABILITIES[CropperCapability::class], self::CAPABILITIES[FileCapability::class]);
    self::assertGreaterThan(self::CAPABILITIES[CropperCapability::class], self::CAPABILITIES[TranslateCapability::class]);
  }

  /**
   * testTheMakersAreTaggedForMakerBundle
   *
   * @return void
   */
  public function testTheMakersAreTaggedForMakerBundle(): void
  {
    $container = self::loadExtension();

    self::assertSame([MakeEntity::class, MakeAdmin::class], array_keys($container->findTaggedServiceIds(MakeCommandRegistrationPass::MAKER_TAG)));
    foreach ([MakeEntity::class, MakeAdmin::class] as $class)
    {
      self::assertSame([[]], $container->getDefinition($class)->getTag('maker.command'), $class);
      self::assertFalse($container->getDefinition($class)->hasTag('console.command'), 'The command is created by symfony/maker-bundle.');
    }
  }

  /**
   * testTheArgumentsAreExplicit
   *
   * @return void
   */
  public function testTheArgumentsAreExplicit(): void
  {
    $container = self::loadExtension();

    $capabilities = $container->getDefinition(CapabilityRegistry::class)->getArgument('$capabilities');
    self::assertInstanceOf(TaggedIteratorArgument::class, $capabilities);
    self::assertSame('austral_maker.capability', $capabilities->getTag());

    self::assertSame(CapabilityRegistry::class, (string) $container->getDefinition(EntityContextFactory::class)->getArgument('$capabilities'));
    self::assertSame(AdminFieldMapper::class, (string) $container->getDefinition(AdminBlueprintFactory::class)->getArgument('$mapper'));

    $makeEntity = $container->getDefinition(MakeEntity::class);
    self::assertSame(CapabilityRegistry::class, (string) $makeEntity->getArgument('$capabilities'));
    self::assertSame(EntityContextFactory::class, (string) $makeEntity->getArgument('$contextFactory'));

    $makeAdmin = $container->getDefinition(MakeAdmin::class);
    self::assertSame(AdminBlueprintFactory::class, (string) $makeAdmin->getArgument('$blueprintFactory'));
    self::assertSame(AdminTranslations::class, (string) $makeAdmin->getArgument('$translations'));
    $doctrine = $makeAdmin->getArgument('$doctrine');
    self::assertInstanceOf(Reference::class, $doctrine);
    self::assertSame('doctrine', (string) $doctrine);
    self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $doctrine->getInvalidBehavior(), 'Doctrine is optional (@?doctrine).');
    self::assertEquals($doctrine, $makeEntity->getArgument('$doctrine'));

    self::assertSame(ModuleChecker::class, (string) $makeAdmin->getArgument('$moduleChecker'));
    $registry = $container->getDefinition(ModuleChecker::class)->getArgument('$registry');
    self::assertInstanceOf(Reference::class, $registry);
    self::assertSame('Austral\AdminBundle\Module\ModuleRegistry', (string) $registry);
    self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $registry->getInvalidBehavior(), 'admin-bundle is optional.');
  }

  /**
   * testEveryServiceCanBeCreated
   *
   * @param class-string $class
   * @param bool         $withDoctrine
   *
   * @return void
   */
  #[DataProvider('servicesWithDoctrine')]
  public function testEveryServiceCanBeCreated(string $class, bool $withDoctrine): void
  {
    self::assertInstanceOf($class, self::compiledContainer($withDoctrine)->get($class));
  }

  /**
   * testTheRegistryReceivesTheCapabilitiesInTheOrderOfTheirPriority
   *
   * @return void
   */
  public function testTheRegistryReceivesTheCapabilitiesInTheOrderOfTheirPriority(): void
  {
    AustralBundles::load();
    $registry = self::compiledContainer(false)->get(CapabilityRegistry::class);

    self::assertInstanceOf(CapabilityRegistry::class, $registry);
    self::assertSame(['timestampable', 'translate', 'file', 'cropper', 'domain', 'components'], array_keys($registry->all()));
  }

  /**
   * testMakerBundleCreatesTheCommandsOfTheMakers
   *
   * @return void
   */
  public function testMakerBundleCreatesTheCommandsOfTheMakers(): void
  {
    $container = self::loadExtension();
    $makerBundle = new MakerBundle();
    $extension = $makerBundle->getContainerExtension();
    self::assertNotNull($extension);
    $container->registerExtension($extension);
    $container->loadFromExtension($extension->getAlias(), []);
    $makerBundle->build($container);
    // The commands are private and not used by another service: kept for the test
    $container->getCompilerPassConfig()->setRemovingPasses([]);
    $container->compile();

    foreach (['austral:make:entity' => MakeEntity::class, 'austral:make:admin' => MakeAdmin::class] as $name => $class)
    {
      $commandFound = false;
      foreach ($container->findTaggedServiceIds('console.command') as $id => $tags)
      {
        foreach ($tags as $tag)
        {
          if (($tag['command'] ?? null) === $name)
          {
            $commandFound = true;
            self::assertSame($class::getCommandDescription(), $tag['description'] ?? null, $name);
          }
        }
      }
      self::assertTrue($commandFound, \sprintf('The command "%s" is registered by symfony/maker-bundle.', $name));
    }
  }

  /**
   * loadExtension
   *
   * @return ContainerBuilder The container with the services of the bundle, not compiled
   */
  private static function loadExtension(): ContainerBuilder
  {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.debug', true);
    $container->setParameter('kernel.environment', 'dev');
    $container->setParameter('kernel.project_dir', sys_get_temp_dir());
    $container->setParameter('kernel.cache_dir', sys_get_temp_dir());
    $container->setParameter('kernel.build_dir', sys_get_temp_dir());
    $container->setParameter('kernel.bundles', ['AustralMakerBundle' => AustralMakerBundle::class]);
    $container->setParameter('kernel.charset', 'UTF-8');
    new AustralMakerExtension()->load([], $container);

    return $container;
  }

  /**
   * compiledContainer
   *
   * @param bool $withDoctrine The service "doctrine" exists (MakeAdmin reads the metadata of the entities)
   *
   * @return ContainerBuilder The compiled container, the services of the bundle public for the test
   */
  private static function compiledContainer(bool $withDoctrine): ContainerBuilder
  {
    $container = self::loadExtension();
    if ($withDoctrine)
    {
      $container->register('doctrine', ManagerRegistry::class)->setSynthetic(true);
    }
    $container->addCompilerPass(new class implements CompilerPassInterface {
      /**
       * {@inheritDoc}
       */
      public function process(ContainerBuilder $container): void
      {
        foreach ($container->getDefinitions() as $id => $definition)
        {
          if (str_starts_with($id, 'Austral\\'))
          {
            $definition->setPublic(true);
          }
        }
      }
    }, PassConfig::TYPE_BEFORE_OPTIMIZATION);
    $container->compile();
    if ($withDoctrine)
    {
      $container->set('doctrine', self::createStub(ManagerRegistry::class));
    }

    return $container;
  }
}
