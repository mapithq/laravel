<?php

namespace AbdullahDheir\Mapit\Blade;

/** The text a person would use to name an element. */
final class LabelResolver
{
    private const TRANSLATION = '(?:__|trans)\(\s*([\'"])((?:(?!\1).)*)\1\s*\)';

    /** Visible text of the markup between an opening and a closing tag. */
    public function text(string $inner): string
    {
        $text = preg_replace('/\{\{\s*'.self::TRANSLATION.'\s*\}\}/s', '$2', $inner);
        $text = preg_replace('/@lang\(\s*([\'"])((?:(?!\1).)*)\1\s*\)/s', '$2', $text);
        // Tags, minding `>` inside quoted attribute values.
        $text = preg_replace('/<\/?[A-Za-z](?:[^<>"\']|"[^"]*"|\'[^\']*\')*>/s', ' ', $text);
        $text = preg_replace('/(?<!\w)@[A-Za-z]\w*(\s*\((?:[^()]|(?1))*\))?/', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  list<string>  $order  attribute names to try
     */
    public function attribute(array $attributes, array $order = ['aria-label', 'title', 'value', 'placeholder', 'alt', 'name']): ?string
    {
        foreach ($order as $name) {
            $value = $this->text($attributes[$name] ?? '');
            if ($value !== '') {
                return $value;
            }
            // `:title="__('Edit')"`
            if (preg_match('/^\s*'.self::TRANSLATION.'\s*$/s', $attributes[":{$name}"] ?? '', $m)) {
                return $m[2];
            }
        }

        return null;
    }
}
