<?php

use Mapit\Blade\BladeSource;

it('keeps escapes in labelCode, blanks everything else that is not markup, and keeps every offset', function () {
    $original = "<b>@@lang('ok')</b>{{-- @@lang('c') --}}<script>@@lang('s')</script><?php echo '@@x'; ?>\n@php \$a = '@@y'; @endphp\n<!-- @@lang('h') -->";
    $source = new BladeSource($original);

    expect(strlen($source->labelCode))->toBe(strlen($original))
        ->and(strlen($source->code))->toBe(strlen($original))
        ->and($source->labelCode)->toContain("<b>@@lang('ok')</b>")
        ->and($source->labelCode)->not->toContain("'c'")->not->toContain("'s'")->not->toContain("'h'")->not->toContain('@@x')->not->toContain('@@y')
        ->and($source->code)->not->toContain('@@lang')
        ->and(substr_count($source->labelCode, "\n"))->toBe(substr_count($original, "\n"));
});
