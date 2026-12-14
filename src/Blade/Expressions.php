<?php

namespace Mapit\Blade;

use Mapit\Support\PhpParserFactory;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Expression;

/** Reads the PHP written inside a directive or an echo, without evaluating it. */
final class Expressions
{
    /** @return list<Expr> the arguments of `@directive(<code>)`; empty when it does not parse */
    public static function arguments(?string $code): array
    {
        if ($code === null || trim($code) === '') {
            return [];
        }
        $errors = new Collecting;
        $stmts = PhpParserFactory::parser()->parse("<?php f({$code});", $errors) ?? [];
        $call = ($stmts[0] ?? null) instanceof Expression ? $stmts[0]->expr : null;
        if ($errors->hasErrors() || ! $call instanceof Expr\FuncCall) {
            return [];
        }

        return array_map(static fn (Arg $arg): Expr => $arg->value, $call->getArgs());
    }

    /** The one expression in `code` (the inside of a `{{ }}`), or null when it does not parse as one. */
    public static function expression(string $code): ?Expr
    {
        if (trim($code) === '') {
            return null;
        }
        $errors = new Collecting;
        $stmts = PhpParserFactory::parser()->parse("<?php {$code};", $errors) ?? [];
        if ($errors->hasErrors() || count($stmts) !== 1 || ! $stmts[0] instanceof Expression) {
            return null;
        }

        return $stmts[0]->expr;
    }

    public static function string(?Expr $expr): ?string
    {
        return $expr instanceof String_ ? $expr->value : null;
    }

    /** The class of `X::class`, as written, without the leading backslash. */
    public static function className(?Expr $expr): ?string
    {
        return $expr instanceof Expr\ClassConstFetch
            && $expr->class instanceof Name
            && $expr->name instanceof Identifier
            && $expr->name->toLowerString() === 'class'
                ? ltrim($expr->class->toString(), '\\')
                : null;
    }
}
