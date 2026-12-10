<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;

/** One kind of problem. Checks only read the graph; they never change it. */
interface Check
{
    /** @return iterable<Problem> */
    public function run(GraphIndex $index): iterable;
}
