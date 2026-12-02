<?php

namespace RonasIT\Larabuilder\Tests\Support;

use App\MyAttribute;

class SomeClass
{
    public function someMethod()
    {
        return new #[MyAttribute] class {
        };
    }
}
