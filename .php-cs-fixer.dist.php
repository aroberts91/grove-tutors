<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

// Rule set copied from the user's own ~/projects/php-cs-fixer-config (see docs/decisions.md D16).
$finder = Finder::create()
    ->in(__DIR__)
    ->exclude([
        'var',
        'vendor',
        'node_modules',
        'public_html/build',
        'public_html/bundles',
    ])
    ->notPath('config/reference.php')
;

return (new Config())
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony'                      => true,
        '@Symfony:risky'                => true,
        'declare_strict_types'          => true,
        'phpdoc_to_comment'             => false,
        'concat_space'                  => ['spacing' => 'one'],
        'fopen_flags'                   => false,
        'ordered_imports'               => true,
        'protected_to_private'          => false,
        'binary_operator_spaces'        => [
            'operators' => [
                '=>' => 'align',
                '='  => 'align',
            ],
        ],
        'types_spaces'                  => [
            'space' => 'none',
        ],
        'yoda_style'                    => false,
        'phpdoc_annotation_without_dot' => false,
        'cast_spaces'                   => ['space' => 'none'],
        'no_superfluous_phpdoc_tags'    => ['allow_mixed' => true],
        'echo_tag_syntax'               => false,
        'global_namespace_import'       => [
            'import_constants' => false,
            'import_classes'   => false,
        ],
        'void_return'                   => true,
        'single_line_throw'             => false,
        'use_arrow_functions'           => true,
    ])
    ->setFinder($finder)
    ->setCacheFile(__DIR__ . '/var/.php-cs-fixer.cache')
;
