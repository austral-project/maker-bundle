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

namespace Austral\MakerBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Austral Maker Bundle.
 *
 * The makers austral:make:entity and austral:make:admin, built on symfony/maker-bundle. Development only: the
 * bundle is enabled in the "dev" environment of the application. Its resources are at the root of the package:
 * config/ (services) and templates/maker/ (templates of the generated classes).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralMakerBundle extends Bundle
{
  /**
   * {@inheritDoc}
   */
  public function getPath(): string
  {
    // Modern structure: config/ and templates/ are at the root of the bundle
    return \dirname(__DIR__);
  }
}
