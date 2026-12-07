<?php

namespace RonasIT\Larabuilder\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use RonasIT\Larabuilder\Builders\PHPFileBuilder;
use RonasIT\Larabuilder\DTO\MethodParamDTO;
use RonasIT\Larabuilder\DTO\MethodParamsList;
use RonasIT\Larabuilder\Enums\AccessModifierEnum;
use RonasIT\Larabuilder\Enums\InsertPositionEnum;
use RonasIT\Larabuilder\Exceptions\InvalidPHPCodeException;
use RonasIT\Larabuilder\Exceptions\InvalidPHPFileException;
use RonasIT\Larabuilder\Exceptions\InvalidStructureTypeException;
use RonasIT\Larabuilder\Exceptions\MultipleReturnStatementsException;
use RonasIT\Larabuilder\Exceptions\NodeAlreadyExistsException;
use RonasIT\Larabuilder\Exceptions\NodeNotExistException;
use RonasIT\Larabuilder\Exceptions\UnexpectedPropertyTypeException;
use RonasIT\Larabuilder\Exceptions\UnexpectedReturnTypeException;
use RonasIT\Larabuilder\Tests\Support\Traits\PHPFileBuilderTestMockTrait;

class PHPFileBuilderTest extends TestCase
{
    use PHPFileBuilderTestMockTrait;

    public function testSetProperty(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_properties.php'),
        );

