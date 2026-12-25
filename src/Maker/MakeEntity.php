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

use Austral\MakerBundle\Admin\AdminBlueprintFactory;
use Austral\MakerBundle\Capability\CapabilityInterface;
use Austral\MakerBundle\Capability\CapabilityRegistry;
use Austral\MakerBundle\Capability\TranslateCapability;
use Austral\MakerBundle\Entity\EntityContext;
use Austral\MakerBundle\Entity\EntityContextFactory;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\MakerBundle\ApplicationAwareMakerInterface;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Bundle\MakerBundle\Str;
use Symfony\Bundle\MakerBundle\Util\ClassNameDetails;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Austral Make Entity.
 *
 * austral:make:entity <Name>: an Austral entity (App\Entity\<Name>), its translation (<Name>Translate) when it is
 * translated, its entity manager (App\EntityManager\<Name>EntityManager, autowired by the application) and its
 * repositories. The capabilities of the installed Austral bundles are asked, or given by the options
 * (--translate, --no-translate...). Then make:entity of symfony/maker-bundle adds the fields (to the translation
 * when the entity is translated) and, with --admin, austral:make:admin creates the admin module.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class MakeEntity extends AbstractMaker implements ApplicationAwareMakerInterface
{
  /**
   * Directory of the templates of the generated classes.
   */
  public const string TEMPLATES = __DIR__.'/../../templates/maker';

  /**
   * @var Application|null
   */
  private ?Application $application = null;

  /**
   * MakeEntity constructor
   *
   * @param CapabilityRegistry   $capabilities
   * @param EntityContextFactory $contextFactory
   * @param ManagerRegistry|null $doctrine
   */
  public function __construct(
    private readonly CapabilityRegistry $capabilities,
    private readonly EntityContextFactory $contextFactory,
    private readonly ?ManagerRegistry $doctrine = null,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public static function getCommandName(): string
  {
    return 'austral:make:entity';
  }

  /**
   * {@inheritDoc}
   */
  public static function getCommandDescription(): string
  {
    return 'Create an Austral entity with its translation, entity manager and repository';
  }

  /**
   * {@inheritDoc}
   */
  public function setApplication(Application $application): void
  {
    $this->application = $application;
  }

  /**
   * {@inheritDoc}
   */
  public function configureCommand(Command $command, InputConfiguration $inputConfig): void
  {
    $command
      ->addArgument('name', InputArgument::OPTIONAL, \sprintf('Class name of the entity to create (e.g. <fg=yellow>%s</>)', Str::asClassName(Str::getRandomTerm())))
      ->addOption('fields', null, InputOption::VALUE_NEGATABLE, 'Add the fields with make:entity at the end (asked when not given)')
      ->addOption('admin', null, InputOption::VALUE_NONE, 'Create the admin module of the entity with austral:make:admin at the end');
    $capabilities = [];
    foreach ($this->capabilities->all() as $capability)
    {
      $command->addOption($capability->getName(), null, InputOption::VALUE_NEGATABLE, $capability->getQuestion());
      $capabilities[] = \sprintf('  <comment>--%s</comment>  %s', $capability->getName(), $capability->getQuestion());
      foreach ($capability->getOptions() as $option => $config)
      {
        $command->addOption($option, null, InputOption::VALUE_NEGATABLE, $config['question']);
        $capabilities[] = \sprintf('    <comment>--%s</comment>  %s', $option, $config['question']);
      }
    }

    $command->setHelp(\sprintf(
      <<<'TXT'
        The <info>%%command.name%%</info> command creates an Austral entity, its entity manager and its repository:

          <info>php %%command.full_name%% BlogPost</info>

        The capabilities of the installed Austral bundles are asked, or given by their options (e.g. --translate or
        --no-translate; a capability not given is disabled when the command is not interactive):

        %s

        At the end, make:entity adds the fields of the entity (of its translation when it is translated); use
        <info>--no-fields</info> to skip it. With <info>--admin</info>, austral:make:admin creates the admin module of the entity.
        TXT,
      [] !== $capabilities ? implode("\n", $capabilities) : '  (no Austral bundle with a capability is installed)',
    ));
  }

  /**
   * {@inheritDoc}
   */
  public function configureDependencies(DependencyBuilder $dependencies, ?InputInterface $input = null): void
  {
    $dependencies->addClassDependency(EntityContextFactory::BASE_ENTITY, 'austral/entity-bundle');
    $dependencies->addClassDependency('Doctrine\ORM\Mapping\Entity', 'orm');
    $dependencies->addClassDependency('Ramsey\Uuid\Uuid', 'ramsey/uuid');
  }

  /**
   * interact
   * Asks the capabilities not given by the options, then their options.
   *
   * @param InputInterface $input
   * @param ConsoleStyle   $io
   * @param Command        $command
   *
   * @return void
   */
  public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
  {
    foreach ($this->capabilities->all() as $name => $capability)
    {
      if (null === $input->getOption($name))
      {
        $input->setOption($name, $this->areRequiresEnabled($input, $capability) && $io->confirm($capability->getQuestion(), false));
      }
      if (true !== $input->getOption($name))
      {
        continue;
      }
      foreach ($capability->getOptions() as $option => $config)
      {
        if (null === $input->getOption($option))
        {
          $input->setOption($option, $io->confirm($config['question'], $config['default']));
        }
      }
    }
  }

  /**
   * {@inheritDoc}
   *
   * @throws RuntimeCommandException when the name is missing, the entity is not in the namespace of the application,
   *                                 the capabilities are not valid or the table is the one of another entity
   */
  public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
  {
    $name = $input->getArgument('name');
    if (!\is_string($name) || '' === trim($name))
    {
      throw new RuntimeCommandException('The name of the entity is required.');
    }

    $entity = $generator->createClassNameDetails($name, 'Entity\\');
    // An absolute name must stay in the application: never write into a bundle or a library
    $rootNamespace = trim($generator->getRootNamespace(), '\\').'\\';
    if (!str_starts_with($entity->getFullName(), $rootNamespace))
    {
      throw new RuntimeCommandException(\sprintf('The entity "%s" must be in the namespace "%s" of the application.', $entity->getFullName(), rtrim($rootNamespace, '\\')));
    }
    $relativeName = $entity->getRelativeNameWithoutSuffix();
    $repository = $generator->createClassNameDetails($relativeName, 'Repository\\', 'Repository');
    $entityManager = $generator->createClassNameDetails($relativeName, 'EntityManager\\', 'EntityManager');
    [$enabled, $options] = $this->readCapabilities($input);
    $translate = null;
    $translateRepository = null;
    if ($enabled[TranslateCapability::NAME] ?? false)
    {
      $translate = $generator->createClassNameDetails($relativeName.'Translate', 'Entity\\');
      $translateRepository = $generator->createClassNameDetails($relativeName.'Translate', 'Repository\\', 'Repository');
    }

    try
    {
      $context = $this->contextFactory->create($entity->getFullName(), $repository->getFullName(), $translate?->getFullName(), $translateRepository?->getFullName(), $enabled, $options, $this->tables());
    }
    catch (\InvalidArgumentException $exception)
    {
      throw new RuntimeCommandException($exception->getMessage(), 0, $exception);
    }

    $generator->generateClass($entity->getFullName(), self::TEMPLATES.'/Entity.tpl.php', ['blueprint' => $context->getMaster()]);
    $this->generateWithEntity($generator, $repository, $entity, 'Repository.tpl.php');
    $this->generateWithEntity($generator, $entityManager, $entity, 'EntityManager.tpl.php');
    $translateBlueprint = $context->getTranslate();
    if (null !== $translate && null !== $translateBlueprint)
    {
      $generator->generateClass($translate->getFullName(), self::TEMPLATES.'/Entity.tpl.php', ['blueprint' => $translateBlueprint]);
      $this->generateWithEntity($generator, $translateRepository, $translate, 'Repository.tpl.php');
    }
    $generator->writeChanges();
    $this->writeSuccessMessage($io);

    // The fields are added to the translation of a translated entity
    $fieldsClass = $this->makeEntityName($generator, $translate ?? $entity);
    $fieldsAdded = $this->addFields($input, $io, $fieldsClass);
    $adminCreated = true === $input->getOption('admin') && $this->createAdmin($input, $io, $generator, $entity);

    $io->text('Next:');
    $io->listing($this->getNextSteps($context, $entity, $fieldsAdded ? null : $fieldsClass, $adminCreated));
  }

  /**
   * readCapabilities
   * The capabilities and their options given by the options of the command (or by the answers to the questions).
   *
   * @param InputInterface $input
   *
   * @return array{array<string, bool>, array<string, bool>} Capability name => enabled, option of a capability => value
   */
  private function readCapabilities(InputInterface $input): array
  {
    $enabled = [];
    $options = [];
    foreach ($this->capabilities->all() as $capabilityName => $capability)
    {
      $enabled[$capabilityName] = true === $input->getOption($capabilityName);
      foreach ($capability->getOptions() as $option => $config)
      {
        $value = $input->getOption($option);
        $options[$option] = \is_bool($value) ? $value : $config['default'];
      }
    }

    return [$enabled, $options];
  }

  /**
   * tables
   *
   * @return array<string, string> Entity of the application => name of its table
   */
  private function tables(): array
  {
    $tables = [];
    foreach ($this->doctrine?->getManagers() ?? [] as $manager)
    {
      foreach ($manager->getMetadataFactory()->getAllMetadata() as $metadata)
      {
        // A mapped superclass has no table; getTableName() is a method of the ORM, not of the interface
        if (!$metadata->getReflectionClass()->isAbstract() && method_exists($metadata, 'getTableName'))
        {
          $tables[$metadata->getName()] = (string) $metadata->getTableName();
        }
      }
    }

    return $tables;
  }

  /**
   * getNextSteps
   *
   * @param EntityContext    $context
   * @param ClassNameDetails $entity
   * @param string|null      $fieldsClass  Name of the class for make:entity, null when the fields were added
   * @param bool             $adminCreated the admin module was created
   *
   * @return list<string> What the user has to do after the generation
   */
  private function getNextSteps(EntityContext $context, ClassNameDetails $entity, ?string $fieldsClass, bool $adminCreated): array
  {
    $steps = $this->contextFactory->getNextSteps($context);
    if (null !== $fieldsClass)
    {
      $steps[] = \sprintf('Add the fields: <info>php bin/console make:entity %s</info>', $fieldsClass);
    }
    if (!$adminCreated && class_exists(AdminBlueprintFactory::ADMIN))
    {
      $steps[] = \sprintf('Create the admin module: <info>php bin/console %s %s</info>', MakeAdmin::getCommandName(), $entity->getRelativeName());
    }
    $steps[] = \sprintf('Change <info>__toString()</info> of %s: the entity is displayed with its identifier in the lists, the selects and the title of its form.', $entity->getShortName());
    $steps[] = 'Create the migration: <info>php bin/console make:migration</info>';

    return $steps;
  }

  /**
   * areRequiresEnabled
   *
   * @param InputInterface      $input
   * @param CapabilityInterface $capability
   *
   * @return bool The capabilities required by the capability are enabled
   */
  private function areRequiresEnabled(InputInterface $input, CapabilityInterface $capability): bool
  {
    foreach ($capability->getRequires() as $required)
    {
      if (true !== $input->getOption($required))
      {
        return false;
      }
    }

    return true;
  }

  /**
   * generateWithEntity
   * Generates a class whose template receives the entity (repository, entity manager).
   *
   * @param Generator        $generator
   * @param ClassNameDetails $class
   * @param ClassNameDetails $entity
   * @param string           $template  Name of the template in templates/maker
   *
   * @return void
   */
  private function generateWithEntity(Generator $generator, ClassNameDetails $class, ClassNameDetails $entity, string $template): void
  {
    $generator->generateClass($class->getFullName(), self::TEMPLATES.'/'.$template, [
      'entity_full_class_name' => $entity->getFullName(),
      'entity_class_name' => $entity->getShortName(),
    ]);
  }

  /**
   * makeEntityName
   *
   * @param Generator        $generator
   * @param ClassNameDetails $class
   *
   * @return string The name of the class for make:entity: relative to App\Entity, absolute otherwise
   */
  private function makeEntityName(Generator $generator, ClassNameDetails $class): string
  {
    $prefix = $generator->getRootNamespace().'\\Entity\\';

    return str_starts_with($class->getFullName(), $prefix) ? substr($class->getFullName(), \strlen($prefix)) : '\\'.$class->getFullName();
  }

  /**
   * addFields
   * Runs make:entity of symfony/maker-bundle on the generated class, when the user wants it (--fields or the
   * question) and the command is interactive.
   *
   * @param InputInterface $input
   * @param ConsoleStyle   $io
   * @param string         $class Name of the class for make:entity
   *
   * @return bool The fields were added
   */
  private function addFields(InputInterface $input, ConsoleStyle $io, string $class): bool
  {
    $fields = $input->getOption('fields');
    if (null === $fields)
    {
      $fields = $input->isInteractive() && $io->confirm(\sprintf('Add the fields of <info>%s</info> now with make:entity?', ltrim($class, '\\')), true);
    }
    if (true !== $fields)
    {
      return false;
    }
    if (!$input->isInteractive() || null === $this->application || !$this->application->has('make:entity'))
    {
      $io->note('make:entity is interactive: run it after this command.');

      return false;
    }

    $makeEntityInput = new ArrayInput(['command' => 'make:entity', 'name' => $class]);
    $makeEntityInput->setInteractive(true);
    $this->application->find('make:entity')->run($makeEntityInput, $io->getOutput());

    return true;
  }

  /**
   * createAdmin
   * Runs austral:make:admin in a new process: the classes changed by make:entity are already loaded by this one.
   *
   * @param InputInterface   $input
   * @param ConsoleStyle     $io
   * @param Generator        $generator
   * @param ClassNameDetails $entity
   *
   * @return bool The admin module was created
   */
  private function createAdmin(InputInterface $input, ConsoleStyle $io, Generator $generator, ClassNameDetails $entity): bool
  {
    $console = $generator->getRootDirectory().'/bin/console';
    $php = new PhpExecutableFinder()->find(false);
    if (!is_file($console) || false === $php)
    {
      $io->note(\sprintf('Create the admin module with: php bin/console %s %s', MakeAdmin::getCommandName(), $entity->getRelativeName()));

      return false;
    }

    $tty = $input->isInteractive() && Process::isTtySupported();
    $arguments = [$php, $console, MakeAdmin::getCommandName(), '\\'.$entity->getFullName()];
    if (!$tty)
    {
      $arguments[] = '--no-interaction';
    }
    $process = new Process($arguments, $generator->getRootDirectory(), null, null, null);
    $process->setTty($tty);
    $process->run(static function (string $type, string $buffer) use ($io): void {
      $io->write($buffer);
    });
    if (!$process->isSuccessful())
    {
      $io->error(\sprintf('%s failed (exit code %s).', MakeAdmin::getCommandName(), (string) $process->getExitCode()));

      return false;
    }

    return true;
  }
}
