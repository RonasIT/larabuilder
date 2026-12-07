<?php

namespace RonasIT\Larabuilder\Tests\Support;

use App\MyAttribute;

#[MyAttribute]
class SomeClass
{
    #[MyAttribute]
    public int $property = 1;

    #[MyAttribute]
    public function someMethod(#[MyAttribute] int $param)
    {
    }
}