        new PHPFileBuilder($file)
            ->setProperty('intProperty', 1.23)
            ->setProperty('arrayProperty', ['id' => 123])
            ->setProperty('floatProperty', 56)
            ->setProperty('nullProperty', 'Changed to String')
            ->setProperty('stringProperty', 'changed string')
            ->setProperty('boolProperty', true, AccessModifierEnum::Private)
            ->setProperty('newMultiArrayProperty', [
                'arrayProperty' => [1, 'string', true],
                'someKey' => 1,
            ])
            ->setProperty('newString', 'string', AccessModifierEnum::Private)
            ->setProperty('newString', 'some string')
            ->save();
    }

    public function testSetPropertyWithoutExistingProperties(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_new_properties.php'),
        );

        new PHPFileBuilder($file)
            ->setProperty('newString', 'some string')
            ->setProperty('newString', 'update string')
            ->save();
    }

    public function testSetPropertyNotClassTrait(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'SetProperty' operation may only be applied to: Class, Trait.");

        new PHPFileBuilder($file)
            ->setProperty('newString', 'some string')
            ->save();
    }

    public function testAddArrayPropertyItem(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_array_properties.php'),
        );

        new PHPFileBuilder($file)
            ->addArrayPropertyItem('fillable', 'age')
            ->addArrayPropertyItem('role', 'admin')
            ->addArrayPropertyItem('bool', true)
            ->addArrayPropertyItem('tags', 'three')
            ->addArrayPropertyItem('tags', 4)
            ->addArrayPropertyItem('newMultiArrayProperty', [
                'array' => [2, 'string', false],
            ])
            ->save();
    }

    public function testAddArrayPropertyItemThrowsException(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->assertExceptionThrew(UnexpectedPropertyTypeException::class, "Property 'boolProperty' has unexpected type. Expected 'array', actual 'bool'.");

        new PHPFileBuilder($file)
            ->addArrayPropertyItem('boolProperty', 'value')
            ->save();
    }

    public function testAddArrayPropertyItemNotClassTrait(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'AddArrayPropertyItem' operation may only be applied to: Class, Trait.");

        new PHPFileBuilder($file)
            ->addArrayPropertyItem('fillable', 'age')
            ->save();
    }

    public function testInvalidPhpFileThrowsException(): void
    {
        $file = $this->generateOriginalStructurePath('invalid_file.php');

        $this->assertExceptionThrew(InvalidPHPFileException::class, "Cannot parse PHP file: {$file}");

        new PHPFileBuilder($file);
    }

    public function testSetPropertyInTrait(): void
    {
        $file = $this->generateOriginalStructurePath('trait.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'trait.php'),
        );

        new PHPFileBuilder($file)
            ->setProperty('floatProperty', 56)
            ->addArrayPropertyItem('tags', 'three')
            ->addArrayPropertyItem('tags', 4)
            ->setProperty('newString', 'some string')
            ->setProperty('default', null)
            ->removeArrayPropertyItem('fillable', ['name'])
            ->save();
    }

    public function testRemoveArrayPropertyItem(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_array_properties_removed.php'),
        );

        new PHPFileBuilder($file)
            ->removeArrayPropertyItem('fillable', ['name', 'age'])
            ->removeArrayPropertyItem('tags', ['two', 3, 5.5, true])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['string1'])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['arrayProperty' => [0 => 1, 1 => 'string', 2 => true]])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['arrayProperty2' => [1]])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['arrayProperty2' => [1, 2, 3, 4]])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['arrayProperty2' => [null, null, null]])
            ->removeArrayPropertyItem('newMultiArrayProperty', ['arrayProperty3' => ['key1' => 5, 'key2' => 3.67, 'key3' => false, 'key4' => 'test', 'key5' => [10, true, 'foo'], 'key6' => null]])
            ->save();
    }

    public function testRemoveArrayPropertyItemThrowsException(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->assertExceptionThrew(UnexpectedPropertyTypeException::class, "Property 'boolProperty' has unexpected type. Expected 'array', actual 'bool'.");

        new PHPFileBuilder($file)
            ->removeArrayPropertyItem('boolProperty', ['value'])
            ->save();
    }

    public function testRemoveArrayPropertyItemNoProperty(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->removeArrayPropertyItem('notProperty', ['value'])
            ->save();
    }

    public function testRemoveArrayPropertyUnexpectedPropertyExceptionNull(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->assertExceptionThrew(UnexpectedPropertyTypeException::class, "Property 'nullProperty' has unexpected type. Expected 'array', actual 'null'.");

        new PHPFileBuilder($file)
            ->removeArrayPropertyItem('nullProperty', ['value'])
            ->save();
    }

    public function testRemoveArrayPropertyNotClassTrait(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'RemoveArrayPropertyItem' operation may only be applied to: Class, Trait.");

        new PHPFileBuilder($file)
            ->removeArrayPropertyItem('nullProperty', ['value'])
            ->save();
    }

    public static function provideAddImportsFiles(): array
    {
        return [
            [
                'fixture' => 'class.php',
            ],
            [
                'fixture' => 'trait.php',
            ],
            [
                'fixture' => 'interface.php',
            ],
            [
                'fixture' => 'enum.php',
            ],
        ];
    }

    #[DataProvider('provideAddImportsFiles')]
    public function testAddImports(string $fixture): void
    {
        $file = $this->generateOriginalStructurePath($fixture);

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, "add_imports_to_{$fixture}"),
        );

        new PHPFileBuilder($file)
            ->addImports([
                'RonasIT\Larabuilder\Tests\Support\FirstClass',
                'RonasIT\Larabuilder\Tests\Support\SecondClass',
                'RonasIT\Larabuilder\Tests\Support\ThirdClass',
            ])
            ->save();
    }

    public function testAddImportsEmptyList(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->addImports([])
            ->save();
    }

    public function testAddImportsAlreadyImported(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->addImports(['RonasIT\Larabuilder\Tests\Support\FirstClass'])
            ->save();
    }

    public function testAddImportsWithDuplicatesAndEmptyValues(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'add_imports_to_class.php'),
        );

        new PHPFileBuilder($file)
            ->addImports([
                'RonasIT\Larabuilder\Tests\Support\FirstClass',
                '',
                'RonasIT\Larabuilder\Tests\Support\SecondClass',
                'RonasIT\Larabuilder\Tests\Support\ThirdClass',
                'RonasIT\Larabuilder\Tests\Support\SecondClass',
            ])
            ->save();
    }

    public function testAddImportsToFileWithoutNamespace(): void
    {
        $file = $this->generateOriginalStructurePath('empty_php_file.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'empty_php_file.php'),
        );

        new PHPFileBuilder($file)
            ->addImports(['RonasIT\Larabuilder\Tests\Support\FirstClass'])
            ->save();
    }

    public static function provideAddTraitsFiles(): array
    {
        return [
            [
                'fixture' => 'class.php',
            ],
            [
                'fixture' => 'trait.php',
            ],
            [
                'fixture' => 'enum.php',
            ],
        ];
    }

    #[DataProvider('provideAddTraitsFiles')]
    public function testAddTraits(string $fixture): void
    {
        $file = $this->generateOriginalStructurePath($fixture);

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, "add_traits_to_{$fixture}"),
        );

        new PHPFileBuilder($file)
            ->addTraits([
                'RonasIT\Support\Traits\FirstTrait',
                'RonasIT\Support\Traits\SecondTrait',
                'RonasIT\Support\Traits\ThirdTrait',
            ])
            ->save();
    }

    public function testAddTraitsWithoutChanges(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->addTraits([])
            ->addTraits(['RonasIT\Support\Traits\FirstTrait'])
            ->save();
    }

    public function testAddTraitsWithDoubleCalls(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'add_traits_to_class.php'),
        );

        new PHPFileBuilder($file)
            ->addTraits([
                'RonasIT\Support\Traits\FirstTrait',
                'RonasIT\Support\Traits\SecondTrait',
            ])
            ->addTraits([
                'RonasIT\Support\Traits\ThirdTrait',
            ])
            ->save();
    }

    public function testAddTraitsWithSameBasenameAsQualifiedTrait(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_qualified_trait.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'add_traits_to_class_with_qualified_trait.php'),
        );

        new PHPFileBuilder($file)
            ->addTraits(['New\FirstTrait'])
            ->save();
    }

    public function testAddTraitsWithDuplicatesAndEmptyValues(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'add_traits_to_class.php'),
        );

        new PHPFileBuilder($file)
            ->addTraits([
                'RonasIT\Support\Traits\FirstTrait',
                '',
                'RonasIT\Support\Traits\SecondTrait',
                'RonasIT\Support\Traits\ThirdTrait',
                'RonasIT\Support\Traits\SecondTrait',
            ])
            ->save();
    }

    public function testAddTraitsNotClassTraitEnum(): void
    {
        $file = $this->generateOriginalStructurePath('interface.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'AddTrait' operation may only be applied to: Class, Trait, Enum.");

        new PHPFileBuilder($file)
            ->addTraits([
                'RonasIT\Support\Traits\FirstTrait',
            ])
            ->save();
    }

    public function testInsertCodeToMethodToTheEndPosition(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_method_code_added.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('__construct', $this->getFixture('sample_code.php'))
            ->save();
    }

    public function testInsertCodeToMethodToTheStartPosition(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_method_code.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('__construct', '$this->name = $name;', InsertPositionEnum::Start)
            ->save();
    }

    public function testInsertCodeToTraitMethod(): void
    {
        $file = $this->generateOriginalStructurePath('trait.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'trait_with_method_code_added.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('method1', $this->getFixture('sample_code.php'), InsertPositionEnum::Start)
            ->save();
    }

    public function testInsertCodeToEnum(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'add_imports_to_enum_code_added.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('toArray', $this->getFixture('sample_code.php'), InsertPositionEnum::Start)
            ->save();
    }

    public function testInsertCodeToMethodNotExists(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(NodeNotExistException::class, "Method 'noMethod' does not exist.");

        new PHPFileBuilder($file)
            ->insertCodeToMethod('noMethod', $this->getFixture('sample_code.php'))
            ->save();
    }

    public function testInsertCodeToMethodEmptyString(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_properties_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('someMethod', '')
            ->save();
    }

    public function testInsertCodeToMethodInvalidCode(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(InvalidPHPCodeException::class, 'Cannot parse provided code: \'$this->name\'.');

        new PHPFileBuilder($file)
            ->insertCodeToMethod('someMethod', '$this->name')
            ->save();
    }

    public function testInsertCodeToMethodNotClassTraitEnum(): void
    {
        $file = $this->generateOriginalStructurePath('interface.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'InsertCodeToMethod' operation may only be applied to: Class, Trait, Enum.");

        new PHPFileBuilder($file)
            ->insertCodeToMethod('someMethod', '$this->name = $name;')
            ->save();
    }

    public function testInsertCodeToMethodWhenMethodNotExist(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_properties.php');

        $this->assertExceptionThrew(NodeNotExistException::class, "Method 'noMethod' does not exist.");

        new PHPFileBuilder($file)
            ->insertCodeToMethod('noMethod', '$this->name = $name;')
            ->save();
    }

    public static function provideInsertDuplicateCode(): array
    {
        return [
            [
                'code' => '$a=1; $b=2;',
            ],
            [
                'code' => '
                    if ( $a === $b ) {
                        return true;
                    }
                ',
            ],
            [
                'code' => '$user->save();',
            ],
            [
                'code' => '
                    // comment
                    $config = [
                        \'status\' => true,
                        \'version\' => 1,
                    ];
                ',
            ],
            [
                'code' => '$db->table(\'users\')->where(\'id\', 1)->first();',
            ],
            [
                'code' => 'Arr::map($arr, fn ($value) => str_replace(\'0\', \'1\', $value));',
            ],
        ];
    }

    #[DataProvider('provideInsertDuplicateCode')]
    public function testInsertDuplicateCodeToMethod(string $code): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->insertCodeToMethod('someMethod', $code)
            ->save();
    }

    public function testAddMethod(): void
    {
        $file = $this->generateOriginalStructurePath('class_empty.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_added_method.php'),
        );

        new PHPFileBuilder($file)
            ->addMethod(
                name: 'store',
                code: '
                    $user = User::find($id);

                    return response()->json($user);
                ',
                params: new MethodParamsList(
                    new MethodParamDTO(name: 'request', type: 'StoreUserRequest'),
                    new MethodParamDTO(name: 'count', type: 'int', isReference: true),
                    new MethodParamDTO(name: 'search', type: '?string', default: null),
                    new MethodParamDTO(name: 'limit', type: 'int', default: 10),
                    new MethodParamDTO(name: 'ids', type: 'int', isVariadic: true),
                ),
                returnType: 'JsonResponse',
            )
            ->addMethod(
                name: 'delete',
                code: '
                    $service->delete($id);

                    return response()->noContent();
                ',
                params: new MethodParamsList(
                    new MethodParamDTO(name: 'request', type: 'DeleteUserRequest'),
                    new MethodParamDTO(name: 'service', type: 'UserService'),
                    new MethodParamDTO(name: 'id', type: 'int'),
                ),
                returnType: 'Response',
            )
            ->addImports([
                'Symfony\Component\HttpFoundation\Response',
                'App\Http\Requests\StoreUserRequest',
                'App\Http\Requests\DeleteUserRequest',
                'App\Services\UserService',
            ])
            ->save();
    }

    public function testAddMethodAlreadyExists(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(NodeAlreadyExistsException::class, "Method 'someMethod' already exists.");

        new PHPFileBuilder($file)
            ->addMethod('someMethod', 'return;')
            ->save();
    }

    public function testAddStaticMethod(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_added_static_method.php'),
        );

        new PHPFileBuilder($file)
            ->addMethod(
                name: 'create',
                code: 'return new static();',
                returnType: 'static',
                isStatic: true,
            )
            ->save();
    }

    public function testAddProtectedMethod(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_added_protected_method.php'),
        );

        new PHPFileBuilder($file)
            ->addMethod(
                name: 'boot',
                code: 'parent::boot();',
                accessModifier: AccessModifierEnum::Protected,
            )
            ->save();
    }

    public function testAddMethodToEnum(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'enum_with_added_method.php'),
        );

        new PHPFileBuilder($file)
            ->addMethod(
                name: 'label',
                code: 'return $this->name;',
                returnType: 'string',
                isReturnsByRef: true,
            )
            ->save();
    }

    public function testAddMethodToTrait(): void
    {
        $file = $this->generateOriginalStructurePath('trait.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'trait_with_added_method.php'),
        );

        new PHPFileBuilder($file)
            ->addMethod(
                name: 'handle',
                code: 'return $this->process();',
                returnType: 'bool',
            )
            ->save();
    }

    public function testAddMethodNotClassTraitEnum(): void
    {
        $file = $this->generateOriginalStructurePath('interface.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'AddMethod' operation may only be applied to: Class, Trait, Enum.");

        new PHPFileBuilder($file)
            ->addMethod('store', 'return;')
            ->save();
    }

    public static function provideRemoveMethod(): array
    {
        return [
            [
                'structure' => 'class.php',
                'method' => 'someMethod',
                'result' => 'class_method_removed.php',
            ],
            [
                'structure' => 'class.php',
                'method' => 'save',
                'result' => 'class_unchanged.php',
            ],
            [
                'structure' => 'trait.php',
                'method' => 'method1',
                'result' => 'trait_method_removed.php',
            ],
            [
                'structure' => 'interface.php',
                'method' => 'someMethod',
                'result' => 'interface_method_removed.php',
            ],
            [
                'structure' => 'enum.php',
                'method' => 'toArray',
                'result' => 'enum_method_removed.php',
            ],
        ];
    }

    #[DataProvider('provideRemoveMethod')]
    public function testRemoveMethod(string $structure, string $method, string $result): void
    {
        $file = $this->generateOriginalStructurePath($structure);

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, $result),
        );

        new PHPFileBuilder($file)
            ->removeMethod($method)
            ->save();
    }

    public function testRemoveClassAttributeNotClass(): void
    {
        $file = $this->generateOriginalStructurePath('interface.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'RemoveClassAttribute' operation may only be applied to: Class.");

        new PHPFileBuilder($file)
            ->removeClassAttribute('someAttribute')
            ->save();
    }

    public function testRemoveClassAttribute(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_attributes.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_without_attributes.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('MyAttribute')
            ->removeClassAttribute('AnotherAttribute')
            ->save();
    }

    public function testRemoveClassAttributeKeepsSameAttributeOnMembers(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_same_attribute_on_members.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_same_attribute_on_members_class_attribute_removed.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('MyAttribute')
            ->save();
    }

    public function testRemoveClassAttributeFromGroupedAttributes(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_grouped_attributes.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_grouped_attributes_one_removed.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('MyAttribute')
            ->save();
    }

    public function testRemoveClassAttributeMultipleSameNameAttributes(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_multiple_same_attributes.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_without_attributes.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('MyAttribute')
            ->save();
    }

    public function testRemoveClassAttributeNoMatchingAttribute(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_attributes.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_attributes_unchanged.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('NonExistentAttribute')
            ->save();
    }

    public function testRemoveClassAttributeByFullyQualifiedName(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_qualified_attributes.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_without_attributes.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('App\MyAttribute')
            ->save();
    }

    public function testRemoveClassAttributeFromAnonymousClass(): void
    {
        $file = $this->generateOriginalStructurePath('class_with_anonymous_class_attribute.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'anonymous_class_without_attribute.php'),
        );

        new PHPFileBuilder($file)
            ->removeClassAttribute('MyAttribute')
            ->save();
    }

    public function testAddReturnedArrayItem(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_return_array_item_added.php'),
        );

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('casts', 'datetime', 'created_at')
            ->addReturnedArrayItem('casts', 'RoleEnum::class', 'role')
            ->addReturnedArrayItem('casts', 'array', 'settings')
            ->addReturnedArrayItem('casts', 'null', 'deleted_at')
            ->addReturnedArrayItem('casts', 'true', 'is_active')
            ->addReturnedArrayItem('casts', 'false', 'is_archived')
            ->addReturnedArrayItem('getAvailableRelations', 'logo')
            ->addReturnedArrayItem('viaQueues', 'QueueEnum::Database', 'MailChannel::class')
            ->addReturnedArrayItem('casts', "DataCollection::class . ':' . VideoLink::class", 'video_links')
            ->save();
    }

    public function testAddReturnedArrayItemUpdatesExistingKey(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'class_with_return_array_item_updated.php'),
        );

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('casts', 'encrypted', 'password')
            ->save();
    }

    public function testAddReturnedArrayItemInTrait(): void
    {
        $file = $this->generateOriginalStructurePath('trait.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'trait_with_return_array_item_added.php'),
        );

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('getUserData', "['admin', 'editor']", 'roles')
            ->save();
    }

    public function testAddReturnedArrayItemFormatting(): void
    {
        $file = $this->generateOriginalStructurePath('returned_array_formatting.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'returned_array_formatting_item_added.php'),
        );

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('getLeadingComment', "'second'")
            ->addReturnedArrayItem('getTrailingComment', "'third'")
            ->addReturnedArrayItem('getLastItemComment', "'third'")
            ->addReturnedArrayItem('getEmptyLongSyntax', "'first'")
            ->addReturnedArrayItem('getMultiline', "'second'")
            ->addReturnedArrayItem('getEmpty', "'first'")
            ->addReturnedArrayItem('getEmptyMultiline', "'first'")
            ->addReturnedArrayItem('getInlineGrowing', '3', 'third')
            ->addReturnedArrayItem('getCommentedGroups', "'nullable|string'", 'zip')
            ->addReturnedArrayItem('getNested', "['admin', 'editor']", 'roles')
            ->save();
    }

    public function testAddReturnedArrayItemInEnum(): void
    {
        $file = $this->generateOriginalStructurePath('enum.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'enum_with_return_array_item_added.php'),
        );

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('updatableStatuses', 'self::Second')
            ->save();
    }

    public function testAddArrayItemKeepsTrailingCommentOfLastItem(): void
    {
        $file = $this->generateOriginalStructurePath('array_trailing_comments.php');

        $this->mockNativeFunction(
            'RonasIT\Larabuilder\Builders',
            $this->callFilePutContent($file, 'array_trailing_comments_item_added.php'),
        );

        new PHPFileBuilder($file)
            ->addArrayPropertyItem('inline', 'second')
            ->addArrayPropertyItem('multiline', 'second')
            ->addArrayPropertyItem('multilineBlockComment', 'second')
            ->addArrayPropertyItem('commaAfterComment', 'second')
            ->removeArrayPropertyItem('removedAndAdded', ['first'])
            ->addArrayPropertyItem('removedAndAdded', 'third')
            ->addReturnedArrayItem('getInline', "'second'")
            ->addReturnedArrayItem('getUpdated', '2', 'first')
            ->addReturnedArrayItem('getUpdated', "'second'")
            ->addReturnedArrayItem('getMultiline', "'third'")
            ->addReturnedArrayItem('getMultilineWithoutTrailingComma', "'third'")
            ->save();
    }

    public function testAddReturnedArrayItemThrowsOnNonArrayReturn(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(UnexpectedReturnTypeException::class, "Method 'someMethod' return value has unexpected type. Expected 'array', actual 'true'.");

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('someMethod', 'value', 'key')
            ->save();
    }

    public function testAddReturnedArrayItemThrowsOnMultipleReturnStatements(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(MultipleReturnStatementsException::class, "Method 'getRelations' contains multiple return statements.");

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('getRelations', 'admin')
            ->save();
    }

    public function testAddReturnedArrayItemThrowsOnMethodNotFound(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(NodeNotExistException::class, "Method 'noMethod' does not exist.");

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('noMethod', 'value', 'key')
            ->save();
    }

    public function testAddReturnedArrayItemNotClassTraitEnum(): void
    {
        $file = $this->generateOriginalStructurePath('interface.php');

        $this->assertExceptionThrew(InvalidStructureTypeException::class, "'AddReturnedArrayItem' operation may only be applied to: Class, Trait, Enum.");

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('casts', 'datetime', 'created_at')
            ->save();
    }

    public function testAddReturnedArrayItemInvalidCode(): void
    {
        $file = $this->generateOriginalStructurePath('class.php');

        $this->assertExceptionThrew(InvalidPHPCodeException::class, 'Cannot parse provided code: \'??invalid\'.');

        new PHPFileBuilder($file)
            ->addReturnedArrayItem('someMethod', '??invalid')
            ->save();
    }
}
