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

namespace Austral\MakerBundle\Maker;

use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\MakerBundle\Admin\AdminBlueprintFactory;
use Austral\MakerBundle\Admin\AdminTranslations;
use Austral\MakerBundle\Bridge\Admin\ModuleChecker;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Bundle\MakerBundle\Str;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Austral Make Admin.
 *
 * austral:make:admin <Entity>: the admin module of an entity, App\Admin\<Name>Admin declared by the attribute
 * AsAdminModule (no YAML), with the columns of its list, its filters and the fields of its form read from the
 * Doctrine metadata of the entity and of its translation. The name of the module is added to
 * translations/austral.{en,fr}.yaml (pages.names.<key>.singular / .plural).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class MakeAdmin extends AbstractMaker
{
  /**
   * MakeAdmin constructor
   *
   * @param AdminBlueprintFactory $blueprintFactory
   * @param AdminTranslations     $translations
   * @param ModuleChecker         $moduleChecker
   * @param ManagerRegistry|null  $doctrine
   */
  public function __construct(
    private readonly AdminBlueprintFactory $blueprintFactory,
    private readonly AdminTranslations $translations,
    private readonly ModuleChecker $moduleChecker,
    private readonly ?ManagerRegistry $doctrine = null,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public static function getCommandName(): string
  {
    return 'austral:make:admin';
  }

  /**
   * {@inheritDoc}
   */
  public static function getCommandDescription(): string
  {
    return 'Create the admin module of an Austral entity';
  }

  /**
   * {@inheritDoc}
   */
  public function configureCommand(Command $command, InputConfiguration $inputConfig): void
  {
    $command
      ->addArgument('entity', InputArgument::OPTIONAL, \sprintf('Class name of the entity (e.g. <fg=yellow>%s</>)', Str::asClassName(Str::getRandomTerm())))
      ->addOption('parent', null, InputOption::VALUE_REQUIRED, 'Keys of the parent module joined by "/" (e.g. "catalog"), none by default')
      ->addOption('key', null, InputOption::VALUE_REQUIRED, 'Key of the module, from the name of the entity by default (BlogPost: blog-post)')
      ->setHelp(<<<'TXT'
        The <info>%command.name%</info> command creates the admin module of an entity:

          <info>php %command.full_name% BlogPost</info>

        The Admin class (App\Admin\BlogPostAdmin) is declared by the attribute AsAdminModule, with the entity manager
        App\EntityManager\BlogPostEntityManager (created by austral:make:entity). Its list, filters and form are
        made from the fields of the entity and of its translation. The name of the module is added to
        translations/austral.en.yaml and translations/austral.fr.yaml.
        TXT);
  }

  /**
   * {@inheritDoc}
   */
  public function configureDependencies(DependencyBuilder $dependencies, ?InputInterface $input = null): void
  {
    $dependencies->addClassDependency(AdminBlueprintFactory::ADMIN, 'austral/admin-bundle');
    $dependencies->addClassDependency('Austral\ListBundle\Column\ValueColumn', 'austral/list-bundle');
    $dependencies->addClassDependency('Austral\FilterBundle\Filter\SearchFilter', 'austral/filter-bundle');
    $dependencies->addClassDependency('Austral\FormBundle\Field\TextField', 'austral/form-bundle');
    $dependencies->addClassDependency('Doctrine\Bundle\DoctrineBundle\DoctrineBundle', 'orm');
  }

  /**
   * interact
   * Asks the parent module when it is not given.
   *
   * @param InputInterface $input
   * @param ConsoleStyle   $io
   * @param Command        $command
   *
   * @return void
   */
  public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
  {
    if (null === $input->getOption('parent'))
    {
      $parent = $io->ask('Keys of the parent module joined by "/" (empty for none)');
      $input->setOption('parent', \is_string($parent) && '' !== trim($parent) ? trim($parent) : null);
    }
  }

  /**
   * {@inheritDoc}
   *
   * @throws RuntimeCommandException when the entity or its entity manager is not found, or when the key or the parent of
   *                                 the module is not valid
   */
  public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
  {
    $name = $input->getArgument('entity');
    if (!\is_string($name) || '' === trim($name))
    {
      throw new RuntimeCommandException('The class name of the entity is required.');
    }
    $entity = $generator->createClassNameDetails($name, 'Entity\\');
    $entityClass = $entity->getFullName();
    if (!class_exists($entityClass))
    {
      throw new RuntimeCommandException(\sprintf('The entity "%s" does not exist: create it with austral:make:entity.', $entityClass));
    }
    $manager = $this->doctrine?->getManagerForClass($entityClass);
    if (null === $manager)
    {
      throw new RuntimeCommandException(\sprintf('"%s" is not an entity managed by Doctrine.', $entityClass));
    }
    $metadata = $manager->getClassMetadata($entityClass);
    $translateMetadata = null;
    $translateClass = $metadata->hasAssociation('translates') ? $metadata->getAssociationTargetClass('translates') : null;
    if (null !== $translateClass && class_exists($translateClass) && is_a($entityClass, TranslateMasterInterface::class, true))
    {
      $translateMetadata = $manager->getClassMetadata($translateClass);
    }

    $relativeName = $entity->getRelativeNameWithoutSuffix();
    $entityManager = $generator->createClassNameDetails($relativeName, 'EntityManager\\', 'EntityManager');
    if (!class_exists($entityManager->getFullName()))
    {
      throw new RuntimeCommandException(\sprintf('The entity manager "%s" does not exist: create it with austral:make:entity, or write it (constructor giving the class of the entity).', $entityManager->getFullName()));
    }
    $admin = $generator->createClassNameDetails($relativeName, 'Admin\\', 'Admin');
    $key = $input->getOption('key');
    $key = \is_string($key) && '' !== $key ? $key : null;
    $parent = $input->getOption('parent');
    $parent = \is_string($parent) && '' !== trim($parent, '/') ? trim($parent, '/') : null;
    try
    {
      $this->moduleChecker->check($key ?? AdminBlueprintFactory::moduleKey($admin->getFullName()), $parent);
    }
    catch (\InvalidArgumentException $exception)
    {
      throw new RuntimeCommandException($exception->getMessage(), 0, $exception);
    }
    $blueprint = $this->blueprintFactory->create(
      $metadata,
      $translateMetadata,
      $admin->getFullName(),
      $entityManager->getFullName(),
      $key,
      $parent,
    );
    $generator->generateClass($admin->getFullName(), MakeEntity::TEMPLATES.'/Admin.tpl.php', ['blueprint' => $blueprint]);

    // Name of the module in the translations of the application
    $singular = Str::asHumanWords($entity->getShortName());
    $plural = Str::asHumanWords(ucfirst(Str::singularCamelCaseToPluralCamelCase($entity->getShortName())));
    $failures = $this->addTranslations($generator, $blueprint->translationKey, $singular, $plural);
    $generator->writeChanges();
    $this->writeSuccessMessage($io);

    foreach ($failures as $path => $error)
    {
      $message = [
        \sprintf('%s: the file could not be changed safely. Add:', $path),
        $this->translations->getSnippet($blueprint->translationKey, $singular, $plural),
      ];
      if ($io->isVerbose())
      {
        $message[] = $error;
      }
      $io->warning($message);
    }
    $io->text('Next:');
    $io->listing([
      \sprintf('Check the list, filters and form of <info>%s</info>.', $admin->getRelativeName()),
      \sprintf('Translate the name of the module in translations/austral.*.yaml (<info>pages.names.%s</info>) and the labels of the fields (fields.*.entitled).', $blueprint->translationKey),
    ]);
  }

  /**
   * addTranslations
   * Adds the name of the module to the files of translations of the application (written by writeChanges()).
   *
   * @param Generator $generator
   * @param string    $key       Translation key of the module
   * @param string    $singular
   * @param string    $plural
   *
   * @return array<string, string> The files which could not be changed: path => message of the error
   */
  private function addTranslations(Generator $generator, string $key, string $singular, string $plural): array
  {
    $failures = [];
    foreach (AdminTranslations::LOCALES as $locale)
    {
      $path = $this->translations->getPath($locale);
      $file = $generator->getRootDirectory().'/'.$path;
      $contents = is_file($file) ? file_get_contents($file) : null;
      try
      {
        $newContents = $this->translations->add(false === $contents ? null : $contents, $key, $singular, $plural);
      }
      catch (\RuntimeException $exception)
      {
        $failures[$path] = $exception->getMessage();
        continue;
      }
      if (null !== $newContents)
      {
        $generator->dumpFile($path, $newContents);
      }
    }

    return $failures;
  }
}
