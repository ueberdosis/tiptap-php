<?php

namespace Tiptap\Core;

use DOMDocument;
use stdClass;
use Tiptap\Utils\HTML;

class DOMSerializer
{
    protected $document;

    protected $schema;

    public function __construct($schema)
    {
        $this->schema = $schema;
    }

    /**
     * Renders a list of sibling nodes, wrapping runs of them in their shared
     * mark tags. Open tags carry over to the next sibling from the outside in,
     * as long as it asks for them. The first open tag it does not ask for is
     * closed, along with every tag inside it. Closed tags it does ask for are
     * opened again before any new tag, so they stay on the outside.
     */
    private function renderChildren($nodes): string
    {
        $html = [];
        // mark tags wrapping the nodes rendered so far, outermost first
        $openMarks = [];

        foreach ($nodes as $node) {
            // marks this node asks for that no open tag covers yet
            $missing = $this->renderableMarks($node);
            $kept = 0;

            // keep open tags from the outside in, up to the first one the node does not ask for
            foreach ($openMarks as $openMark) {
                $key = $this->findMarkKey($openMark, $missing);

                if ($key === null) {
                    break;
                }

                // one open tag covers one entry, so a mark listed twice needs two tags
                unset($missing[$key]);
                $kept++;
            }

            $marksToClose = array_splice($openMarks, $kept);
            $html[] = $this->closeMarks($marksToClose);

            // closed tags the node still asks for, in the order they were open
            $marksToReopen = [];

            foreach ($marksToClose as $closedMark) {
                $key = $this->findMarkKey($closedMark, $missing);

                if ($key !== null) {
                    $marksToReopen[] = $missing[$key];
                    unset($missing[$key]);
                }
            }

            foreach (array_merge($marksToReopen, $missing) as [$extension, $mark]) {
                $html[] = $this->renderOpeningTag($extension, $mark);
                $openMarks[] = [$extension, $mark];
            }

            $html[] = $this->renderNode($node);
        }

        $html[] = $this->closeMarks($openMarks);

        return join($html);
    }

    /**
     * The node's marks paired with the schema extension that renders each, in
     * document order. Marks with no extension in the schema are dropped.
     *
     * @return list<array{mixed, mixed}> pairs of extension and mark
     */
    private function renderableMarks($node): array
    {
        $markTags = [];

        foreach ($node->marks ?? [] as $mark) {
            foreach ($this->schema->marks as $extension) {
                if ($this->isMarkOrNode($mark, $extension)) {
                    $markTags[] = [$extension, $mark];
                }
            }
        }

        return $markTags;
    }

