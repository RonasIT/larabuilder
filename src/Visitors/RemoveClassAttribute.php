<?php

namespace RonasIT\Larabuilder\Visitors;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\NodeVisitor;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;
use RonasIT\Larabuilder\Contracts\RemoveNodeContract;
use RonasIT\Larabuilder\Enums\StatementAttributeEnum;

class RemoveClassAttribute extends AbstractNodeVisitor implements NeedsParentNodeContract, RemoveNodeContract
{
    protected array $allowedParentNodesTypes = [
        Class_::class,
    ];

    protected string $attributeName;

    public function __construct(string $attributeName)
    {
        $this->attributeName = strtolower(class_basename($attributeName));
    }

    public function leaveNode(Node $node): Node|int
    {
        if ($node instanceof AttributeGroup && empty($node->attrs)) {
            $class = $this->getParentClass($node);

            if (!is_null($class)) {
                // Nop keeps original blank lines in a named class (full removal shifts token offsets in Printer),
                // but leaves a double space in `new  class`
                return ($class->isAnonymous()) ? NodeVisitor::REMOVE_NODE : new Nop();
            }
        }

        return parent::leaveNode($node);
    }

    public function shouldRemoveNode(Node $node): bool
    {
        return $node instanceof Attribute
            && strtolower($node->name->getLast()) === $this->attributeName
            && $this->isClassAttribute($node);
    }

    protected function isClassAttribute(Attribute $attribute): bool
    {
        $group = $attribute->getAttribute(StatementAttributeEnum::Parent->value);

        return !is_null($this->getParentClass($group));
    }

    protected function getParentClass(?AttributeGroup $group): ?Class_
    {
        $parent = $group?->getAttribute(StatementAttributeEnum::Parent->value);

        return ($parent instanceof Class_) ? $parent : null;
    }
}
