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

namespace Austral\MakerBundle\Tests\Fixtures\App\Entity;

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;

/**
 * Page Entity: an entity of the fixture application with content blocks (ComponentsInterface of content-block-bundle,
 * declared by Fixtures\AustralBundles::load()), read by austral:make:admin.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Page implements ComponentsInterface
{
  /**
   * @var string|null
   */
  public ?string $title = null;
}
