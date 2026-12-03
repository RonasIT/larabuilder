<?php

namespace RonasIT\Larabuilder\Visitors;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Nop;

class RemoveClassAttribute extends AbstractNodeVisitor
{
    protected array $allowedParentNodesTypes = [
        Class_::class,
    ];

    protected string $attributeName;

    public function __construct(string $attributeName)
    {
        $this->attributeName = strtolower(class_basename($attributeName));
    }

    protected function modify(Node $node): Node
    {
        /** @var Class_ $node */
        $this->removeMatchingAttributes($node);

        return $node;
    }

    protected function removeMatchingAttributes(Class_ $node): void
    {
        foreach ($node->attrGroups as $key => $attrGroup) {
            if ($attrGroup instanceof Nop) {
                continue;
            }

            $attrGroup->attrs = array_filter($attrGroup->attrs, fn (Attribute $attr) => strtolower($attr->name->getLast()) !== $this->attributeName);

            if (empty($attrGroup->attrs)) {
                // Nop avoids leftover `#[]` and keeps original blank lines in a named class (full removal shifts token offsets in Printer),
                // but leaves a double space in `new  class`
                if ($node->isAnonymous()) {
                    unset($node->attrGroups[$key]);
                } else {
                    $node->attrGroups[$key] = new Nop();
                }
            }
        }
    }
}
