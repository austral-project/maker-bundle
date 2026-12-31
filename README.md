# Austral Maker Bundle

[![Version](https://img.shields.io/packagist/v/austral/maker-bundle?label=version)](https://packagist.org/packages/austral/maker-bundle)
[![CI](https://github.com/austral-project/maker-bundle/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/maker-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/maker-bundle/php?version=4.x-dev)](https://packagist.org/packages/austral/maker-bundle)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/maker-bundle)](LICENSE)

Code generators for Austral, built on [Symfony MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html): entities (`austral:make:entity`) and admin modules (`austral:make:admin`). Development only.

> This bundle is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

These generators come from `tools-bundle` and `admin-bundle` in Austral 3.1. Moving them here keeps `tools-bundle` free of any dependency on the other Austral bundles.

## Requirements

- PHP 8.4 or higher
- Symfony 7.4
- symfony/maker-bundle 1.66 or higher
- austral/entity-bundle, for the generated entities
- Optional, each one enables a capability of `austral:make:entity`: austral/entity-translate-bundle, austral/entity-file-bundle, austral/domain-bundle, austral/content-block-bundle
- For `austral:make:admin`: austral/admin-bundle, austral/list-bundle, austral/filter-bundle, austral/form-bundle and Doctrine ORM

## Installation

Install it as a development dependency only:

```bash
composer require --dev austral/maker-bundle
```

It installs `symfony/maker-bundle`. If you do not use Symfony Flex, register the two bundles in `config/bundles.php`, for the `dev` environment only:

```php
return [
    // ...
    Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true],
    Austral\MakerBundle\AustralMakerBundle::class => ['dev' => true],
];
```

## Usage

### `austral:make:entity`

```bash
php bin/console austral:make:entity BlogPost
```

It creates, in the namespace of the application:

- `App\Entity\BlogPost`: extends `Austral\EntityBundle\Entity\Entity`, implements `Austral\Contracts\Entity\EntityInterface`, `string` id (UUID), table `app_blog_post`;
- `App\Entity\BlogPostTranslate`, when the entity is translated;
- `App\EntityManager\BlogPostEntityManager`: its constructor gives the class of the entity, the application autowires it;
- `App\Repository\BlogPostRepository` (and `BlogPostTranslateRepository`): extend `Austral\EntityBundle\Repository\EntityRepository`.

A class name with a sub-namespace (`Blog\Post`) creates `App\Entity\Blog\Post`. A class outside the namespace of the application is refused.

The capabilities are asked one by one. Only the capabilities of the installed bundles are proposed. Each one has an option, with a negative form (`--no-translate`…):

| Option | Bundle | Generated |
|--------|--------|-----------|
| `--timestampable` | entity-bundle | `EntityTimestampableTrait` (fields `created` and `updated`) |
| `--translate` | entity-translate-bundle | `<Name>Translate`, attribute `#[Translate]`, `TranslateMasterInterface` / `TranslateChildInterface` |
| `--file` | entity-file-bundle | `FileInterface`, `EntityFileTrait` |
| `--cropper` (needs `--file`) | entity-file-bundle | `CropperInterface`, `EntityFileCropperTrait` (on the translation when the entity is translated) |
| `--domain` | domain-bundle | attribute `#[DomainFilter]`, `FilterByDomainInterface`, `FilterByDomainTrait` |
| `--components` | content-block-bundle | `ComponentsInterface`, `EntityComponentsTrait` (on the translation when the entity is translated: blocks by language) |

The options of `--domain` are the arguments of `#[DomainFilter]`:

- `--domain-auto-id`: the entity belongs to one domain, the current one when it is created (`autoDomainId`, yes by default);
- `--domain-for-all`: the entity can belong to all the domains (`forAllDomainEnabled`, no by default);
- `--domain-auto-attachement`: the entity is attached to the current domain when it has none (`autoAttachement`, yes by default).

With neither `--domain-auto-id` nor `--domain-for-all`, the entity gets a `domainIds` property (JSON column `domain_ids`).

Other options:

- `--fields` / `--no-fields`: run `make:entity` of Symfony at the end to add the fields (to `<Name>Translate` when the entity is translated). Asked when not given.
- `--admin`: run `austral:make:admin` at the end.

Without interaction (`--no-interaction`), a capability not given is disabled, and `make:entity` is not run: add the fields afterwards.

The table is `app_<name>`. When another entity has this table (`Blog\Post`, then `Shop\Post`), the sub-namespace is added: `app_shop_post`. If this one is used too, the command stops and nothing is written.

### `austral:make:admin`

```bash
php bin/console austral:make:admin BlogPost
```

It reads the Doctrine metadata of the entity, and of its translation, and creates `App\Admin\BlogPostAdmin`:

- declared by `#[AsAdminModule(entityManager: BlogPostEntityManager::class, entity: BlogPost::class)]`: no YAML to write;
- `configureListMapper()`: a column by string, number, boolean, enumeration and date field (with its time for a `datetime`) and by many-to-one or one-to-one relation, and the date of update;
- `configureFilterMapper()`: a search on the string fields of the entity, a filter by boolean field and by enumeration of the entity;
- `configureFormMapper()`: a form field by field (text, textarea, number, switch, date, date and time, time, choice for an enumeration, upload, entity), and the editor of the content blocks (`ContentBlockField::create('master')`) when the entity or its translation implements `ComponentsInterface`.

The fields managed by Austral (`id`, `created`, `updated`, `language`, `master`, `translates`…) are left out. The entity manager `App\EntityManager\<Name>EntityManager` must exist.

The name of the module is added to `translations/austral.en.yaml` and `translations/austral.fr.yaml` (a missing file is created):

```yaml
pages:
  names:
    blogPost:
      singular: Blog Post
      plural: Blog Posts
```

Options:

- `--key`: key of the module (from the class name by default: `BlogPost` → `blog-post`);
- `--parent`: keys of the parent module, joined by `/` (none by default, asked when not given).

Both are checked before anything is written: letters, digits, `_` and `-` only, a parent that is a module of the admin, a key that is not used yet and is not a page of the admin (`login`, `logout`, `me`, `password`, `two-factor`).

### Example: a translated entity with images

```bash
php bin/console austral:make:entity BlogPost --translate --file --cropper --timestampable --no-domain
```

1. The command creates `BlogPost`, `BlogPostTranslate`, `BlogPostEntityManager`, `BlogPostRepository` and `BlogPostTranslateRepository`.
2. It proposes to run `make:entity BlogPostTranslate`: add the translated fields (title, image…). Add the other fields to `BlogPost` with `php bin/console make:entity BlogPost`.
3. Add the attributes of entity-file-bundle to the file fields (`use Austral\EntityFileBundle\Attribute as AustralFile;`): `#[AustralFile\Path]`, `#[AustralFile\UploadParameters]`, `#[AustralFile\ImageSize]`.
4. Create the admin module, then the migration:

```bash
php bin/console austral:make:admin BlogPost
php bin/console make:migration
```

With `--admin` on the first command, `austral:make:admin` runs at the end.

## Documentation

The full documentation is available at https://austral.dev.

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).

Austral V4 is designed and maintained by Matthieu Beurel. Parts of the code, tests and documentation were written with the assistance of Claude (Anthropic); every change is reviewed by the maintainer.
