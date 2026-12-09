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

namespace Austral\MakerBundle\Tests\Fixtures;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\FileManager;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\Util\AutoloaderUtil;
use Symfony\Bundle\MakerBundle\Util\ComposerAutoloaderFinder;
use Symfony\Bundle\MakerBundle\Util\MakerFileLinkFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The real Generator of symfony/maker-bundle, writing in a temporary project.
 *
 * The classes of the root namespace are written in <project>/src (a Composer class loader of the test, never
 * registered: the generated classes are not loaded). The other files are written relative to the project.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class MakerKit
{
  /**
   * @var string Path of the temporary project
   */
  public readonly string $path;

  /**
   * @var Generator
   */
  public readonly Generator $generator;

  /**
   * @var FileManager
   */
  public readonly FileManager $fileManager;

  /**
   * @var BufferedOutput Output of the console style
   */
  public readonly BufferedOutput $output;

  /**
   * @var string|false Width of the terminal before the test (environment variable COLUMNS)
   */
  private string|false $columns;

  /**
   * MakerKit constructor
   * The console style writes lines of 120 characters, whatever the terminal of the test.
   *
   * @param string $rootNamespace Root namespace of the project ("App")
   */
  public function __construct(string $rootNamespace = 'App')
  {
    $this->columns = getenv('COLUMNS');
    putenv('COLUMNS=120');
    $this->path = sys_get_temp_dir().'/austral-maker-'.bin2hex(random_bytes(6));
    mkdir($this->path.'/src', 0o777, true);

    $classLoader = new ClassLoader();
    $classLoader->addPsr4(trim($rootNamespace, '\\').'\\', $this->path.'/src');
    $autoloaderFinder = new class($rootNamespace, $classLoader) extends ComposerAutoloaderFinder {
      /**
       * Anonymous constructor
       *
       * @param string      $rootNamespace
       * @param ClassLoader $classLoader   Class loader of the temporary project
       */
      public function __construct(string $rootNamespace, private readonly ClassLoader $classLoader)
      {
        parent::__construct($rootNamespace);
      }

      /**
       * {@inheritDoc}
       */
      public function getClassLoader(): ClassLoader
      {
        return $this->classLoader;
      }
    };

    $this->fileManager = new FileManager(new Filesystem(), new AutoloaderUtil($autoloaderFinder), new MakerFileLinkFormatter(null), $this->path);
    $this->generator = new Generator($this->fileManager, $rootNamespace);
    $this->output = new BufferedOutput();
  }

  /**
   * io
   *
   * @param InputInterface $input
   *
   * @return ConsoleStyle The console style of a maker, writing in $this->output
   */
  public function io(InputInterface $input): ConsoleStyle
  {
    return new ConsoleStyle($input, $this->output);
  }

  /**
   * file
   * Writes a file of the project, its folders created.
   *
   * @param string $name     Path of the file in the project
   * @param string $contents
   *
   * @return void
   */
  public function file(string $name, string $contents): void
  {
    new Filesystem()->dumpFile($this->path.'/'.$name, $contents);
  }

  /**
   * read
   *
   * @param string $name Path of the file in the project
   *
   * @return string The contents of the file
   */
  public function read(string $name): string
  {
    $contents = @file_get_contents($this->path.'/'.$name);
    if (false === $contents)
    {
      throw new \RuntimeException(\sprintf('The file "%s" was not generated.', $name));
    }

    return $contents;
  }

  /**
   * files
   *
   * @return list<string> Paths of the files of the project, sorted
   */
  public function files(): array
  {
    $files = [];
    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->path, \FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file)
    {
      if ($file instanceof \SplFileInfo && $file->isFile())
      {
        $files[] = substr($file->getPathname(), \strlen($this->path) + 1);
      }
    }
    sort($files);

    return $files;
  }

  /**
   * remove
   * Removes the temporary project and restores the width of the terminal.
   *
   * @return void
   */
  public function remove(): void
  {
    putenv(false === $this->columns ? 'COLUMNS' : 'COLUMNS='.$this->columns);
    new Filesystem()->remove($this->path);
  }

  /**
   * render
   * Renders a template of templates/maker as the Generator does (FileManager::parseTemplate()).
   *
   * @param string               $template  Name of the template (Entity.tpl.php)
   * @param array<string, mixed> $variables
   *
   * @return string
   */
  public static function render(string $template, array $variables): string
  {
    ob_start();
    extract($variables, \EXTR_SKIP);
    include \dirname(__DIR__, 2).'/templates/maker/'.$template;

    return (string) ob_get_clean();
  }

  /**
   * assertValidPhp
   * The code is valid PHP: token_get_all() with TOKEN_PARSE throws a \ParseError otherwise.
   *
   * @param string $code
   *
   * @return void
   */
  public static function assertValidPhp(string $code): void
  {
    try
    {
      $tokens = token_get_all($code, \TOKEN_PARSE);
      Assert::assertNotEmpty($tokens);
    }
    catch (\ParseError $error)
    {
      throw new AssertionFailedError(\sprintf("The generated code is not valid PHP (%s, line %d):\n%s", $error->getMessage(), $error->getLine(), $code));
    }
    Assert::assertStringStartsWith("<?php\n", $code);
  }
}
