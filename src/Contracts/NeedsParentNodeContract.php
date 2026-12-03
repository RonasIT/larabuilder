<?php

namespace RonasIT\Larabuilder\Contracts;

/**
 * Marker for visitors that read the `parent` attribute of nodes.
 * NodeTraverser links parents only when at least one of its visitors implements it.
 */
interface NeedsParentNodeContract
{
}
