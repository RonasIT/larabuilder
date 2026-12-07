<?php

namespace RonasIT\Larabuilder\Tests\Support\Traits;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;
use RonasIT\Larabuilder\Enums\StatementAttributeEnum;
use RonasIT\Larabuilder\NodeTraverser;

trait NodeTraverserTestTrait
{
    protected function makeVisitor(): NodeVisitorAbstract
    {
        return new class extends NodeVisitorAbstract
        {
        };
    }

    protected function makeVisitorWithContract(): NodeVisitorAbstract
    {
        return new class extends NodeVisitorAbstract implements NeedsParentNodeContract
        {
        };
    }

    protected function makeMethodRemovingVisitor(string $methodName): NodeVisitorAbstract
    {
        return new class($methodName) extends NodeVisitorAbstract implements NeedsParentNodeContract
        {
            public function __construct(
                protected string $methodName,
            ) {
            }

            public function leaveNode(Node $node): ?int
            {
                return ($node instanceof Node\Stmt\ClassMethod && $node->name->name === $this->methodName)
                    ? NodeTraverser::REMOVE_NODE
                    : null;
            }
        };
    }

    protected function makeTraverser(NodeVisitorAbstract $visitor): NodeTraverser
    {
        $traverser = new NodeTraverser();

        $traverser->addVisitor($visitor);
        $traverser->addVisitor(new CloningVisitor());

        return $traverser;
    }

    protected function parse(string $code): array
    {
        return (new ParserFactory())->createForHostVersion()->parse($code);
    }

    protected function findNodes(array $tree): array
    {
        return (new NodeFinder())->find($tree, fn () => true);
    }

    protected function countNodesWithParent(array $tree): int
    {
        return count(array_filter(
            $this->findNodes($tree),
            fn (Node $node) => $node->getAttribute(StatementAttributeEnum::Parent->value) !== null,
        ));
    }
}
