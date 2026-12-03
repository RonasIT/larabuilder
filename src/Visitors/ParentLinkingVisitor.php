<?php

namespace RonasIT\Larabuilder\Visitors;

use Illuminate\Support\Arr;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;
use RonasIT\Larabuilder\Enums\StatementAttributeEnum;

class ParentLinkingVisitor extends NodeVisitorAbstract
{
    /** @var Node[] */
    protected array $stack = [];

    public function beforeTraverse(array $nodes): null
    {
        $this->stack = [];

        return null;
    }

    // Must be the last visitor to enter a node (after CloningVisitor), so the parent is set on the new tree only
    public function enterNode(Node $node): null
    {
        $parent = end($this->stack);

        if ($parent !== false) {
            $node->setAttribute(StatementAttributeEnum::Parent->value, $parent);
        }

        $this->stack[] = $node;

        return null;
    }

    // Must be the first visitor to leave a node, so a node removed by another visitor is still popped
    public function leaveNode(Node $node): null
    {
        array_pop($this->stack);

        return null;
    }

    // Nodes created by visitors are not traversed, so their whole subtree is linked right away
    public static function linkChildren(Node $parent): void
    {
        foreach ($parent->getSubNodeNames() as $name) {
            foreach (Arr::wrap($parent->$name) as $child) {
                if ($child instanceof Node) {
                    $child->setAttribute(StatementAttributeEnum::Parent->value, $parent);

                    self::linkChildren($child);
                }
            }
        }
    }
}
