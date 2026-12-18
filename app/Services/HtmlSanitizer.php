<?php
namespace App\Services;
use DOMDocument;
use DOMElement;
use DOMNode;
class HtmlSanitizer {
    private const TAGS = ['p','br','strong','em','ul','ol','li','a','h2','h3','blockquote'];
    public function clean(string $html): string {
        $dom = new DOMDocument('1.0','UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($previous);
        $root = $dom->getElementsByTagName('div')->item(0);
        $this->cleanChildren($root);
        $output=''; foreach ($root->childNodes as $child) $output .= $dom->saveHTML($child);
        return $output;
    }
    private function cleanChildren(DOMNode $node): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!$child instanceof DOMElement) { if ($child->nodeType !== XML_TEXT_NODE) $node->removeChild($child); continue; }
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script','style','iframe','object','svg','math'], true)) { $node->removeChild($child); continue; }
            $this->cleanChildren($child);
            if (!in_array($tag, self::TAGS, true)) { while ($child->firstChild) $node->insertBefore($child->firstChild,$child); $node->removeChild($child); continue; }
            $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
            while ($child->attributes->length) $child->removeAttributeNode($child->attributes->item(0));
            if ($tag === 'a' && preg_match('~^(https?://|mailto:)[^\x00-\x20\x7f]*$~iD', $href)) $child->setAttribute('href',$href);
        }
    }
}
