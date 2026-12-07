<?php

namespace RonasIT\Larabuilder\Contracts;

/**
 * Marker for visitors that read the `parent` attribute of nodes.
 * NodeTraverser links parents only when at least one of its visitors implements it.
 * The `parent` attribute is available in `leaveNode()` only: it is still `null` in `enterNode()`.
 */
interface NeedsParentNodeContract
{
}
