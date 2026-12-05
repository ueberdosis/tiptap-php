<?php

namespace Tiptap\Tests\HTMLOutput;

use Tiptap\Editor;
use Tiptap\Extensions\StarterKit;
use Tiptap\Marks\Link;

test('node content is string gets rendered correctly', function () {
    $document = [
        'type' => 'doc',
        'content' => 'test',
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toBeEmpty();
});

test('node content is empty array gets rendered correctly 1', function () {
    $document = [
        'type' => 'doc',
        'content' => [],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toBeEmpty();
});

test('node content is empty array gets rendered correctly 2', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [], [],
        ],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toBeEmpty();
});

test('node content contains empty array gets rendered correctly 3', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [],
            'test',
            [],
            '',
            [],
            [
                'type' => 'codeBlock',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Example Text',
                    ],
                ],
            ],
            [],
            [],
            [],
            '',
        ],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toEqual('<pre><code>Example Text</code></pre>');
});

test('node content contains empty array empty mark gets rendered correctly', function () {
    $document = [
        'type' => 'doc',
        'content' => [
            [],
            'test',
            [],
            '',
            [],
            [
                'type' => 'text',
                'text' => 'Example Link',
                'marks' => [
                    [],
                    '',
                    'test',
                    [
                        'type' => 'link',
                        'attrs' => [
                            'href' => 'https://tiptap.dev',
                        ],
                    ],
                ],
            ],
            [],
            [],
            [],
            '',
        ],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
            new Link,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toEqual('<a target="_blank" rel="noopener noreferrer nofollow" href="https://tiptap.dev">Example Link</a>');
});

test('duplicated mark inherited from a sibling does not crash the serializer', function () {
    // The second text node lists bold twice and continues the first node's bold.
    // Tiptap's schema rejects a node with the same mark twice, so this input is
    // invalid. It renders nested, as Tiptap JS does for the same JSON.
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'a',
                        'marks' => [
                            ['type' => 'bold'],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => 'b',
                        'marks' => [
                            ['type' => 'bold'],
                            ['type' => 'bold'],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $result = (new Editor([
        'extensions' => [
            new StarterKit,
        ],
    ]))->setContent($document)->getHTML();

    expect($result)->toEqual('<p><strong>a<strong>b</strong></strong></p>');
});
