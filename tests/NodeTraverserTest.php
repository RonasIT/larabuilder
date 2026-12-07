<?php

namespace RonasIT\Larabuilder\Tests;

use RonasIT\Larabuilder\Enums\StatementAttributeEnum;
use RonasIT\Larabuilder\Tests\Support\Traits\NodeTraverserTestTrait;
use RonasIT\Larabuilder\Tests\Support\Visitors\EmptyVisitor;
use RonasIT\Larabuilder\Tests\Support\Visitors\NeedsParentVisitor;
use RonasIT\Larabuilder\Tests\Support\Visitors\RemoveMethodVisitor;

class NodeTraverserTest extends TestCase
{
    use NodeTraverserTestTrait;

    protected const string CODE = '<?php class Foo { public function bar(): int { return 1; } public function baz(): int { return 2; } }';

    public function testParentsAreNotLinkedWithoutContract(): void
    {
        $oldTree = $this->parse(self::CODE);
        $newTree = $this->makeTraverser(new EmptyVisitor())->traverse($oldTree);

        $this->assertSame(0, $this->countNodesWithParent($oldTree));
        $this->assertSame(0, $this->countNodesWithParent($newTree));
    }

    public function testParentsAreLinkedInNewTreeOnly(): void
    {
        $oldTree = $this->parse(self::CODE);
        $newTree = $this->makeTraverser(new NeedsParentVisitor())->traverse($oldTree);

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
        $newTree = $this->makeTraverser(new RemoveMethodVisitor('bar'))->traverse($this->parse(self::CODE));

        $classNode = $newTree[0];

        $this->assertCount(1, $classNode->stmts);
        $this->assertNull($classNode->getAttribute(StatementAttributeEnum::Parent->value));
        $this->assertSame($classNode, $classNode->name->getAttribute(StatementAttributeEnum::Parent->value));
        $this->assertSame($classNode, $classNode->stmts[0]->getAttribute(StatementAttributeEnum::Parent->value));
    }

    public function testTraverseKeepsVisitors(): void
    {
        $traverser = $this->makeTraverser(new NeedsParentVisitor());

        $traverser->traverse($this->parse(self::CODE));

        $oldTree = $this->parse(self::CODE);
        $newTree = $traverser->traverse($oldTree);

        $this->assertSame(0, $this->countNodesWithParent($oldTree));
        $this->assertSame(count($this->findNodes($newTree)) - 1, $this->countNodesWithParent($newTree));
    }
}
