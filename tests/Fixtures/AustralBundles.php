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

/**
 * The Austral bundles of the capabilities, "installed" for a test.
 *
 * The bundles of the capabilities (entity-bundle, entity-translate-bundle, entity-file-bundle, domain-bundle,
 * content-block-bundle) are not dependencies of maker-bundle: a capability is available when its classes exist. load()
 * declares empty classes, interfaces and traits with their names (stubs/), so all the capabilities are available in
 * the process. Once loaded, they cannot be removed: a test of a missing bundle runs in a separate process. The traits
 * are in "*.php.stub" files: never used by a class, they are not analysed by PHPStan nor PHP-CS-Fixer.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class AustralBundles
{
  /**
   * Classes, interfaces and traits of the bundles read by the capabilities and by austral:make:admin.
   *
   * @var list<string>
   */
  public const array CLASSES = [
    'Austral\AdminBundle\Module\ModuleDefinition',
    'Austral\AdminBundle\Module\ModuleRegistry',
    'Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait',
    'Austral\EntityTranslateBundle\Attribute\Translate',
    'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait',
    'Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait',
    'Austral\EntityFileBundle\Entity\Traits\EntityFileTrait',
    'Austral\EntityFileBundle\Entity\Traits\EntityFileCropperTrait',
    'Austral\EntityFileBundle\Attribute\Path',
    'Austral\EntityFileBundle\Attribute\UploadParameters',
    'Austral\DomainBundle\Attribute\DomainFilter',
    'Austral\DomainBundle\Entity\Traits\FilterByDomainTrait',
    'Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface',
    'Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait',
  ];

  /**
   * load
   * Declares the classes and traits of the bundles which are not installed (stubs/<short name>.php or .php.stub).
   *
   * @return void
   */
  public static function load(): void
  {
    foreach (self::CLASSES as $class)
    {
      if (class_exists($class) || interface_exists($class) || trait_exists($class))
      {
        continue;
      }
      $file = __DIR__.'/stubs/'.substr((string) strrchr($class, '\\'), 1).'.php';
      require_once is_file($file) ? $file : $file.'.stub';
    }
  }
}
