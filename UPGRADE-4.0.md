# Upgrade from 3.1 to 4.0

In 3.1, the generators were in two bundles: `austral:make:entity` in `austral/tools-bundle`, and the Admin classes in `austral/admin-bundle` (`austral:admin:modules --generate`). In 4.0, both are in this bundle, built on `symfony/maker-bundle`.

## Requirements

- PHP 8.4 minimum
- Symfony 7.4
- Doctrine ORM 3
- symfony/maker-bundle `^1.66`

## Update the dependencies

This bundle is new in 4.0. Install it as a development dependency:

```diff
  "require-dev": {
+     "austral/maker-bundle": "^4.0"
  }
```

```bash
composer require --dev austral/maker-bundle
```

All `austral/*` packages must be upgraded to `^4.0` at the same time.

If you do not use Symfony Flex, register the two bundles in `config/bundles.php`, for the `dev` environment only:

```php
return [
    // ...
    Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true],
    Austral\MakerBundle\AustralMakerBundle::class => ['dev' => true],
];
```

## Breaking changes

### `austral:make:entity` is a maker of symfony/maker-bundle

The command keeps its name. It is now a maker of `symfony/maker-bundle` (`Austral\MakerBundle\Maker\MakeEntity`). The class `Austral\ToolsBundle\Command\MakeEntity` of 3.1 and the service `austral.make.command` no longer exist.

### Options of `austral:make:entity`

The options `--all-properties` (`-a`), `--dirname` (`-d`), `--path-file` (`-p`) and `--namespace` are removed, without alias.

- The capabilities are asked one by one, or given by their options. There is no option to enable all of them.
- The classes are always created in the namespace of the application (`App\`), in `src/`. A sub-namespace is given by the class name.

Before:

```bash
php bin/console austral:make:entity Post -a --dirname=Blog
```

After:

```bash
php bin/console austral:make:entity 'Blog\Post' --timestampable --translate --file --cropper --domain --components
```

| Capability | Option | Bundle needed |
|------------|--------|---------------|
| Dates of creation and of update | `--timestampable` | austral/entity-bundle |
| Translation | `--translate` | austral/entity-translate-bundle |
| Files | `--file` | austral/entity-file-bundle |
| Cropped images (needs `--file`) | `--cropper` | austral/entity-file-bundle |
| Filter by domain | `--domain`, `--domain-auto-id`, `--domain-for-all`, `--domain-auto-attachement` | austral/domain-bundle |
| Content blocks | `--components` | austral/content-block-bundle |

Each option has a negative form (`--no-translate`…). A capability whose bundle is not installed is not proposed. Without interaction, a capability not given is disabled.

The content blocks of 3.1 (`ComponentsInterface` of entity-bundle and `EntityTranslateMasterComponentsTrait`) are `--components`: the entity gets `Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface` and `EntityComponentsTrait`. A translated entity gets them on its translation: the blocks are by language, and the entity renders the blocks of its current translation. The seo question of 3.1 (URL, tree of pages) is removed: nothing is generated for it in 4.0.

### Services

The services are defined explicitly (no autowiring, no autoconfiguration); their ids are the class names, private. The bundle has no public alias: the makers are run from the console (`bin/console austral:make:entity`, `austral:make:admin`).

### Skeletons replaced by templates

The skeletons with `##MARKERS##` (`Skeleton/Entity.php`, `Skeleton/EntityManager.php`, `Skeleton/Repository.php`) are removed. The templates are `templates/maker/*.tpl.php`, rendered by the `Generator` of symfony/maker-bundle. If you copied a skeleton, rewrite it as a template of symfony/maker-bundle.

### Generated classes

The generated code uses PHP attributes and the classes of Austral 4.0.

Before (3.1):

```php
use Austral\EntityBundle\Entity\EntityInterface;
use Austral\EntityBundle\Entity\Interfaces\FileInterface;
use Austral\EntityBundle\Entity\Interfaces\TranslateMasterInterface;
use Austral\EntityTranslateBundle\Annotation\Translate;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterFileCropperTrait;
use Austral\HttpBundle\Annotation\DomainFilter;
use Austral\HttpBundle\Entity\Traits\FilterByDomainTrait;

/**
 * @ORM\Table(name="...")
 * @ORM\Entity(repositoryClass="...")
 */
```

After (4.0):

```php
use Austral\Contracts\Entity\EntityInterface;
use Austral\Contracts\File\CropperInterface;
use Austral\Contracts\File\FileInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\DomainBundle\Attribute\DomainFilter;
use Austral\DomainBundle\Entity\Traits\FilterByDomainTrait;
use Austral\EntityTranslateBundle\Attribute\Translate;

#[ORM\Table(name: 'app_blog_post')]
#[ORM\Entity(repositoryClass: BlogPostRepository::class)]
#[Translate(relationClass: BlogPostTranslate::class)]
#[DomainFilter(autoDomainId: true, forAllDomainEnabled: false, autoAttachement: true)]
```

Other changes in the generated classes:

- Every file starts with `declare(strict_types=1)`.
- `$id` is typed `string` (a UUID from `Ramsey\Uuid\Uuid::uuid4()`).
- An entity with cropped images implements `CropperInterface`. A translated one uses `Austral\EntityFileBundle\Bridge\EntityTranslate\Entity\Traits\EntityFileCropperTranslateMasterTrait` (was `EntityTranslateMasterFileCropperTrait`), and its translation has `CropperInterface` and `EntityFileCropperTrait`.
- `DomainFilter` has a third argument, `autoAttachement` (option `--domain-auto-attachement`).
- The entity manager gives the class of its entity to its constructor. The application autowires it: no service to declare in YAML.

```php
public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher)
{
  parent::__construct($doctrineEntityManager, $eventDispatcher, BlogPost::class);
}
```

The classes generated with 3.1 are not changed by the upgrade. Update their `use` statements and annotations as above.

### Admin classes: `austral:make:admin`

In 3.1, `austral:admin:modules --generate` (admin-bundle) created the Admin classes of the modules declared in the configuration. In 4.0, `austral:make:admin` creates the Admin class of one entity:

Before:

```bash
php bin/console austral:admin:modules --generate
```

After:

```bash
php bin/console austral:make:admin BlogPost
```

The Admin class is declared by the attribute `AsAdminModule` of admin-bundle, with the entity manager created by `austral:make:entity`:

```php
#[AsAdminModule(entityManager: BlogPostEntityManager::class, entity: BlogPost::class)]
class BlogPostAdmin extends Admin
```

The entity manager must exist (`App\EntityManager\<Name>EntityManager`). The name of the module is added to `translations/austral.en.yaml` and `translations/austral.fr.yaml`.
