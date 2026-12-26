<?php

use Tiptap\Editor;

test('multiple marks are rendered correctly', function () {
    $html = '<p><strong><em>Example Text</em></strong></p>';

    $result = (new Editor)->setContent($html)->getDocument();

    expect($result)->toEqual([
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
    ]);
});

test('nested tags of the same mark add the mark once', function () {
    $html = '<p><strong>One <b>Two</b> Three</strong> Four</p>';

    $document = (new Editor)->setContent($html)->getDocument();

    expect($document['content'][0]['content'])->toEqual([
        ['type' => 'text', 'text' => 'One ', 'marks' => [['type' => 'bold']]],
        ['type' => 'text', 'text' => 'Two', 'marks' => [['type' => 'bold']]],
        ['type' => 'text', 'text' => ' Three', 'marks' => [['type' => 'bold']]],
        ['type' => 'text', 'text' => ' Four'],
    ]);
});
