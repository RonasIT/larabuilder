[![Coverage Status](https://coveralls.io/repos/github/RonasIT/larabuilder/badge.svg?branch=master)](https://coveralls.io/github/RonasIT/larabuilder?branch=master)

# Laravel Builder

For internal architecture and contributor guidance, see [ARCHITECTURE.md](ARCHITECTURE.md).

## Installation

```bash
composer require ronasit/larabuilder --dev
```

## Usage

The logic of the package usage consists of the three stages:
1. Open a `php` file
2. Call required class modifications methods
3. Render modified class structure and overwrite existing file

```php
new PHPFileBuilder(app_path('Models/User.php'))
    ->addArrayPropertyItem('fillable', 'is_active')
    ->setProperty('casts', [
        'is_active' => 'boolean',
    ], AccessModifierEnum::Protected)
    ->save();
```

### Features

#### setProperty

Add new class property with the passed value and passed access level in case property does not exist in the class. Otherwise
will change already existing class property's value **AND access level**

#### addArrayPropertyItem

Add new item to the `array` class property. Will add new property in case it does not exist yet.

#### removeArrayPropertyItem

Remove items from the `array` class property. If the property or item does not exist no action is taken.

#### insertCodeToMethod

Insert the provided code into the specified method body at the desired position - by default, to the end of the method.

#### addImports

Add new imports to the file. This method will add a new import only in case it does not exist yet, preventing duplicate `use` statements.

#### addTraits

Add new `use TraitName;` statements to a class, trait, or enum. This method automatically adds the corresponding `use` imports at the top of the file and prevents duplicate trait usages.

**Note:** Need to provide the full trait class name (FQCN); the method will import it automatically.

#### addReturnedArrayItem

Add or update an item in the array returned by a method. The method must have a single `return` statement with an array
literal. If a key is given and already exists, its value is updated; otherwise the item is appended. Works with classes,
traits, and enums.

Both `$value` and `$key` are passed as strings. A bare identifier (`logo`, `datetime`) is inserted as a string literal;
anything else — `null`, `true`, `false`, numbers, `RoleEnum::class`, `self::Second`, `['admin', 'editor']` — is inserted as raw PHP code.

When an item is appended, the formatting of the array follows two rules: an array that was already multiline stays
multiline, and an array that grows past two items becomes multiline. Otherwise the original style is kept.

```php
new PHPFileBuilder(app_path('Models/User.php'))
    ->addReturnedArrayItem('casts', 'RoleEnum::class', 'role')  // 'role' => RoleEnum::class
    ->addReturnedArrayItem('casts', 'datetime', 'created_at')   // 'created_at' => 'datetime'
    ->addReturnedArrayItem('getAvailableRelations', 'logo')     // 'logo'
    ->save();
```

Throws:
- `NodeNotExistException` if the method does not exist
- `MultipleReturnStatementsException` if the method has more than one `return`
- `UnexpectedReturnTypeException` if the returned value is not an array literal
- `InvalidPHPCodeException` if the given value or key cannot be parsed.

#### addMethod

Add a new method to a class, trait, or enum. Throws `NodeAlreadyExistsException` if a method with the given name already exists.

```php
new PHPFileBuilder(app_path('Http/Controllers/UserController.php'))
    ->addMethod(
        name: 'delete',
        code: '
            $service->delete($id);
            return response()->noContent();
        ',
        params: new MethodParamsList(
            new MethodParamDTO(name: 'request', type: 'DeleteRequest'),
            new MethodParamDTO(name: 'service', type: 'UserService'),
            new MethodParamDTO(name: 'id', type: 'int'),
        ),
        returnType: 'Response',
    )
    ->save();
```

#### removeMethod

Remove a method by name from a class, trait, enum, or interface.

#### removeClassAttribute

Remove a [PHP attribute](https://www.php.net/manual/en/language.attributes.overview.php) from the class. The attribute is matched by its short name, case-insensitively, so `MyAttribute`, `App\MyAttribute` and `\App\MyAttribute` all match the same attribute. Throws `InvalidStructureTypeException` if the file contains no class.

## Special Laravel structure builders

### Bootstrap app

To modify the Laravel bootstrap app file, use special `AppBootstrapBuilder`:

```php
new AppBootstrapBuilder()->addExceptionsRender(ExpectationFailedException::class,  '
    throw $exception;
')->save();
```

This builder has all the features described above and the special methods:

#### addExceptionsRender

Adds a new exception render to the `withExceptions` called method in case it does not exist yet. Does not modify already added
render for the passed exception class.

**Note** Need to provide the full exception class name (FQCN) to the method, it automatically imports it.

#### addMiddlewarePrependToGroup

Adds middleware to a named group via `prependToGroup` inside the `withMiddleware` closure. 
Accepts a single class name or string, or an array of them. Skips values that already exist in the target group. 
Does not affect other groups.
Supports `InsertPositionEnum::Start` and `InsertPositionEnum::End` to control the insertion position. `End` is used by default.

```php
new AppBootstrapBuilder(bootstrap_path('app.php'))
    ->addMiddlewarePrependToGroup('api', [
        MyMiddleware::class,
        'throttle:60,1',
    ])
    ->addMiddlewarePrependToGroup('web', WebMiddleware::class,, InsertPositionEnum::Start)
    ->save();

**Note:** Provide the full class name (FQCN) for class-based middleware — the method imports it automatically.

## Contributing

Thank you for considering contributing to Laravel Builder package! The contribution guide
can be found in the [Contributing guide](CONTRIBUTING.md).

## License

Laravel Builder package is open-sourced software licensed under the [MIT license](LICENSE).
