<?php

namespace Mapit\Resolve;

use Mapit\Graph\Graph;
use Mapit\Graph\Node;
use Mapit\Graph\NodeType;
use Mapit\Support\PluralForm;
use Mapit\Support\Translations;

/**
 * Makes the label of a `ui_element` something a person can read. A label that is one translation
 * call (`$t('a.b')`, `__('a.b')`, `trans('a.b')`, `@lang('a.b')`) or a bare key shows the text the
 * app's language files give it, and the key moves to `meta.label_key`. A label that is code the
 * extractor could not evaluate (`{{ $label }}`, `a?.b format(x)`) is named by its kind and place,
 * with the source kept in `meta.label_expr`. Anything else, and a key with no text, is left alone.
 */
final class LabelTranslator
{
    private const MAX = 80;

    private const CALL = '/^(?:\$t|\$tc|t|tc|__|trans|trans_choice|\$trans|@lang|Lang::get|lang)\(\s*([\'"`])(.+?)\1\s*(?:,.*)?\)$/s';

    private const INLINE = '/(?:\\$t|\\$tc|t|__|trans)\\(\\s*([\'"])([^\'"`$]+?)\\1\\s*\\)/';

    private const KEY = '/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)+$/';

    private const CODE = '/[{}$]|\?\.|&&|\|\||\w\(|\)\s*$/';

    /** A new graph: adding a node under an id the graph has keeps the first label, so labels cannot be changed in place. */
    public function apply(Graph $graph, Translations $translations): Graph
    {
        $out = new Graph;
        foreach ($graph->nodes() as $node) {
            if ($node->type !== NodeType::UiElement) {
                $out->addNode($node);

                continue;
            }
            if (isset($node->meta['label_call'])) {
                $out->addNode($this->called($node, $translations));

                continue;
            }
            // Text Blade prints as written (`@@lang('k')`): it is not a call, and not code.
            if (($node->meta['label_literal'] ?? false) === true) {
                $out->addNode($node);

                continue;
            }
            $key = $this->key($node->label);
            $text = $key === null ? null : $translations->find($key);
            $joined = $this->several($node->label, $translations);
            if ($joined !== null) {
                $out->addNode($this->replace($node, $this->short($joined[0]), ['label_key' => $joined[1]]));
            } elseif ($text !== null) {
                $out->addNode($this->replace($node, $this->short($text), ['label_key' => $key]));
            } elseif (($key === null || str_contains($key, '${')) && preg_match(self::CODE, $node->label) === 1) {
                $out->addNode($this->replace($node, $this->placed($node), ['label_expr' => $node->label]));
            } else {
                $out->addNode($node);
            }
        }
        foreach ($graph->edges() as $edge) {
            $out->addEdge($edge);
        }

        return $out;
    }

    /**
     * A Blade label that is one translation call (or a ternary of two): its label is the key as written. The key
     * is looked up where Laravel looks (`Translations::findInLaravel()`), a JSON key as well as a dotted one; a
     * client's locale file is not used, because Laravel does not read it. A key with no text stays as written, which
     * is what Laravel prints; a dotted one is flagged `label_key_missing`. A translation echoed without escaping
     * (`{!! !!}`, `@lang`) is HTML, so a label shows its text: tags removed, entities decoded.
     */
    private function called(Node $node, Translations $translations): Node
    {
        $keys = ($node->meta['label_variants'] ?? false) === true ? array_map(strval(...), (array) ($node->meta['label_keys'] ?? [])) : [$node->label];
        $count = is_int($node->meta['label_count'] ?? null) ? $node->meta['label_count'] : null;
        $html = ($node->meta['label_html'] ?? false) === true;
        $texts = [];
        $found = false;
        $missing = false;
        foreach ($keys as $key) {
            $hit = $translations->findInLaravel($key);
            if ($hit === null) {
                $missing = $missing || preg_match(self::KEY, $key) === 1;
                $texts[] = $key;

                continue;
            }
            [$text, $locale] = $hit;
            if (($node->meta['label_plural'] ?? false) === true) {
                $text = PluralForm::withCount(PluralForm::choose($text, $count, $locale), $count);
            }
            $found = true;
            $texts[] = $html ? html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5) : $text;
        }
        $extra = array_filter(['label_key' => $found ? implode(' / ', $keys) : null, 'label_key_missing' => $missing ?: null]);

        return $extra === [] ? $node : $this->replace($node, $this->short(implode(' / ', $texts)), $extra);
    }

    private function key(string $label): ?string
    {
        $label = trim((string) preg_replace('/^\{\{\s*(.*?)\s*\}\}$/s', '$1', trim($label)));
        if (preg_match(self::CALL, $label, $m) === 1) {
            return $m[2];
        }

        return preg_match(self::KEY, $label) === 1 ? $label : null;
    }

    /**
     * `$t('a') $t('b')`: every call found gives its text, and the keys are kept joined by a space.
     *
     * @return array{0: string, 1: string}|null
     */
    private function several(string $label, Translations $translations): ?array
    {
        $count = preg_match_all(self::INLINE, $label, $calls);
        if ($count < 2 || trim((string) preg_replace(self::INLINE, '', $label)) !== '') {
            return null;
        }
        $texts = array_map($translations->find(...), $calls[2]);
        if (in_array(null, $texts, true)) {
            return null;
        }

        return [implode(' ', $texts), implode(' ', $calls[2])];
    }

    private function short(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_strlen($text) > self::MAX ? mb_substr($text, 0, self::MAX - 1).'…' : $text;
    }

    private function placed(Node $node): string
    {
        $kind = $node->meta['kind'] ?? 'element';
        $where = $node->file === null ? '' : ' · '.basename($node->file).($node->line === null ? '' : ":{$node->line}");

        return "{$kind} (text built in code){$where}";
    }

    /** @param  array<string, mixed>  $extra */
    private function replace(Node $node, string $label, array $extra): Node
    {
        return new Node($node->id, $node->type, $label, $node->file, $node->line, [...$node->meta, ...$extra], $node->confidence, $node->evidence);
    }
}
