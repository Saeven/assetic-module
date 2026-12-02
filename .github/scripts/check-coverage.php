<?php

/**
 * Fails the build when line or method coverage in a Clover report drops below a threshold.
 *
 * Usage: php check-coverage.php <clover.xml> [minimum-percent=100]
 */

declare(strict_types=1);

$file    = $argv[1] ?? 'build/logs/clover.xml';
$minimum = (float) ($argv[2] ?? 100);

if (!is_file($file)) {
    fwrite(STDERR, "Clover report not found: {$file}\n");
    exit(1);
}

$xml = simplexml_load_file($file);
if (false === $xml || !isset($xml->project->metrics)) {
    fwrite(STDERR, "Could not read project metrics from {$file}\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$failed  = false;

foreach (['statements' => 'Lines', 'methods' => 'Methods'] as $attribute => $label) {
    $total   = (int) $metrics[$attribute];
    $covered = (int) $metrics['covered' . $attribute];
    $percent = 0 === $total ? 100.0 : $covered / $total * 100;

    printf("%-8s %6.2f%% (%d/%d), minimum %.2f%%\n", $label . ':', $percent, $covered, $total, $minimum);

    if ($percent < $minimum) {
        $failed = true;
    }
}

if ($failed) {
    // Point at the exact uncovered lines to make the failure actionable.
    foreach ($xml->xpath('//file') ?: [] as $fileNode) {
        $missing = [];
        foreach ($fileNode->line as $line) {
            if ('stmt' === (string) $line['type'] && 0 === (int) $line['count']) {
                $missing[] = (int) $line['num'];
            }
        }
        if ([] !== $missing) {
            $path = str_replace(getcwd() . DIRECTORY_SEPARATOR, '', (string) $fileNode['name']);
            printf("::error file=%s,line=%d::Uncovered lines: %s\n", $path, $missing[0], implode(', ', $missing));
        }
    }

    fwrite(STDERR, "Code coverage is below the required minimum.\n");
    exit(1);
}

echo "Code coverage requirement met.\n";