    /**
     * Key of the first entry in $markTags equal to $markTag, or null.
     */
    private function findMarkKey(array $markTag, array $markTags): ?int
    {
        [$extension, $mark] = $markTag;

        foreach ($markTags as $key => [$otherExtension, $otherMark]) {
            if ($extension === $otherExtension && $mark == $otherMark) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Closing tags for $markTags, innermost first.
     */
    private function closeMarks(array $markTags): string
    {
        $html = [];

        foreach (array_reverse($markTags) as [$extension, $mark]) {
            $html[] = $this->renderClosingTag($extension->renderHTML($mark));
        }

        return join($html);
    }

    /**
     * Renders a single node and its children. Does not render the node's own
     * marks — see renderChildren().
     */
    private function renderNode($node): string
    {
        $html = [];

        foreach ($this->schema->nodes as $extension) {
            if (! $this->isMarkOrNode($node, $extension)) {
                continue;
            }

            $html[] = $this->renderOpeningTag($extension, $node);

            break;
        }

        // ["content" => …]
        $lastKey = array_key_last($html);
        $lastElement = $html[$lastKey] ?? null;
        if (! is_null($lastKey) && isset($lastElement['content'])) {
            $html[$lastKey] = $lastElement['content'];
        }
        // child nodes
        elseif (isset($node->content)) {
            $html[] = $this->renderChildren($node->content);
        }
        // renderText($node)
        elseif (isset($extension) && method_exists($extension, 'renderText')) {
            $html[] = $extension->renderText($node);
        }
        // text
        elseif (isset($node->text)) {
            $html[] = htmlspecialchars($node->text, ENT_QUOTES, 'UTF-8');
        }

        foreach ($this->schema->nodes as $extension) {
            if (! $this->isMarkOrNode($node, $extension)) {
                continue;
            }

            $html[] = $this->renderClosingTag($extension->renderHTML($node));
        }

        return join($html);
    }

    private function isMarkOrNode($markOrNode, $renderClass): bool
    {
        return isset($markOrNode->type) && $markOrNode->type === $renderClass::$name;
    }

    private function renderOpeningTag($extension, $nodeOrMark, $renderHTML = false)
    {
        /**
         * public function addAttributes()
         * {
         *     return [
         *        'color' => [
         *            'renderHTML' => function ($attributes) {
         *                $color = $attributes->color ?? null;
         *
         *                if (! \Tiptap\Utils\InlineStyle::isValidCSSStyleValue($color)) {
         *                    return null;
         *                }
         *
         *                return [
         *                    'style' => "color: {$color}",
         *                ];
         *            }
         *        ],
         *    ];
         * }
         */
        $HTMLAttributes = [];

        foreach ($this->schema->getAttributeConfigurations($extension) as $attribute => $configuration) {
            // 'rendered' => false
            if (isset($configuration['rendered']) && $configuration['rendered'] === false) {
                continue;
            }

            // 'default' => 'foobar'
            if (! isset($nodeOrMark->attrs->{$attribute}) && isset($configuration['default'])) {
                if (! isset($nodeOrMark->attrs)) {
                    $nodeOrMark->attrs = new stdClass;
                }

                $nodeOrMark->attrs->{$attribute} = $configuration['default'];
            }

            // 'renderHTML' => fn($attributes) …
            if (isset($configuration['renderHTML'])) {
                $value = $configuration['renderHTML']($nodeOrMark->attrs ?? new stdClass);
            } else {
                $value = [
                    $attribute => $nodeOrMark->attrs->{$attribute} ?? null,
                ];
            }

            if ($value !== null) {
                $HTMLAttributes = HTML::mergeAttributes($HTMLAttributes, $value);
            }
        }

        // Remove empty attributes
        $HTMLAttributes = array_filter($HTMLAttributes, fn ($HTMLAttribute) => $HTMLAttribute !== null);

        if ($renderHTML === false) {
            $renderHTML = $extension->renderHTML($nodeOrMark, $HTMLAttributes);
        }

        // ["content" => …]
        if (isset($renderHTML['content'])) {
            return $renderHTML;
        }

        // null
        if (is_null($renderHTML)) {
            return '';
        }

        // ['table', ['tbody', 0]]
        // ['table', ['class' => 'foobar'], ['tbody', 0]]
        if (is_array($renderHTML)) {
            $html = [];

            foreach ($renderHTML as $index => $renderInstruction) {
                // ['div', …]
                if (is_string($renderInstruction)) {
                    if (is_integer($index) && $nextTag = $renderHTML[$index + 1] ?? null) {
                        // ['table', ['class' => 'custom-class']]
                        if (! in_array(0, $nextTag, true)) {
                            if (is_array($nextTag) && $this->isAnAttributeArray($nextTag)) {
                                $attributes = HTML::renderAttributes($nextTag);
                            } else {
                                $attributes = '';
                            }

                            // <a href="#">
                            $html[] = "<{$renderInstruction}{$attributes}>";
                        } else {
                            $html[] = "<{$renderInstruction}>";
                        }
                    } else {
                        $html[] = "<{$renderInstruction}>";
                    }

                    // ['div', 'span']
                    if (isset($nextTag) && is_array($nextTag) && ! in_array(0, $nextTag, true)) {
                        if (! $this->isAnAttributeArray($nextTag)) {
                            $html[] = $this->renderOpeningTag($extension, $nodeOrMark, $nextTag);
                            $html[] = $this->renderClosingTag($nextTag);
                        }
                    }

                    // ['div', ?, 'span']
                    if (is_integer($index) && $nextTag = $renderHTML[$index + 2] ?? null) {
                        if (! in_array(0, $nextTag, true)) {
                            if (! $this->isAnAttributeArray($nextTag)) {
                                $html[] = $this->renderOpeningTag($extension, $nodeOrMark, $nextTag);
                                $html[] = $this->renderClosingTag($nextTag);
                            }
                        }
                    }

                    continue;
                }
                // ['tbody', 0]
                elseif (is_array($renderInstruction) && in_array(0, $renderInstruction, true)) {
                    $html[] = $this->renderOpeningTag($extension, $nodeOrMark, $renderInstruction);
                }
                // ['class' => 'foobar']
                elseif (is_array($renderInstruction)) {
                    continue;
                }
            }

            return join($html);
        }

        throw new \Exception('[renderOpeningTag] Failed to use renderHTML: ' . json_encode($renderHTML));
    }

    private function isAnAttributeArray($items): bool
    {
        if (! is_array($items)) {
            return false;
        }

        $keys = array_keys($items);

        return $keys !== array_keys($keys);
    }

    private function isSelfClosing($tag): bool
    {
        $dom = new DOMDocument('1.0', 'utf-8');
        $element = $dom->createElement($tag, 'test');
        $dom->appendChild($element);
        $rendered = $dom->saveHTML();

        return substr_count($rendered, $tag) === 1;
    }

    /**
     * @return null|string
     */
    private function renderClosingTag($renderHTML)
    {
        // null
        if (is_null($renderHTML)) {
            return '';
        }

        // ["content" => …]
        if (isset($renderHTML['content'])) {
            return;
        }

        // ['table', ['tbody']]
        if (is_array($renderHTML)) {
            $html = [];

            foreach (array_reverse($renderHTML) as $renderInstruction) {
                // 'div'
                if (is_string($renderInstruction)) {
                    if ($this->isSelfClosing($renderInstruction)) {
                        return null;
                    }

                    $html[] = "</{$renderInstruction}>";
                }
                // ['div', 0]
                elseif (is_array($renderInstruction) && in_array(0, $renderInstruction, true)) {
                    $html[] = $this->renderClosingTag($renderInstruction);
                }
            }

            return join($html);
        }

        throw new \Exception('[renderClosingTag] Failed to use renderHTML: ' . json_encode($renderHTML));
    }

    public function process(array $value): string
    {
        // transform document to object
        $this->document = json_decode(json_encode($value));

        $content = is_array($this->document->content) ? $this->document->content : [];

        return $this->renderChildren($content);
    }
}
