<?php

namespace AbdullahDheir\Mapit\Support;

use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;

/**
 * The one php-parser setup every extractor shares, so they all see the same AST:
 * names are fully qualified (`use` imports and the current namespace applied) and
 * class-likes carry `namespacedName`. The name as written stays available in the
 * `originalName` attribute.
 *
 * Parsing never throws. A file with syntax errors yields the errors plus whatever
 * the parser could recover, because one broken file must not abort a scan.
 */
final class PhpParserFactory
{
    private static ?Parser $parser = null;

    public static function parser(): Parser
    {
        return self::$parser ??= (new ParserFactory)->createForNewestSupportedVersion();
    }

    public static function parse(string $code): ParsedFile
    {
        $errors = new Collecting;
        $stmts = self::parser()->parse($code, $errors) ?? [];

        // A resolver holds per-file state (namespace, imports), so each file gets its own traverser.
        $traverser = new NodeTraverser(new NameResolver(null, [
            'preserveOriginalNames' => true,
            'replaceNodes' => true,
        ]));

        return new ParsedFile($traverser->traverse($stmts), $errors->getErrors());
    }
}
