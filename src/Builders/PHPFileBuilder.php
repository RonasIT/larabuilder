<?php

namespace RonasIT\Larabuilder\Builders;

use PhpParser\Error;
use PhpParser\NodeTraverser as BaseNodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;
use RonasIT\Larabuilder\DTO\MethodParamsList;
use RonasIT\Larabuilder\Enums\AccessModifierEnum;
use RonasIT\Larabuilder\Enums\InsertPositionEnum;
use RonasIT\Larabuilder\Exceptions\InvalidPHPFileException;
use RonasIT\Larabuilder\NodeTraverser;
use RonasIT\Larabuilder\Printer;
use RonasIT\Larabuilder\Visitors\AddImport;
use RonasIT\Larabuilder\Visitors\AddTrait;
use RonasIT\Larabuilder\Visitors\MethodVisitors\AddMethod;
use RonasIT\Larabuilder\Visitors\MethodVisitors\AddReturnedArrayItem;
use RonasIT\Larabuilder\Visitors\MethodVisitors\InsertCodeToMethod;
use RonasIT\Larabuilder\Visitors\MethodVisitors\RemoveMethod;
use RonasIT\Larabuilder\Visitors\PropertyVisitors\AddArrayPropertyItem;
use RonasIT\Larabuilder\Visitors\PropertyVisitors\RemoveArrayPropertyItem;
use RonasIT\Larabuilder\Visitors\PropertyVisitors\SetProperty;
use RonasIT\Larabuilder\Visitors\RemoveClassAttribute;

class PHPFileBuilder
{
    protected array $syntaxTree;
    protected array $oldTokens;
    protected NodeTraverser $traverser;

    public function __construct(
        protected string $filePath,
    ) {
        $parser = new ParserFactory()->createForHostVersion();

        $code = file_get_contents($this->filePath);

        try {
            $this->syntaxTree = $parser->parse($code);
        } catch (Error) {
            throw new InvalidPHPFileException($this->filePath);
        }

        $this->oldTokens = $parser->getTokens();

        $this->traverser = new NodeTraverser();
    }

    public function setProperty(string $name, mixed $value, AccessModifierEnum $accessModifier = AccessModifierEnum::Public): self
    {
        $this->traverser->addVisitor(new SetProperty($name, $value, $accessModifier));

        return $this;
    }

    public function addArrayPropertyItem(string $propertyName, mixed $value): self
    {
        $this->traverser->addVisitor(new AddArrayPropertyItem($propertyName, $value));

        return $this;
    }

    public function removeArrayPropertyItem(string $propertyName, array $values): self
    {
        $this->traverser->addVisitor(new RemoveArrayPropertyItem($propertyName, $values));

        return $this;
    }

    public function addImports(array $imports): self
    {
        foreach (array_filter($imports) as $import) {
            $this->traverser->addVisitor(new AddImport($import));
        }

        return $this;
    }

    public function addTraits(array $traits): self
    {
        foreach (array_filter($traits) as $trait) {
            $this->traverser->addVisitor(new AddTrait($trait));
        }

        $this->addImports($traits);

        return $this;
    }

    public function addMethod(
        string $name,
        string $code,
        MethodParamsList $params = new MethodParamsList(),
        ?string $returnType = null,
        AccessModifierEnum $accessModifier = AccessModifierEnum::Public,
        bool $isStatic = false,
        bool $isReturnsByRef = false,
    ): self {
        $this->traverser->addVisitor(new AddMethod($name, $code, $params, $returnType, $accessModifier, $isStatic, $isReturnsByRef));

        return $this;
    }

    public function addReturnedArrayItem(string $methodName, string $value, ?string $key = null): self
    {
        $this->traverser->addVisitor(new AddReturnedArrayItem($methodName, $value, $key));

        return $this;
    }

    public function insertCodeToMethod(string $methodName, string $code, InsertPositionEnum $position = InsertPositionEnum::End): self
    {
        $this->traverser->addVisitor(new InsertCodeToMethod($methodName, $code, $position));

        return $this;
    }

    public function removeMethod(string $methodName): self
    {
        $this->traverser->addVisitor(new RemoveMethod($methodName));

        return $this;
    }

    public function removeClassAttribute(string $attributeName): self
    {
        $this->traverser->addVisitor(new RemoveClassAttribute($attributeName));

        return $this;
    }

    public function save(): void
    {
        $this->traverser->addVisitor(new CloningVisitor());

        $oldSyntaxTree = $this->syntaxTree;
        $newSyntaxTree = $this->traverser->traverse($this->syntaxTree);

        // Nodes added by visitors are not traversed, so the Printer gets parents linked over the whole new tree
        new BaseNodeTraverser(new ParentConnectingVisitor())->traverse($newSyntaxTree);

        $fileContent = new Printer()->printFormatPreserving($newSyntaxTree, $oldSyntaxTree, $this->oldTokens);

        file_put_contents($this->filePath, $fileContent);
    }
}
