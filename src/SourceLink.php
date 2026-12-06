<?php

declare(strict_types=1);

namespace Ray\ObjectGrapher;

use Ray\ObjectGrapher\Exception\InvalidSourceLink;
use ReflectionClass;

use function array_map;
use function class_exists;
use function explode;
use function implode;
use function interface_exists;
use function realpath;
use function rtrim;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

use const DIRECTORY_SEPARATOR;

/**
 * Builds the DOT attributes that link a node to its source file.
 * Classes outside the root directory or under its vendor/ get no link.
 */
final class SourceLink
{
    private string $sourceUrl;
    private string $rootDir = '';

    public function __construct(string $sourceUrl, string $rootDir)
    {
        $this->sourceUrl = rtrim(str_replace(['\\', '"'], ['%5C', '%22'], $sourceUrl), '/');
        if ($this->sourceUrl === '' && $rootDir === '') {
            return;
        }

        $realRootDir = realpath($rootDir);
        if ($this->sourceUrl === '' || $rootDir === '' || $realRootDir === false) {
            throw new InvalidSourceLink(sprintf('Both sourceUrl and an existing rootDir are required: sourceUrl="%s" rootDir="%s"', $sourceUrl, $rootDir));
        }

        $this->rootDir = rtrim($this->normalize($realRootDir), '/') . '/';
    }

    public function __invoke(string $class): string
    {
        $path = $this->relativePath($class);
        if ($path === '') {
            return '';
        }

        $url = $this->sourceUrl . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));

        // Graphviz unescapes tooltip twice (DOT string, then escString where \N, \L... expand), so one "\" needs four.
        return sprintf(', URL="%s", target="_blank", tooltip="%s"', $url, str_replace('\\', '\\\\\\\\', $class));
    }

    private function relativePath(string $class): string
    {
        if ($this->sourceUrl === '' || ! (class_exists($class) || interface_exists($class))) {
            return '';
        }

        $file = (new ReflectionClass($class))->getFileName();
        $realFile = $file === false ? false : realpath($file);
        if ($realFile === false) {
            return '';
        }

        $path = $this->normalize($realFile);
        if (! str_starts_with($path, $this->rootDir) || str_starts_with($path, $this->rootDir . 'vendor/')) {
            return '';
        }

        return substr($path, strlen($this->rootDir));
    }

    private function normalize(string $path): string
    {
        return DIRECTORY_SEPARATOR === '\\' ? str_replace('\\', '/', $path) : $path;
    }
}
