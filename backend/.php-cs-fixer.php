<?php

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__.'/app')
    ->in(__DIR__.'/resources/views') // Include Blade templates
    ->in(__DIR__.'/routes')
    ->in(__DIR__.'/tests');

$config = new PhpCsFixer\Config();
return $config->setRules([
    '@PSR2' => true,  // PSR-2 rules
    'array_syntax' => ['syntax' => 'short'],  // Use short array syntax
    'no_unused_imports' => true,  // Remove unused imports
    'ordered_imports' => true,  // Order imports alphabetically
    'trim_array_spaces' => true,  // Remove spaces inside array brackets
    'indentation_type' => true,  // Enforce correct indentation
])
->setFinder($finder);
    