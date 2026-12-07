<?php

namespace RonasIT\Larabuilder\Tests\Support\Visitors;

use PhpParser\NodeVisitorAbstract;
use RonasIT\Larabuilder\Contracts\NeedsParentNodeContract;

class NeedsParentVisitor extends NodeVisitorAbstract implements NeedsParentNodeContract
{
}
