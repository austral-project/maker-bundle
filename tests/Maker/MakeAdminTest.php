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

use Austral\AdminBundle\Module\ModuleRegistry;
use Austral\MakerBundle\Admin\AdminBlueprintFactory;
use Austral\MakerBundle\Admin\AdminFieldMapper;
use Austral\MakerBundle\Admin\AdminTranslations;
use Austral\MakerBundle\Bridge\Admin\ModuleChecker;
use Austral\MakerBundle\Maker\MakeAdmin;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\Article;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\ArticleTranslate;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\Category;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\Post;
use Austral\MakerBundle\Tests\Fixtures\App\Entity\Tag;
use Austral\MakerBundle\Tests\Fixtures\AustralBundles;
use Austral\MakerBundle\Tests\Fixtures\FakeClassMetadata;
use Austral\MakerBundle\Tests\Fixtures\MakerKit;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * austral:make:admin without console: the Admin class of a fixture entity (its metadata written by the test) is
 * generated with the real Generator of symfony/maker-bundle in a temporary project, and the name of the module is
 * added to translations/austral.{en,fr}.yaml. The root namespace of the project is the one of the fixtures, so the
 * entities and their entity managers exist.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(MakeAdmin::class)]
final class MakeAdminTest extends TestCase
{
  /**
   * Root namespace of the fixture application.
   */
  private const string ROOT_NAMESPACE = 'Austral\MakerBundle\Tests\Fixtures\App';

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
    $this->kit = new MakerKit(self::ROOT_NAMESPACE);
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
    self::assertSame('austral:make:admin', MakeAdmin::getCommandName());
    self::assertSame('Create the admin module of an Austral entity', MakeAdmin::getCommandDescription());
    self::assertSame('Austral\AdminBundle\Admin\Admin', AdminBlueprintFactory::ADMIN);

    $definition = self::command(self::maker())->getDefinition();
    self::assertSame(['entity'], array_keys($definition->getArguments()));
    self::assertSame(['parent', 'key'], array_keys($definition->getOptions()));
    self::assertTrue($definition->getOption('parent')->isValueRequired());
    self::assertTrue($definition->getOption('key')->isValueRequired());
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

