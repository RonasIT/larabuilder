<?php

namespace RonasIT\Larabuilder\Tests\Support\Visitors;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;

class RemoveMethodVisitor extends NodeVisitorAbstract implements NeedsParentNodeContract
{
    public function __construct(
        protected string $methodName,
    ) {
    }

    public function leaveNode(Node $node): ?int
    {
        return ($node instanceof ClassMethod && $node->name->name === $this->methodName)
            ? NodeVisitor::REMOVE_NODE
            : null;
    }
}
