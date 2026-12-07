<?php

use Tiptap\Editor;

test('html without anything for the body is parsed as an empty document', function (string $html) {
    $result = (new Editor)
        ->setContent($html)
        ->getDocument();

    expect($result)->toEqual([
        'type' => 'doc',
        'content' => [],
    ]);
})->with([
    'an empty string' => [''],
    'only whitespace' => [" \n "],
    'only a comment' => ['<!-- nothing here -->'],
    'only a style element' => ['<style>p { color: red; }</style>'],
    'only a script element' => ['<script>var a = 1;</script>'],
    'only head elements' => ['<meta charset="utf-8"><link rel="stylesheet" href="style.css">'],
]);

test('head elements before content do not change how the content is parsed', function () {
    $result = (new Editor)
        ->setContent('<style>p { color: red; }</style><p>Example Text</p>')
        ->getDocument();

    expect($result)->toEqual([
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Example Text',
                    ],
                ],
            ],
        ],
    ]);
});
