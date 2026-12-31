# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Added

- `austral:make:entity` command, moved from `austral/tools-bundle` and rewritten as a maker of `symfony/maker-bundle` (`Austral\MakerBundle\Maker\MakeEntity`). It creates the entity (`App\Entity\<Name>`), its translation (`<Name>Translate`) when it is translated, its entity manager (`App\EntityManager\<Name>EntityManager`) and its repositories.
- `austral:make:admin` command (`Austral\MakerBundle\Maker\MakeAdmin`), from the Admin generator of admin-bundle 3.1. It reads the Doctrine metadata of the entity and of its translation, and creates `App\Admin\<Name>Admin` with its list, filters and form.
- `austral:make:admin` adds the name of the module (`pages.names.<key>.singular` / `.plural`) to `translations/austral.en.yaml` and `translations/austral.fr.yaml`. A missing file is created. A file that cannot be changed safely is left as is, and the YAML to add is shown.
- Capabilities of the Austral bundles, asked only when their bundle is installed: `timestampable` (entity-bundle), `translate` (entity-translate-bundle), `file` and `cropper` (entity-file-bundle), `domain` (domain-bundle), `components` (content-block-bundle: `ComponentsInterface` and `EntityComponentsTrait`, on the translation of a translated entity).
- `austral:make:admin` adds the editor of the content blocks (`ContentBlockField::create('master')`) to the form of an entity whose class or translation implements `ComponentsInterface`.
- One negatable option by capability (`--translate` / `--no-translate`…). `domain` has three more options: `--domain-auto-id`, `--domain-for-all` and `--domain-auto-attachement`.
- Option `--fields` / `--no-fields` of `austral:make:entity`: runs `make:entity` of Symfony on the generated class (on `<Name>Translate` when the entity is translated) to add its fields.
- Option `--admin` of `austral:make:entity`: runs `austral:make:admin` at the end.
- Options `--key` and `--parent` of `austral:make:admin`.
- Both commands end with the list of the next steps (fields, admin module, `make:migration`…).

### Changed

- **BREAKING** PHP 8.4 minimum and Symfony 7.4.
- **BREAKING** `symfony/maker-bundle` (`^1.66`) is required: the commands are makers (tag `maker.command`), the generated classes are written by its `Generator`.
- **BREAKING** Every PHP file is in strict mode (`declare(strict_types=1)`): a scalar of the wrong type given to a method of the bundle (an `int` for a `string`, a numeric string for an `int`…) throws a `TypeError` instead of being converted
- **BREAKING** The generated classes use the classes of Austral 4.0: the interfaces of `austral/contracts` (`Austral\Contracts\Entity\EntityInterface`, `Austral\Contracts\File\FileInterface`, `Austral\Contracts\Translate\TranslateMasterInterface` / `TranslateChildInterface`), the attribute `Austral\EntityTranslateBundle\Attribute\Translate`, `Austral\DomainBundle\Attribute\DomainFilter` and `Austral\DomainBundle\Entity\Traits\FilterByDomainTrait` (were in http-bundle).
- **BREAKING** An entity with cropped images implements `Austral\Contracts\File\CropperInterface`. A translated one uses `Austral\EntityFileBundle\Bridge\EntityTranslate\Entity\Traits\EntityFileCropperTranslateMasterTrait` (was `Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterFileCropperTrait`), and its translation has `CropperInterface` and `EntityFileCropperTrait`.
- The generated classes start with `declare(strict_types=1)`.
- Generated entities use PHP attributes (Doctrine and Austral) instead of annotations.
- The generated entity manager gives the class of its entity to its constructor: the application autowires it, no YAML to change.
- The Admin class is declared by the attribute `#[AsAdminModule(entityManager: ..., entity: ...)]` of admin-bundle: no module to declare in YAML.
- Resources at the root of the package: `config/services.yaml` and `templates/maker/*.tpl.php`. Services are declared explicitly, without autowiring nor autoconfiguration.
- `AustralMakerExtension::getNamespace()` returns `https://austral.dev/schema/dic/austral_maker`.

### Fixed

- `austral:make:admin`: a field of an enumeration (`enumType`) is a `SelectField` and an `EnumFilter`, never in the search; it was a `TextField`, error 500 as soon as a value was displayed or sent.
- `austral:make:admin`: a `datetime` field keeps its time, in the form (`SymfonyField` with `DateTimeType`) and in the list (`d/m/Y H:i`); it was a `DateField`, which set the time to 00:00 each time the form was saved.
- `austral:make:admin`: `--key` and `--parent` are checked before anything is written (`Austral\MakerBundle\Bridge\Admin\ModuleChecker`); an unknown parent, a key that is not valid or already used made every command of the console fail.
- `austral:make:entity`: a new entity no longer takes the table of another one with the same short name in another sub-namespace (`Shop\Post`: `app_shop_post`); the names of the other entities do not change.
- `austral:make:entity`: the next steps remind to change `__toString()`, which returns the identifier.
- `austral:make:admin`: the attribute `AsAdminModule` gives the class of the entity (`entity`). Without it, admin-bundle does not know the class of the entity of the module (the class of an entity manager of the application is not found), and the `EntityField` of the other forms had no buttons to create and edit the entity.
- Generated `$id` typed `string`, compatible with the typed properties of the parent class.
- Same class name everywhere for the master and its translation (`blog_post` → `BlogPost` / `BlogPostTranslate`).

### Removed

- **BREAKING** `Austral\MakerBundle\Command\MakeEntity` and its service `austral.make.command`: replaced by the maker `Austral\MakerBundle\Maker\MakeEntity`.
- **BREAKING** Options `--all-properties` (`-a`), `--dirname` (`-d`), `--path-file` (`-p`) and `--namespace` of `austral:make:entity`: replaced by one option by capability. The class name gives the sub-namespace (`Blog\Post`).
- **BREAKING** Skeletons `src/Skeleton/Entity.php`, `EntityManager.php` and `Repository.php` (`##MARKERS##`): replaced by `templates/maker/*.tpl.php`.
- `src/Resources/config/services.yaml`, `parameters.yaml` and `command.yaml`: replaced by `config/services.yaml`.
- The seo option of 3.1 (URL, tree of pages): nothing is generated for it.

[Unreleased]: https://github.com/austral-project/maker-bundle/commits/4.x
