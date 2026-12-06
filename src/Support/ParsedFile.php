<?php

namespace AbdullahDheir\Mapit\Support;

use PhpParser\Error;
use PhpParser\Node\Stmt;

/**
 * Result of parsing one PHP file: the (possibly partial) AST and any syntax errors.
 */
final readonly class ParsedFile
{
    /**
     * @param  list<Stmt>  $stmts  names already resolved to fully qualified
     * @param  list<Error>  $errors
     */
    public function __construct(
        public array $stmts,
        public array $errors = [],
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
