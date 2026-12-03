<?php

namespace RonasIT\Larabuilder;

use PhpParser\NodeTraverser as BaseNodeTraverser;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;
use RonasIT\Larabuilder\Visitors\ParentLinkingVisitor;

class NodeTraverser extends BaseNodeTraverser
{
    public function traverse(array $nodes): array
    {
        $visitors = $this->visitors;

        if (array_any($visitors, fn ($visitor) => $visitor instanceof NeedsParentNodeContract)) {
            // First in the list means last to enter (after CloningVisitor) and first to leave after the reverse below
            array_unshift($this->visitors, new ParentLinkingVisitor());
        }

        // Need to save the order of inserted items the same as the order of added visitors
        $this->visitors = array_reverse($this->visitors);

        try {
            return parent::traverse($nodes);
        } finally {
            $this->visitors = $visitors;
        }
    }
}
