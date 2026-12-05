<?php

namespace Tiptap\Tests\HTMLOutput\Mix;

use Tiptap\Editor;
use Tiptap\Extensions\StarterKit;
use Tiptap\Marks\Link;
use Tiptap\Marks\TextStyle;

test('multiple marks get rendered correctly', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Example Text',
                        'marks' => [
                            [
                                'type' => 'bold',
                            ],
                            [
                                'type' => 'italic',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $result = (new Editor)->setContent($document)->getHTML();
    expect($result)->toEqual('<p><strong><em>Example Text</em></strong></p>');
});


test('multiple marks get rendered correctly, with additional mark at the first node', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'text',
                'marks' => [
                    [
                        'type' => 'italic',
                    ],
                    [
                        'type' => 'bold',
                    ],
                ],
                'text' => 'lorem ',
            ],
            [
                'type' => 'text',
                'marks' => [
                    [
                        'type' => 'bold',
                    ],
                ],
                'text' => 'ipsum',
            ],
        ],
    ];
    $result = (new Editor)->setContent($document)->getHTML();

    expect($result)->toEqual('<em><strong>lorem </strong></em><strong>ipsum</strong>');
});


test('multiple marks get rendered correctly, with additional mark at the last node', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'text',
                'marks' => [
                    [
                        'type' => 'italic',
                    ],
                ],
                'text' => 'lorem ',
            ],
            [
                'type' => 'text',
                'marks' => [
                    [
                        'type' => 'italic',
                    ],
                    [
                        'type' => 'bold',
                    ],
                ],
                'text' => 'ipsum',
            ],
        ],
    ];
    $result = (new Editor)->setContent($document)->getHTML();

    expect($result)->toEqual('<em>lorem <strong>ipsum</strong></em>');
});


test('multiple marks get rendered correctly, when overlapping marks exist', function () {
    $document = [
        "type" => "doc",
        "content" => [
            [
                "type" => "paragraph",
                "content" => [
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "bold",
                            ],
                        ],
                        "text" => "lorem ",
                    ],
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "bold",
                            ],
                            [
                                "type" => "italic",
                            ],
                        ],
                        "text" => "ipsum",
                    ],
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "italic",
                            ],
                        ],
                        "text" => " dolor",
                    ],
                    [
                        "type" => "text",
                        "text" => " sit",
                    ],
                ],
            ],
        ],
    ];

    $result = (new Editor)
        ->setContent($document)
        ->getHTML();

    expect($result)->toEqual('<p><strong>lorem <em>ipsum</em></strong><em> dolor</em> sit</p>');
});


test('multiple marks get rendered correctly, when overlapping passage with multiple marks exist', function () {
    $document = [
        "type" => "doc",
        "content" => [
            [
                "type" => "paragraph",
                "content" => [
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "bold",
                            ],
                            [
                                "type" => "strike",
                            ],
                        ],
                        "text" => "lorem ",
                    ],
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "italic",
                            ],
                            [
                                "type" => "bold",
                            ],
                            [
                                "type" => "strike",
                            ],
                        ],
                        "text" => "ipsum",
                    ],
                    [
                        "type" => "text",
                        "marks" => [
                            [
                                "type" => "strike",
                            ],
                            [
                                "type" => "italic",
                            ],
                        ],
                        "text" => " dolor",
                    ],
                ],
            ],
        ],
    ];

    $result = (new Editor)
        ->setContent($document)
        ->getHTML();

    expect($result)->toEqual('<p><strong><s>lorem <em>ipsum</em></s></strong><s><em> dolor</em></s></p>');
});

test('renders duplicate mark types as nested elements', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Example',
                        'marks' => [
                            [
                                'type' => 'bold',
                            ],
                            [
                                'type' => 'textStyle',
                            ],
                            [
                                'type' => 'textStyle',
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => ' Text',
                    ],
                ],
            ],
        ],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
            new TextStyle,
        ],
    ]))
        ->setContent($document)
        ->getHTML();

    expect($result)->toEqual('<p><strong><span><span>Example</span></span></strong> Text</p>');
});

function renderParagraphWithMarks(array $nodes): string
{
    $content = array_map(fn ($node) => [
        'type' => 'text',
        'text' => $node[0],
        'marks' => array_map(
            fn ($mark) => is_array($mark) ? $mark : ['type' => $mark],
            $node[1],
        ),
    ], $nodes);

    return (new Editor([
        'extensions' => [new StarterKit, new Link],
    ]))->setContent([
        'type' => 'doc',
        'content' => [['type' => 'paragraph', 'content' => $content]],
    ])->getHTML();
}

test('renders overlapping marks', function (array $nodes, string $expected) {
    expect(renderParagraphWithMarks($nodes))->toEqual($expected);
})->with([
    'mark closes and reopens around another mark' => [
        [['a', ['bold']], ['b', ['italic']], ['c', ['bold']]],
        '<p><strong>a</strong><em>b</em><strong>c</strong></p>',
    ],
    'same marks in a different order stay open' => [
        [['a', ['bold', 'italic']], ['b', ['italic', 'bold']]],
        '<p><strong><em>ab</em></strong></p>',
    ],
    'three marks stacked over consecutive nodes' => [
        [['a', ['bold']], ['b', ['bold', 'italic']], ['c', ['bold', 'italic', 'strike']], ['d', ['italic']]],
        '<p><strong>a<em>b<s>c</s></em></strong><em>d</em></p>',
    ],
    'outer mark stays open while an inner mark comes and goes' => [
        [['a', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]],
         ['b', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']], 'bold']],
         ['c', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]]],
        '<p><a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev">a<strong>b</strong>c</a></p>',
    ],
    'continuing mark reopens before a new mark' => [
        [['a', ['bold', ['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]],
         ['b', ['italic', ['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]],
         ['c', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]]],
        '<p><strong><a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev">a</a></strong>'
            . '<a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev"><em>b</em>c</a></p>',
    ],
    'same mark with different attributes renders separate tags' => [
        [['a', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']]]],
         ['b', [['type' => 'link', 'attrs' => ['href' => 'https://example.com']]]]],
        '<p><a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev">a</a>'
            . '<a target="_blank" rel="noopener noreferrer nofollow" href="https://example.com">b</a></p>',
    ],
]);

test('renders duplicate marks across sibling nodes as nested elements', function (array $nodes, string $expected) {
    expect(renderParagraphWithMarks($nodes))->toEqual($expected);
})->with([
    'duplicate on both nodes' => [
        [['a', ['bold', 'bold']], ['b', ['bold', 'bold']]],
        '<p><strong><strong>ab</strong></strong></p>',
    ],
    'duplicate on the first node only' => [
        [['a', ['bold', 'bold']], ['b', ['bold']]],
        '<p><strong><strong>a</strong>b</strong></p>',
    ],
    'duplicate on the second node only' => [
        [['a', ['bold']], ['b', ['bold', 'bold']]],
        '<p><strong>a<strong>b</strong></strong></p>',
    ],
    'duplicate separated by another mark' => [
        [['a', ['bold', 'italic', 'bold']], ['b', ['bold']]],
        '<p><strong><em><strong>a</strong></em>b</strong></p>',
    ],
    'same type with different attributes (invalid in Tiptap)' => [
        [['a', [['type' => 'link', 'attrs' => ['href' => 'https://tiptap.dev']],
                ['type' => 'link', 'attrs' => ['href' => 'https://example.com']]]]],
        '<p><a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev">'
            . '<a target="_blank" rel="noopener noreferrer nofollow" href="https://example.com">a</a></a></p>',
    ],
]);
