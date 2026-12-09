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

use Austral\Contracts\Translate\TranslateMasterInterface;

/**
 * Article Entity: a translated entity (its translation ArticleTranslate).
 *
 * @implements TranslateMasterInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
abstract class Article implements TranslateMasterInterface
{
}
