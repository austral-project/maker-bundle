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

namespace Austral\MakerBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Austral Maker Extension.
 *
 * Loads the services of the bundle: the makers (tag "maker.command" of symfony/maker-bundle), the capabilities of
 * austral:make:entity (tag "austral_maker.capability") and the builders of the generated classes.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralMakerExtension extends Extension
{
  /**
   * load
   *
   * @param array<array-key, mixed> $configs
   * @param ContainerBuilder        $container
   *
   * @return void
   */
  public function load(array $configs, ContainerBuilder $container): void
  {
    $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'));
    $loader->load('services.yaml');
  }

  /**
   * {@inheritDoc}
   */
  public function getAlias(): string
  {
    return 'austral_maker';
  }

  /**
   * {@inheritDoc}
   */
  public function getNamespace(): string
  {
    return 'https://austral.dev/schema/dic/austral_maker';
  }
}