    self::assertSame(['austral/admin-bundle', 'austral/list-bundle', 'austral/filter-bundle', 'austral/form-bundle', 'orm'], $dependencies->getAllRequiredDependencies());
  }

  /**
   * testTheParentIsNoneWhenTheCommandIsNotInteractive
   *
   * @return void
   */
  public function testTheParentIsNoneWhenTheCommandIsNotInteractive(): void
  {
    $maker = self::maker();
    $input = self::input($maker, ['entity' => 'Post']);

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertNull($input->getOption('parent'));
  }

  /**
   * testTheParentIsAsked
   *
   * @return void
   */
  public function testTheParentIsAsked(): void
  {
    $maker = self::maker();
    $input = self::input($maker, ['entity' => 'Post'], " catalog/blog \n");

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertSame('catalog/blog', $input->getOption('parent'));
    self::assertStringContainsString('Keys of the parent module joined by "/" (empty for none)', $this->kit->output->fetch());
  }

  /**
   * testAGivenParentIsNotAsked
   *
   * @return void
   */
  public function testAGivenParentIsNotAsked(): void
  {
    $maker = self::maker();
    $input = self::input($maker, ['entity' => 'Post', '--parent' => 'catalog'], '');

    $maker->interact($input, $this->kit->io($input), self::command($maker));

    self::assertSame('catalog', $input->getOption('parent'));
    self::assertSame('', $this->kit->output->fetch());
  }

  /**
   * testTheAdminOfAnEntity
   *
   * @return void
   */
  public function testTheAdminOfAnEntity(): void
  {
    $this->generate(['entity' => 'Post']);

    self::assertSame(['src/Admin/PostAdmin.php', 'translations/austral.en.yaml', 'translations/austral.fr.yaml'], $this->kit->files());
    $code = $this->kit->read('src/Admin/PostAdmin.php');
    MakerKit::assertValidPhp($code);
    self::assertStringContainsString('namespace Austral\MakerBundle\Tests\Fixtures\App\Admin;', $code);
    self::assertStringContainsString('use Austral\MakerBundle\Tests\Fixtures\App\EntityManager\PostEntityManager;', $code);
    self::assertStringContainsString('use Austral\MakerBundle\Tests\Fixtures\App\Entity\Post;', $code);
    self::assertStringContainsString('#[AsAdminModule(entityManager: PostEntityManager::class, entity: Post::class)]', $code);
    self::assertStringContainsString('class PostAdmin extends Admin', $code);
    self::assertStringContainsString("      ->add(new SearchFilter('search', ['properties' => ['title']]))", $code);
    self::assertStringContainsString("      ->add(UploadField::create('picture'))", $code);
    self::assertStringContainsString("      ->add(EntityField::create('category', Category::class))", $code);
    self::assertStringContainsString(' * is translated by pages.names.post.singular / .plural (translations/austral.*.yaml).', $code);

    $translations = "pages:\n  names:\n    post:\n      singular: Post\n      plural: Posts\n";
    self::assertSame($translations, $this->kit->read('translations/austral.en.yaml'));
    self::assertSame($translations, $this->kit->read('translations/austral.fr.yaml'));

    $output = $this->kit->output->fetch();
    self::assertStringContainsString('Success!', $output);
    self::assertStringContainsString('Check the list, filters and form of PostAdmin.', $output);
    self::assertStringContainsString('(pages.names.post)', $output);
  }

  /**
   * testTheKeyAndTheParentOfTheModule
   *
   * @return void
   */
  public function testTheKeyAndTheParentOfTheModule(): void
  {
    $this->generate(['entity' => 'Post', '--key' => 'news', '--parent' => 'catalog/blog']);

    self::assertStringContainsString("#[AsAdminModule(key: 'news', parent: 'catalog/blog', entityManager: PostEntityManager::class, entity: Post::class)]", $this->kit->read('src/Admin/PostAdmin.php'));
    self::assertStringContainsString("    catalogBlogNews:\n      singular: Post\n", $this->kit->read('translations/austral.en.yaml'));
  }

  /**
   * testTheAdminOfATranslatedEntity
   *
   * @return void
   */
  public function testTheAdminOfATranslatedEntity(): void
  {
    $this->generate(['entity' => 'Article']);

    $code = $this->kit->read('src/Admin/ArticleAdmin.php');
    MakerKit::assertValidPhp($code);
    self::assertStringContainsString("      ->add(new ValueColumn('title'))", $code, 'The fields of the translation.');
    self::assertStringContainsString("      ->add(TextField::create('title'))", $code);
    self::assertStringContainsString("      ->add(new BooleanFilter('isPublished'))", $code);
    self::assertStringNotContainsString("'master'", $code);
    self::assertStringContainsString("    article:\n      singular: Article\n      plural: Articles\n", $this->kit->read('translations/austral.fr.yaml'));
  }

  /**
   * testTheNameOfTheModuleIsAddedToTheExistingTranslations
   *
   * @return void
   */
  public function testTheNameOfTheModuleIsAddedToTheExistingTranslations(): void
  {
    $this->kit->file('translations/austral.en.yaml', "# Austral\npages:\n  names:\n    page:\n      singular: Page\n      plural: Pages\n");
    $this->kit->file('translations/austral.fr.yaml', "pages:\n  names:\n    post:\n      singular: Article\n      plural: Articles\n");

    $this->generate(['entity' => 'Post']);

    self::assertSame("# Austral\npages:\n  names:\n    page:\n      singular: Page\n      plural: Pages\n    post:\n      singular: Post\n      plural: Posts\n", $this->kit->read('translations/austral.en.yaml'));
    self::assertSame("pages:\n  names:\n    post:\n      singular: Article\n      plural: Articles\n", $this->kit->read('translations/austral.fr.yaml'), 'A module already translated is not changed.');
  }

  /**
   * testTranslationsThatCannotBeChangedAreShown
   * The file and the YAML to add are shown, the reason only in verbose mode.
   *
   * @return void
   */
  public function testTranslationsThatCannotBeChangedAreShown(): void
  {
    $this->kit->file('translations/austral.fr.yaml', "pages: Pages\n");

    $this->generate(['entity' => 'Post']);

    self::assertSame("pages: Pages\n", $this->kit->read('translations/austral.fr.yaml'));
    self::assertSame("pages:\n  names:\n    post:\n      singular: Post\n      plural: Posts\n", $this->kit->read('translations/austral.en.yaml'));
    $output = $this->kit->output->fetch();
    // The warning is written on several lines
    self::assertStringContainsString('translations/austral.fr.yaml: the file could not be changed safely. Add: pages: names: post: singular: Post plural: Posts', (string) preg_replace('/\s*\n\s*/', ' ', $output));
    self::assertStringNotContainsString('must be maps', $output, 'The reason is shown in verbose mode only.');
  }

  /**
   * testTheReasonOfTranslationsThatCannotBeChangedIsShownInVerboseMode
   *
   * @return void
   */
  public function testTheReasonOfTranslationsThatCannotBeChangedIsShownInVerboseMode(): void
  {
    $this->kit->file('translations/austral.fr.yaml', "pages: Pages\n");
    $this->kit->output->setVerbosity(OutputInterface::VERBOSITY_VERBOSE);

    $this->generate(['entity' => 'Post']);

    $output = (string) preg_replace('/\s*\n\s*/', ' ', $this->kit->output->fetch());
    self::assertStringContainsString('translations/austral.fr.yaml: the file could not be changed safely. Add: pages: names: post: singular: Post plural: Posts', $output);
    self::assertStringContainsString('The keys "pages" and "pages.names" of the translations must be maps.', $output);
  }

  /**
   * testTheEntityIsRequired
   *
   * @return void
   */
  public function testTheEntityIsRequired(): void
  {
    $this->expectException(RuntimeCommandException::class);
    $this->expectExceptionMessage('The class name of the entity is required.');

    $this->generate([]);
  }

  /**
   * testTheEntityMustExist
   *
   * @return void
   */
  public function testTheEntityMustExist(): void
  {
    $this->expectException(RuntimeCommandException::class);
    $this->expectExceptionMessage('The entity "Austral\MakerBundle\Tests\Fixtures\App\Entity\Missing" does not exist: create it with austral:make:entity.');

    $this->generate(['entity' => 'Missing']);
  }

  /**
   * testTheEntityMustBeManagedByDoctrine
   *
   * @return void
   */
  public function testTheEntityMustBeManagedByDoctrine(): void
  {
    $doctrine = $this->createStub(ManagerRegistry::class);
    $doctrine->method('getManagerForClass')->willReturn(null);

    foreach ([self::maker(null), self::maker($doctrine)] as $maker)
    {
      try
      {
        $this->generate(['entity' => 'Post'], $maker);
        self::fail('No manager of the entity.');
      }
      catch (RuntimeCommandException $exception)
      {
        self::assertSame('"Austral\MakerBundle\Tests\Fixtures\App\Entity\Post" is not an entity managed by Doctrine.', $exception->getMessage());
      }
    }
    self::assertSame([], $this->kit->files());
  }

  /**
   * testTheEntityManagerMustExist
   *
   * @return void
   */
  public function testTheEntityManagerMustExist(): void
  {
    $this->expectException(RuntimeCommandException::class);
    $this->expectExceptionMessage('The entity manager "Austral\MakerBundle\Tests\Fixtures\App\EntityManager\TagEntityManager" does not exist: create it with austral:make:entity, or write it (constructor giving the class of the entity).');

    $this->generate(['entity' => 'Tag']);
  }

  /**
   * testAnExistingAdminIsNotReplaced
   *
   * @return void
   */
  public function testAnExistingAdminIsNotReplaced(): void
  {
    $this->kit->file('src/Admin/PostAdmin.php', "<?php\n");

    try
    {
      $this->generate(['entity' => 'Post']);
      self::fail('The Admin class exists.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertStringContainsString('src/Admin/PostAdmin.php', $exception->getMessage());
    }
    self::assertSame(['src/Admin/PostAdmin.php'], $this->kit->files(), 'The translations are not changed.');
  }

  /**
   * modulesRefused
   *
   * @return iterable<string, array{array<string, string>, string}>
   */
  public static function modulesRefused(): iterable
  {
    yield 'key' => [['--key' => 'my news'], 'The key "my news" of the module'];
    yield 'parent' => [['--parent' => 'shop'], 'The parent "shop" is not a module of the admin: change --parent. Modules: catalog, post.'];
    yield 'default key' => [[], 'The admin has already a module "post": give another key with --key.'];
  }

  /**
   * testAKeyOrAParentThatIsNotValidWritesNothing
   * With such an attribute, the container is not compiled: every command of the console fails.
   *
   * @param array<string, string> $options
   * @param string                $message
   *
   * @return void
   */
  #[DataProvider('modulesRefused')]
  public function testAKeyOrAParentThatIsNotValidWritesNothing(array $options, string $message): void
  {
    AustralBundles::load();
    $registry = new ModuleRegistry([
      'catalog' => ['key' => 'catalog', 'path' => 'catalog', 'parent' => null],
      'post' => ['key' => 'post', 'path' => 'post', 'parent' => null],
    ]);
    try
    {
      $this->generate(['entity' => 'Post'] + $options, self::maker($this->doctrine(), new ModuleChecker($registry)));
      self::fail('The module is refused.');
    }
    catch (RuntimeCommandException $exception)
    {
      self::assertStringContainsString($message, $exception->getMessage());
    }
    self::assertSame([], $this->kit->files(), 'Nothing is generated.');
  }

  /**
   * generate
   * Runs MakeAdmin::generate() with the real Generator in the temporary project.
   *
   * @param array<string, mixed> $parameters Arguments and options of the command
   * @param MakeAdmin|null       $maker      With the Doctrine of the fixtures when null
   *
   * @return void
   */
  private function generate(array $parameters, ?MakeAdmin $maker = null): void
  {
    $maker ??= self::maker($this->doctrine());
    $input = self::input($maker, $parameters);
    $maker->generate($input, $this->kit->io($input), $this->kit->generator);
  }

  /**
   * doctrine
   *
   * @return ManagerRegistry The metadata of the fixture entities
   */
  private function doctrine(): ManagerRegistry
  {
    $metadata = [
      Post::class => new FakeClassMetadata(Post::class, [
        'id' => 'string',
        'title' => 'string',
        'picture' => 'string',
        'updated' => 'datetime',
      ], [
        'category' => ['target' => Category::class, 'single' => true],
      ]),
      Tag::class => new FakeClassMetadata(Tag::class, ['id' => 'string', 'name' => 'string']),
      Article::class => new FakeClassMetadata(Article::class, ['id' => 'string', 'isPublished' => 'boolean'], [
        'translates' => ['target' => ArticleTranslate::class, 'single' => false],
      ]),
      ArticleTranslate::class => new FakeClassMetadata(ArticleTranslate::class, ['id' => 'string', 'title' => 'string', 'language' => 'string'], [
        'master' => ['target' => Article::class, 'single' => true],
      ]),
    ];
    $manager = $this->createStub(ObjectManager::class);
    $manager->method('getClassMetadata')->willReturnCallback(static fn (string $class): FakeClassMetadata => $metadata[$class] ?? throw new \LogicException($class));
    $doctrine = $this->createStub(ManagerRegistry::class);
    $doctrine->method('getManagerForClass')->willReturn($manager);

    return $doctrine;
  }

  /**
   * maker
   *
   * @param ManagerRegistry|null $doctrine
   * @param ModuleChecker|null   $checker
   *
   * @return MakeAdmin
   */
  private static function maker(?ManagerRegistry $doctrine = null, ?ModuleChecker $checker = null): MakeAdmin
  {
    return new MakeAdmin(new AdminBlueprintFactory(new AdminFieldMapper()), new AdminTranslations(), $checker ?? new ModuleChecker(), $doctrine);
  }

  /**
   * command
   *
   * @param MakeAdmin $maker
   *
   * @return Command The command configured by the maker
   */
  private static function command(MakeAdmin $maker): Command
  {
    $command = new Command(MakeAdmin::getCommandName());
    $maker->configureCommand($command, new InputConfiguration());

    return $command;
  }

  /**
   * input
   *
   * @param MakeAdmin            $maker
   * @param array<string, mixed> $parameters Arguments and options of the command
   * @param string|null          $answers    Answers of an interactive command, null for a command not interactive
   *
   * @return ArrayInput
   */
  private static function input(MakeAdmin $maker, array $parameters, ?string $answers = null): ArrayInput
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
