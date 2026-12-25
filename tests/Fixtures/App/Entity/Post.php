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

use Austral\EntityFileBundle\Attribute\Path;
use Austral\EntityFileBundle\Attribute\UploadParameters;

/**
 * Post Entity: an entity of the fixture application, read by austral:make:admin (its metadata are written by the
 * test). The properties picture and attachment have the upload attributes of entity-file-bundle,
 * level is an enumeration.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Post
{
  /**
   * @var string|null
   */
  public ?string $image = null;

  /**
   * @var string|null
   */
  public ?string $document = null;

  /**
   * @var string|null
   */
  #[Path]
  public ?string $picture = null;

  /**
   * @var string|null
   */
  #[UploadParameters]
  public ?string $attachment = null;

  /**
   * @var Level|null
   */
  public ?Level $level = null;
}
