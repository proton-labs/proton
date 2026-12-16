#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * @param list<string> $args
 */
function runGit(array $args): void
{
    $process = proc_open(['git', ...$args], [STDIN, STDOUT, STDERR], $pipes);

    if (!is_resource($process)) {
        fwrite(STDERR, "Failed to start git process.\n");
        exit(1);
    }

    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        fwrite(STDERR, sprintf("Command failed (exit code %d): git %s\n", $exitCode, implode(' ', $args)));
        exit($exitCode);
    }
}

$version = $argv[1] ?? null;

if ($version === null || !preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $version)) {
    fwrite(STDERR, "Usage: composer release -- <version> (e.g. 2.1.0)\n");
    exit(1);
}

$statusOutput = [];
$statusCode = 0;
exec('git status --porcelain', $statusOutput, $statusCode);

if ($statusCode !== 0 || $statusOutput !== []) {
    fwrite(STDERR, "Working tree and staging area must be clean before creating a release.\n");
    exit(1);
}

$tag = 'v' . $version;
$existingTag = trim((string) shell_exec(sprintf('git tag -l %s', escapeshellarg($tag))));

if ($existingTag !== '') {
    fwrite(STDERR, sprintf("Tag %s already exists.\n", $tag));
    exit(1);
}

$lastTag = trim((string) shell_exec('git describe --tags --abbrev=0 2>/dev/null'));
$range = $lastTag !== '' ? sprintf('%s..HEAD', escapeshellarg($lastTag)) : 'HEAD';
$rawLog = trim((string) shell_exec(sprintf('git log %s --pretty=format:"%%h|%%s"', $range)));

if ($rawLog === '') {
    fwrite(STDERR, "No commits found since last tag.\n");
    exit(1);
}

$breaking = [];
$features = [];
$fixes = [];

foreach (explode("\n", $rawLog) as $line) {
    [$hash, $subject] = explode('|', $line, 2);

    if (preg_match('/^([a-z]+)(?:\(([^)]+)\))?!:\s*(.+)$/', $subject, $m)) {
        $scope = $m[2] !== '' ? "**{$m[2]}**: " : '';
        $breaking[] = "- {$scope}{$m[3]} ({$hash})";
    } elseif (preg_match('/^feat(?:\(([^)]+)\))?:\s*(.+)$/', $subject, $m)) {
        $scope = $m[1] !== '' ? "**{$m[1]}**: " : '';
        $features[] = "- {$scope}{$m[2]} ({$hash})";
    } elseif (preg_match('/^fix(?:\(([^)]+)\))?:\s*(.+)$/', $subject, $m)) {
        $scope = $m[1] !== '' ? "**{$m[1]}**: " : '';
        $fixes[] = "- {$scope}{$m[2]} ({$hash})";
    }
}

$date = date('Y-m-d');
$section = "## [{$version}] - {$date}\n\n";

if ($breaking !== []) {
    $section .= "### Breaking Changes\n\n" . implode("\n", array_reverse($breaking)) . "\n\n";
}
if ($features !== []) {
    $section .= "### Features\n\n" . implode("\n", array_reverse($features)) . "\n\n";
}
if ($fixes !== []) {
    $section .= "### Bug Fixes\n\n" . implode("\n", array_reverse($fixes)) . "\n\n";
}
if ($breaking === [] && $features === [] && $fixes === []) {
    $section .= "### Maintenance\n\n- Internal improvements and chores.\n\n";
}

$changelogFile = 'CHANGELOG.md';
$existing = file_exists($changelogFile)
    ? (string) file_get_contents($changelogFile)
    : "# Changelog\n\nAll notable changes to this project will be documented in this file.\n\n";

$marker = "## [";
$pos = strpos($existing, $marker);

$updated = $pos !== false
    ? substr($existing, 0, $pos) . $section . substr($existing, $pos)
    : rtrim($existing) . "\n\n" . $section;

file_put_contents($changelogFile, $updated);

runGit(['add', 'CHANGELOG.md']);
runGit(['commit', '--only', 'CHANGELOG.md', '-m', "chore(release): {$tag}"]);
runGit(['tag', '-a', $tag, '-m', "Release {$tag}"]);

fwrite(STDOUT, sprintf("\n✅ Release %s created! Push with: git push --follow-tags\n", $tag));
