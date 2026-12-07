<?php

namespace RonasIT\Larabuilder\Tests\Support\Traits;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use RonasIT\Larabuilder\Enums\StatementAttributeEnum;
use RonasIT\Larabuilder\NodeTraverser;

trait NodeTraverserTestTrait
{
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

    protected function getAllNodes(array $tree): array
    {
        return (new NodeFinder())->find($tree, fn () => true);
    }

    protected function countNodesWithParent(array $tree): int
    {
        return count(array_filter(
            $this->getAllNodes($tree),
            fn (Node $node) => $node->getAttribute(StatementAttributeEnum::Parent->value) !== null,
        ));
    }
}
