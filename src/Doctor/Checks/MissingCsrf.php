<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\NodeType;

/**
 * A Blade form that sends POST, PUT, PATCH or DELETE without `@csrf`, a `_token`
 * input or `csrf_field()` (BladeExtractor sets `meta.csrf: false`). Laravel answers
 * it with 419. Medium, not high: a script may add the token when it submits the form.
 */
final class MissingCsrf implements Check
{
    public const CODE = 'missing_csrf';

    public function run(GraphIndex $index): iterable
    {
        foreach ($index->nodes(NodeType::UiElement) as $element) {
            if (($element->meta['csrf'] ?? true) !== false) {
                continue;
            }

            yield new Problem(
                self::CODE, Severity::Medium,
                "Form \"{$element->label}\" sends no CSRF token: Laravel rejects it with 419 Page Expired.",
                $element->file, $element->line,
                'Add @csrf inside the <form>, unless a script adds the token before submitting it.',
                $element->id,
            );
        }
    }
}
