<?php

namespace Mapit\Doctor\Checks;

use Mapit\Doctor\GraphIndex;
use Mapit\Doctor\Problem;

/** One kind of problem. Checks only read the graph; they never change it. */
interface Check
{
    /** @return iterable<Problem> */
    public function run(GraphIndex $index): iterable;
}
