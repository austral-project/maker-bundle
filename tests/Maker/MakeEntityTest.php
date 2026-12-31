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

namespace Austral\MakerBundle\Tests\Maker;

use Austral\MakerBundle\Capability\CapabilityRegistry;
use Austral\MakerBundle\Capability\ComponentsCapability;
use Austral\MakerBundle\Capability\CropperCapability;
use Austral\MakerBundle\Capability\DomainCapability;
use Austral\MakerBundle\Capability\FileCapability;
use Austral\MakerBundle\Capability\TimestampableCapability;
use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\Entity\EntityContextFactory;
use Austral\MakerBundle\Maker\MakeEntity;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\Post;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use Austral\MakerBundle\Tests\Fixtures\FakeClassMetadata;
use Austral\MakerBundle\Tests\Fixtures\MakerKit;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\ClassMetadataFactory;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * austral:make:entity without console: the maker is configured on a command, asks its questions (interact()) and
 * generates the classes with the real Generator of symfony/maker-bundle in a temporary project. Every generated
 * class must be valid PHP.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(MakeEntity::class)]
final class MakeEntityTest extends TestCase
{
  /**
   * @var MakerKit
   */
  private MakerKit $kit;

  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    AustralBundles::load();
    $this->kit = new MakerKit();
  }

  /**
   * tearDown
   *
   * @return void
   */
  protected function tearDown(): void
  {
    $this->kit->remove();
  }

  /**
   * testTheCommand
   *
   * @return void
   */
  public function testTheCommand(): void
  {
    self::assertSame('austral:make:entity', MakeEntity::getCommandName());
    self::assertSame('Create an Austral entity with its translation, entity manager and repository', MakeEntity::getCommandDescription());
    self::assertFileExists(MakeEntity::TEMPLATES.'/Entity.tpl.php');
  }

  /**
   * testTheOptionsOfTheInstalledCapabilities
   *
   * @return void
   */
  public function testTheOptionsOfTheInstalledCapabilities(): void
  {
    $definition = self::command(self::maker())->getDefinition();

    self::assertSame(['name'], array_keys($definition->getArguments()));
    self::assertFalse($definition->getArgument('name')->isRequired(), 'Asked by symfony/maker-bundle.');
    foreach (['fields', 'timestampable', 'translate', 'file', 'cropper', 'domain', 'domain-auto-id', 'domain-for-all', 'domain-auto-attachement', 'components'] as $option)
    {
      self::assertTrue($definition->getOption($option)->isNegatable(), $option);
    }
    self::assertFalse($definition->getOption('admin')->acceptValue());
    self::assertSame('Is the entity filtered by domain (domain-bundle)?', $definition->getOption('domain')->getDescription());

    $help = self::command(self::maker())->getHelp();
    self::assertStringContainsString('  <comment>--cropper</comment>  Are the images of the entity cropped (cropper of entity-file-bundle)?', $help);
    self::assertStringContainsString('    <comment>--domain-for-all</comment>  Can the entity belong to all the domains (forAllDomainEnabled)?', $help);
    self::assertStringContainsString('<info>%command.name%</info>', $help);
  }

  /**
   * testWithoutAustralBundleThereIsNoCapabilityOption
   *
   * @return void
   */
  public function testWithoutAustralBundleThereIsNoCapabilityOption(): void
  {
    $command = self::command(self::maker(new CapabilityRegistry([])));

    self::assertSame(['fields', 'admin'], array_keys($command->getDefinition()->getOptions()));
    self::assertStringContainsString('  (no Austral bundle with a capability is installed)', $command->getHelp());
  }

  /**
   * testTheDependencies
   *
   * @return void
   */
  public function testTheDependencies(): void
  {
    $dependencies = new DependencyBuilder();
    self::maker()->configureDependencies($dependencies);

    self::assertSame(['austral/entity-bundle', 'orm', 'ramsey/uuid'], $dependencies->getAllRequiredDependencies());
  }

  /**
   * testTheCapabilitiesAreDisabledWhenTheCommandIsNotInteractive
   *
   * @return void
   */
  public function testTheCapabilitiesAreDisabledWhenTheCommandIsNotInteractive(): void
  {
    $maker = self::maker();
    $input = self::input($maker, ['--domain' => true]);

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertFalse($input->getOption('timestampable'));
    self::assertFalse($input->getOption('translate'));
    self::assertFalse($input->getOption('file'));
    self::assertFalse($input->getOption('cropper'));
    self::assertTrue($input->getOption('domain'));
    // The options of an enabled capability get their default value
    self::assertTrue($input->getOption('domain-auto-id'));
    self::assertFalse($input->getOption('domain-for-all'));
    self::assertTrue($input->getOption('domain-auto-attachement'));
  }

  /**
   * testTheCapabilitiesAreAsked
   * The cropper is asked when the files are enabled, the options of the domain when it is enabled.
   *
   * @return void
   */
  public function testTheCapabilitiesAreAsked(): void
  {
    $maker = self::maker();
    // timestampable, translate, file, cropper, domain, domain-auto-id, domain-for-all, domain-auto-attachement, components
    $input = self::input($maker, [], "yes\nno\nyes\nyes\nyes\nno\nyes\nno\nyes\n");

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertTrue($input->getOption('timestampable'));
    self::assertFalse($input->getOption('translate'));
    self::assertTrue($input->getOption('file'));
    self::assertTrue($input->getOption('cropper'));
    self::assertTrue($input->getOption('domain'));
    self::assertFalse($input->getOption('domain-auto-id'));
    self::assertTrue($input->getOption('domain-for-all'));
    self::assertFalse($input->getOption('domain-auto-attachement'));
    self::assertTrue($input->getOption('components'));
    $output = $this->kit->output->fetch();
    self::assertStringContainsString('Are the images of the entity cropped', $output);
    self::assertStringContainsString('Can the entity belong to all the domains', $output);
    self::assertStringContainsString('Is the entity attached to the current domain when it has none', $output);
  }

  /**
   * testTheCropperIsNotAskedWithoutTheFiles
   *
   * @return void
   */
  public function testTheCropperIsNotAskedWithoutTheFiles(): void
  {
    $maker = self::maker();
    // translate, domain, components
    $input = self::input($maker, ['--timestampable' => true, '--no-file' => true, '--domain-auto-id' => true, '--domain-for-all' => false], "no\nno\nno\n");

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertFalse($input->getOption('cropper'));
    self::assertFalse($input->getOption('domain'));
    $output = $this->kit->output->fetch();
    self::assertStringNotContainsString('cropped', $output);
    self::assertStringNotContainsString('dates of creation', $output, 'A capability given by its option is not asked.');
  }

  /**
   * testAnEntityWithoutCapability
   *
   * @return void
   */
  public function testAnEntityWithoutCapability(): void
  {
    $this->generate(['name' => 'BlogPost', '--no-fields' => true]);

    self::assertSame(['src/Entity/BlogPost.php', 'src/EntityManager/BlogPostEntityManager.php', 'src/Repository/BlogPostRepository.php'], $this->kit->files());
    $entity = $this->read('src/Entity/BlogPost.php');
    self::assertStringContainsString("#[ORM\Table(name: 'app_blog_post')]", $entity);
    self::assertStringContainsString('use App\Repository\BlogPostRepository;', $entity);
    self::assertStringContainsString('class BlogPost extends Entity implements EntityInterface', $entity);

    $expected = <<<'PHP'
      <?php

      /*
       * This file was generated by austral/maker-bundle (austral:make:entity).
       */

      declare(strict_types=1);

      namespace App\EntityManager;

      use App\Entity\BlogPost;
      use Austral\EntityBundle\EntityManager\EntityManager;
      use Doctrine\ORM\EntityManagerInterface;
      use Symfony\Component\EventDispatcher\EventDispatcherInterface;

      /**
       * BlogPost Entity Manager.
       *
       * The class of the entity is set by the constructor: the service is autowired by the application.
       *
       * @extends EntityManager<BlogPost>
       */
      class BlogPostEntityManager extends EntityManager
      {
        /**
         * BlogPostEntityManager constructor
         *
         * @param EntityManagerInterface   $doctrineEntityManager
         * @param EventDispatcherInterface $eventDispatcher
         */
        public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher)
        {
          parent::__construct($doctrineEntityManager, $eventDispatcher, BlogPost::class);
        }
      }

      PHP;
    self::assertSame($expected, $this->read('src/EntityManager/BlogPostEntityManager.php'));

    $expected = <<<'PHP'
      <?php

      /*
       * This file was generated by austral/maker-bundle (austral:make:entity).
       */

      declare(strict_types=1);

      namespace App\Repository;

      use App\Entity\BlogPost;
      use Austral\EntityBundle\Repository\EntityRepository;

      /**
       * BlogPost Repository.
       *
       * @extends EntityRepository<BlogPost>
       */
      class BlogPostRepository extends EntityRepository
      {
      }

      PHP;
    self::assertSame($expected, $this->read('src/Repository/BlogPostRepository.php'));

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('Success!', $output);
    self::assertStringContainsString('Add the fields: php bin/console make:entity BlogPost', $output);
    self::assertStringContainsString('Create the migration: php bin/console make:migration', $output);
    self::assertStringContainsString('Change __toString() of BlogPost', $output);
    self::assertStringNotContainsString('austral:make:admin', $output, 'admin-bundle is not installed.');
  }

  /**
   * testATranslatedEntityWithAllTheCapabilities
   *
   * @return void
   */
  public function testATranslatedEntityWithAllTheCapabilities(): void
  {
    $this->generate(['name' => 'blog post', '--no-fields' => true, '--timestampable' => true, '--translate' => true, '--file' => true, '--cropper' => true, '--domain' => true, '--no-domain-auto-id' => true, '--no-domain-for-all' => true, '--components' => true]);

    self::assertSame([
      'src/Entity/BlogPost.php',
      'src/Entity/BlogPostTranslate.php',
      'src/EntityManager/BlogPostEntityManager.php',
      'src/Repository/BlogPostRepository.php',
      'src/Repository/BlogPostTranslateRepository.php',
    ], $this->kit->files(), 'No entity manager for the translation.');
    $entity = $this->read('src/Entity/BlogPost.php');
    self::assertStringContainsString('#[Translate(relationClass: BlogPostTranslate::class)]', $entity);
    self::assertStringContainsString('#[DomainFilter(autoDomainId: false, forAllDomainEnabled: false, autoAttachement: true)]', $entity);
    self::assertStringContainsString('class BlogPost extends Entity implements EntityInterface, TranslateMasterInterface, FileInterface, CropperInterface, FilterByDomainInterface', $entity);
    self::assertStringContainsString('  protected array $domainIds = [];', $entity);
    self::assertStringContainsString('  public function getDomainIds(): array', $entity);
    self::assertStringContainsString('  public function setDomainIds(array $domainIds): static', $entity);
    self::assertStringContainsString("  public function __toString(): string\n  {\n".'    return $this->id;'."\n  }", $entity);
    self::assertStringNotContainsString('@throws', $entity);
    $translate = $this->read('src/Entity/BlogPostTranslate.php');
    self::assertStringContainsString("#[ORM\Table(name: 'app_blog_post_translate')]", $translate);
    self::assertStringContainsString('#[ORM\Entity(repositoryClass: BlogPostTranslateRepository::class)]', $translate);
    self::assertStringContainsString('class BlogPostTranslate extends Entity implements EntityInterface, TranslateChildInterface, CropperInterface, ComponentsInterface', $translate);
    self::assertStringContainsString('  use EntityComponentsTrait;', $translate);
    self::assertStringContainsString('use Austral\\ContentBlockBundle\\Entity\\Interfaces\\ComponentsInterface;', $translate);
    self::assertStringNotContainsString('ComponentsInterface', $entity, 'The blocks are by language, on the translation.');
    self::assertStringContainsString('class BlogPostTranslateRepository extends EntityRepository', $this->read('src/Repository/BlogPostTranslateRepository.php'));

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('Add the translated fields to BlogPostTranslate and the other ones to BlogPost.', $output);
    self::assertStringContainsString('Add the attributes of the file fields', $output);
    self::assertStringContainsString('The blocks of BlogPostTranslate are edited in the area "master"', $output);
    self::assertStringNotContainsString('several domains', $output, 'The methods of the domains are generated.');
    self::assertStringContainsString('Add the fields: php bin/console make:entity BlogPostTranslate', $output, 'The fields are added to the translation.');
  }

  /**
   * testAnEntityOfASubNamespace
   *
   * @return void
   */
  public function testAnEntityOfASubNamespace(): void
  {
    $this->generate(['name' => 'Blog\Post', '--no-fields' => true, '--translate' => true]);

    self::assertSame([
      'src/Entity/Blog/Post.php',
      'src/Entity/Blog/PostTranslate.php',
      'src/EntityManager/Blog/PostEntityManager.php',
      'src/Repository/Blog/PostRepository.php',
      'src/Repository/Blog/PostTranslateRepository.php',
    ], $this->kit->files());
    self::assertStringContainsString('namespace App\Entity\Blog;', $this->read('src/Entity/Blog/Post.php'));
    self::assertStringContainsString('use App\Repository\Blog\PostRepository;', $this->read('src/Entity/Blog/Post.php'));
    self::assertStringContainsString('use App\Entity\Blog\Post;', $this->read('src/EntityManager/Blog/PostEntityManager.php'));
    self::assertStringContainsString('Add the fields: php bin/console make:entity Blog\PostTranslate', $this->kit->output->fetch());
  }

  /**
   * testTheTableOfAnotherEntityIsNotUsed
   *
   * @return void
   */
  public function testTheTableOfAnotherEntityIsNotUsed(): void
  {
    $maker = self::maker(null, $this->doctrine([Post::class => 'app_post']));

    $this->generate(['name' => 'Shop\Post', '--no-fields' => true, '--translate' => true], null, $maker);
    self::assertStringContainsString("#[ORM\Table(name: 'app_shop_post')]", $this->read('src/Entity/Shop/Post.php'));
    self::assertStringContainsString("#[ORM\Table(name: 'app_shop_post_translate')]", $this->read('src/Entity/Shop/PostTranslate.php'));

    try
    {
      $this->generate(['name' => 'Post', '--no-fields' => true], null, $maker);
      self::fail('The table is used.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertSame(\sprintf('The table "app_post" of the entity "App\Entity\Post" is already the one of "%s": give another name to the entity.', Post::class), $exception->getMessage());
    }
    self::assertFileDoesNotExist($this->kit->path.'/src/Entity/Post.php');
  }

  /**
   * testTheNameIsRequired
   *
   * @return void
   */
  public function testTheNameIsRequired(): void
  {
    $this->expectException(RuntimeCommandException::class);
    $this->expectExceptionMessage('The name of the entity is required.');

    $this->generate(['name' => ' ']);
  }

  /**
   * testAnEntityOutOfTheNamespaceOfTheApplicationIsRefused
   * An absolute name never writes into a bundle or a library.
   *
   * @return void
   */
  public function testAnEntityOutOfTheNamespaceOfTheApplicationIsRefused(): void
  {
    try
    {
      $this->generate(['name' => '\Austral\EntityBundle\Entity\Foo', '--no-fields' => true]);
      self::fail('The entity is refused.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertSame('The entity "Austral\EntityBundle\Entity\Foo" must be in the namespace "App" of the application.', $exception->getMessage());
    }
    self::assertSame([], $this->kit->files(), 'Nothing is generated.');
  }

  /**
   * testAnAbsoluteNameInTheNamespaceOfTheApplicationIsAccepted
   *
   * @return void
   */
  public function testAnAbsoluteNameInTheNamespaceOfTheApplicationIsAccepted(): void
  {
    $this->generate(['name' => '\App\Entity\BlogPost', '--no-fields' => true]);

    self::assertSame(['src/Entity/BlogPost.php', 'src/EntityManager/BlogPostEntityManager.php', 'src/Repository/BlogPostRepository.php'], $this->kit->files());
  }

  /**
   * autoAttachement
   *
   * @return iterable<string, array{array<string, bool>, string}>
   */
  public static function autoAttachement(): iterable
  {
    yield 'default value' => [[], 'true'];
    yield '--domain-auto-attachement' => [['--domain-auto-attachement' => true], 'true'];
    yield '--no-domain-auto-attachement' => [['--no-domain-auto-attachement' => true], 'false'];
  }

  /**
   * testTheAutoAttachementOfTheDomain
   *
   * @param array<string, bool> $options
   * @param string              $value   Value of autoAttachement in the attribute
   *
   * @return void
   */
  #[DataProvider('autoAttachement')]
  public function testTheAutoAttachementOfTheDomain(array $options, string $value): void
  {
    $this->generate(['name' => 'BlogPost', '--no-fields' => true, '--domain' => true] + $options);

    $entity = $this->read('src/Entity/BlogPost.php');
    self::assertStringContainsString("#[DomainFilter(autoDomainId: true, forAllDomainEnabled: false, autoAttachement: {$value})]", $entity);
    self::assertStringNotContainsString('domainIds', $entity, 'An entity of one domain.');
  }

  /**
   * testTheCapabilitiesAreChecked
   *
   * @return void
   */
  public function testTheCapabilitiesAreChecked(): void
  {
    try
    {
      $this->generate(['name' => 'BlogPost', '--no-fields' => true, '--cropper' => true]);
      self::fail('The cropper needs the files.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertSame('The capability "cropper" needs the capability "file": add the option --file.', $exception->getMessage());
      self::assertInstanceOf(\InvalidArgumentException::class, $exception->getPrevious());
    }
    self::assertSame([], $this->kit->files(), 'Nothing is generated.');
  }

  /**
   * testAnExistingClassIsNotReplaced
   *
   * @return void
   */
  public function testAnExistingClassIsNotReplaced(): void
  {
    $this->kit->file('src/Repository/BlogPostRepository.php', "<?php\n// Written by the developer\n");

    try
    {
      $this->generate(['name' => 'BlogPost', '--no-fields' => true]);
      self::fail('The repository exists.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertStringContainsString('src/Repository/BlogPostRepository.php', $exception->getMessage());
    }
    self::assertSame(['src/Repository/BlogPostRepository.php'], $this->kit->files(), 'Nothing is generated.');
    self::assertSame("<?php\n// Written by the developer\n", $this->kit->read('src/Repository/BlogPostRepository.php'));
  }

  /**
   * testTheFieldsAreNotAddedWhenTheCommandIsNotInteractive
   *
   * @return void
   */
  public function testTheFieldsAreNotAddedWhenTheCommandIsNotInteractive(): void
  {
    $this->generate(['name' => 'BlogPost', '--fields' => true]);

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('make:entity is interactive: run it after this command.', $output);
    self::assertStringContainsString('Add the fields: php bin/console make:entity BlogPost', $output);
  }

  /**
   * testTheFieldsAreNotAskedWhenTheCommandIsNotInteractive
   *
   * @return void
   */
  public function testTheFieldsAreNotAskedWhenTheCommandIsNotInteractive(): void
  {
    $this->generate(['name' => 'BlogPost']);

    $output = $this->kit->output->fetch();
    self::assertStringNotContainsString('now with make:entity?', $output);
    self::assertStringNotContainsString('make:entity is interactive', $output);
    self::assertStringContainsString('Add the fields: php bin/console make:entity BlogPost', $output);
  }

  /**
   * testTheFieldsAreAddedByMakeEntity
   *
   * @return void
   */
  public function testTheFieldsAreAddedByMakeEntity(): void
  {
    $makeEntity = new class('make:entity') extends Command {
      /**
       * @var list<string> Names of the classes given to make:entity
       */
      public array $names = [];

      /**
       * {@inheritDoc}
       */
      protected function configure(): void
      {
        $this->addArgument('name', InputArgument::OPTIONAL);
      }

      /**
       * {@inheritDoc}
       */
      protected function execute(InputInterface $input, OutputInterface $output): int
      {
        $this->names[] = (string) $input->getArgument('name');
        $output->writeln('make:entity is running');

        return Command::SUCCESS;
      }
    };
    $application = new Application();
    $application->add($makeEntity);
    $maker = self::maker();
    $maker->setApplication($application);

    $this->generate(['name' => 'BlogPost', '--translate' => true], "yes\n", $maker);

    self::assertSame(['BlogPostTranslate'], $makeEntity->names);
    $output = $this->kit->output->fetch();
    self::assertStringContainsString('Add the fields of BlogPostTranslate now with make:entity?', $output);
    self::assertStringContainsString('make:entity is running', $output);
    self::assertStringNotContainsString('Add the fields: php bin/console', $output);
  }

  /**
   * testTheFieldsNeedMakeEntity
   *
   * @return void
   */
  public function testTheFieldsNeedMakeEntity(): void
  {
    $maker = self::maker();
    $maker->setApplication(new Application());

    $this->generate(['name' => 'BlogPost', '--fields' => true], '', $maker);

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('make:entity is interactive: run it after this command.', $output);
    self::assertStringContainsString('Add the fields: php bin/console make:entity BlogPost', $output);
  }

  /**
   * testTheAdminModuleNeedsTheConsoleOfTheProject
   *
   * @return void
   */
  public function testTheAdminModuleNeedsTheConsoleOfTheProject(): void
  {
    $this->generate(['name' => 'BlogPost', '--no-fields' => true, '--admin' => true]);

    // The note is written on several lines, each one starting with "!"
    $output = (string) preg_replace('/\s*\n\s*!\s*/', ' ', $this->kit->output->fetch());
    self::assertStringContainsString('Create the admin module with: php bin/console austral:make:admin BlogPost', $output);
  }

  /**
   * testTheAdminModuleIsCreatedByTheConsoleOfTheProject
   *
   * @return void
   */
  public function testTheAdminModuleIsCreatedByTheConsoleOfTheProject(): void
  {
    $this->kit->file('bin/console', "<?php\necho 'console: '.implode(' ', array_slice(\$argv, 1)).PHP_EOL;\n");

    $this->generate(['name' => 'BlogPost', '--no-fields' => true, '--admin' => true]);

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('console: austral:make:admin \App\Entity\BlogPost --no-interaction', $output);
    self::assertStringNotContainsString('failed', $output);
  }

  /**
   * testAFailureOfTheAdminModuleIsShown
   *
   * @return void
   */
  public function testAFailureOfTheAdminModuleIsShown(): void
  {
    $this->kit->file('bin/console', "<?php\nexit(3);\n");

    $this->generate(['name' => 'BlogPost', '--no-fields' => true, '--admin' => true]);

    self::assertStringContainsString('austral:make:admin failed (exit code 3).', $this->kit->output->fetch());
    self::assertFileExists($this->kit->path.'/src/Entity/BlogPost.php', 'The entity is generated.');
  }

  /**
   * generate
   * Runs MakeEntity::generate() with the real Generator in the temporary project.
   *
   * @param array<string, mixed> $parameters Arguments and options of the command
   * @param string|null          $answers    Answers of an interactive command, null for a command not interactive
   * @param MakeEntity|null      $maker
   *
   * @return void
   */
  private function generate(array $parameters, ?string $answers = null, ?MakeEntity $maker = null): void
  {
    $maker ??= self::maker();
    $input = self::input($maker, $parameters, $answers);
    $maker->generate($input, $this->kit->io($input), $this->kit->generator);
  }

  /**
   * read
   * Reads a generated class, valid PHP.
   *
   * @param string $name Path of the file in the project
   *
   * @return string
   */
  private function read(string $name): string
  {
    $code = $this->kit->read($name);
    MakerKit::assertValidPhp($code);

    return $code;
  }

  /**
   * maker
   *
   * @param CapabilityRegistry|null $capabilities All the capabilities when null
   * @param ManagerRegistry|null    $doctrine
   *
   * @return MakeEntity
   */
  private static function maker(?CapabilityRegistry $capabilities = null, ?ManagerRegistry $doctrine = null): MakeEntity
  {
    $capabilities ??= new CapabilityRegistry([new TimestampableCapability(), new TranslateCapability(), new FileCapability(), new CropperCapability(), new DomainCapability(), new ComponentsCapability()]);

    return new MakeEntity($capabilities, new EntityContextFactory($capabilities), $doctrine);
  }

  /**
   * doctrine
   *
   * @param array<class-string, string> $tables Entity => name of its table
   *
   * @return ManagerRegistry
   */
  private function doctrine(array $tables): ManagerRegistry
  {
    $metadata = [];
    foreach ($tables as $class => $table)
    {
      $metadata[] = new FakeClassMetadata($class, tableName: $table);
    }
    $factory = $this->createStub(ClassMetadataFactory::class);
    $factory->method('getAllMetadata')->willReturn($metadata);
    $manager = $this->createStub(ObjectManager::class);
    $manager->method('getMetadataFactory')->willReturn($factory);
    $doctrine = $this->createStub(ManagerRegistry::class);
    $doctrine->method('getManagers')->willReturn(['default' => $manager]);

    return $doctrine;
  }

  /**
   * command
   *
   * @param MakeEntity $maker
   *
   * @return Command The command configured by the maker
   */
  private static function command(MakeEntity $maker): Command
  {
    $command = new Command(MakeEntity::getCommandName());
    $maker->configureCommand($command, new InputConfiguration());

    return $command;
  }

  /**
   * input
   *
   * @param MakeEntity           $maker
   * @param array<string, mixed> $parameters Arguments and options of the command
   * @param string|null          $answers    Answers of an interactive command, null for a command not interactive
   *
   * @return ArrayInput
   */
  private static function input(MakeEntity $maker, array $parameters, ?string $answers = null): ArrayInput
  {
    $input = new ArrayInput($parameters, self::command($maker)->getDefinition());
    $input->setInteractive(null !== $answers);
    if (null !== $answers)
    {
      $stream = fopen('php://memory', 'r+');
      self::assertIsResource($stream);
      fwrite($stream, $answers);
      rewind($stream);
      $input->setStream($stream);
    }

    return $input;
  }
}
