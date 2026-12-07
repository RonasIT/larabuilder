<?php

namespace RonasIT\Larabuilder\Tests;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;
use RonasIT\Larabuilder\Enums\StatementAttributeEnum;
use RonasIT\Larabuilder\NodeTraverser;

class NodeTraverserTest extends TestCase
{
    protected const string CODE = '<?php class Foo { public function bar(): int { return 1; } public function baz(): int { return 2; } }';

    public function testParentsAreNotLinkedWithoutContract(): void
    {
        $oldTree = $this->parse();
        $newTree = $this->traverse($oldTree, new class extends NodeVisitorAbstract
        {
        });

        $this->assertSame(0, $this->countNodesWithParent($oldTree));
        $this->assertSame(0, $this->countNodesWithParent($newTree));
    }

    public function testParentsAreLinkedInNewTreeOnly(): void
    {
        $oldTree = $this->parse();
        $newTree = $this->traverse($oldTree, $this->makeVisitorWithContract());

        $newNodes = $this->findNodes($newTree);

        // every node except the root statement has a parent, and it belongs to the new tree
        $this->assertSame(0, $this->countNodesWithParent($oldTree));
        $this->assertSame(count($newNodes) - 1, $this->countNodesWithParent($newTree));

        foreach ($newNodes as $node) {
            $parent = $node->getAttribute(StatementAttributeEnum::Parent->value);

            if ($parent !== null) {
                $this->assertContains($parent, $newNodes);
            }
        }
    }

    public function testParentsAreLinkedAfterRemovingNodeByAnotherVisitor(): void
    {
        $removeMethod = new class extends NodeVisitorAbstract implements NeedsParentNodeContract
        {
            public function leaveNode(Node $node): ?int
            {
                return ($node instanceof Node\Stmt\ClassMethod && $node->name->name === 'bar') ? NodeTraverser::REMOVE_NODE : null;
            }
        };

        $newTree = $this->traverse($this->parse(), $removeMethod);

        $classNode = $newTree[0];

        $this->assertCount(1, $classNode->stmts);
        $this->assertNull($classNode->getAttribute(StatementAttributeEnum::Parent->value));
        $this->assertSame($classNode, $classNode->name->getAttribute(StatementAttributeEnum::Parent->value));
        $this->assertSame($classNode, $classNode->stmts[0]->getAttribute(StatementAttributeEnum::Parent->value));
    }

    public function testTraverseKeepsVisitors(): void
    {
        $traverser = new NodeTraverser();

        $traverser->addVisitor($this->makeVisitorWithContract());
        $traverser->addVisitor(new CloningVisitor());

        $traverser->traverse($this->parse());

        $oldTree = $this->parse();
        $newTree = $traverser->traverse($oldTree);

        $this->assertSame(0, $this->countNodesWithParent($oldTree));
        $this->assertSame(count($this->findNodes($newTree)) - 1, $this->countNodesWithParent($newTree));
    }

    protected function makeVisitorWithContract(): NodeVisitorAbstract
    {
        return new class extends NodeVisitorAbstract implements NeedsParentNodeContract
        {
        };
    }

    protected function parse(): array
    {
        return (new ParserFactory())->createForHostVersion()->parse(self::CODE);
    }

    protected function traverse(array $tree, NodeVisitorAbstract $visitor): array
    {
        $traverser = new NodeTraverser();

        $traverser->addVisitor($visitor);
        $traverser->addVisitor(new CloningVisitor());

        return $traverser->traverse($tree);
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
