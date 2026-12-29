<?php
declare(strict_types=1);

/**
 * Loads the BRIX AI knowledge folder into the knowledge base.
 *
 *   php bin/import-ai-data.php --folder=/path/to/brix-ai-data           list what would happen
 *   php bin/import-ai-data.php --folder=/path/to/brix-ai-data --apply   write it
 *
 * A document with the same title, or the same blog slug, is updated in place and
 * keeps its card fields, so running this again does not create duplicates.
 * 09-please-confirm.md, reviews, sources/, tools/ and knowledge.jsonl are left out.
 */

use App\Kb\KnowledgeBase;
use App\Kb\TextExtractor;

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}

$opts = getopt('', ['folder:', 'apply']);
$folder = rtrim(str_replace('\\', '/', (string) ($opts['folder'] ?? '')), '/');
if ($folder === '' || !is_file($folder . '/04-problems-and-solutions.md')) {
    exit("Pass --folder=<the folder that holds 04-problems-and-solutions.md>.\n");
}
$apply = isset($opts['apply']);

require dirname(__DIR__) . '/app/bootstrap.php';

// [path pattern, document type, title when the file has no front matter]
$sources = [
    ['01-onboarding.md', 'guide', 'Setting up BRIX apps in a Shopify store'],
    ['02-apps/*.md', 'product', null],
    ['03-plans.md', 'product', 'Plans and prices for every BRIX app'],
    ['04-problems-and-solutions.md', 'faq', 'BRIX problems and solutions'],
    ['05-case-studies/*.md', 'case_study', null],
    ['06-blogs/*.md', 'guide', null],
    ['07-policies-and-support.md', 'other', 'BRIX company, support and policies'],
];

$slug = static fn (?string $url): string => basename(rtrim((string) parse_url((string) $url, PHP_URL_PATH), '/'));

$existing = db_all('SELECT id, title, public_url, is_active FROM kb_documents');
$seen = [];
$added = $updated = 0;

foreach ($sources as [$pattern, $type, $fixedTitle]) {
    foreach (glob($folder . '/' . $pattern) ?: [] as $file) {
        $raw = str_replace("\r\n", "\n", (string) file_get_contents($file));
        $raw = (string) preg_replace('/\A\xEF\xBB\xBF/', '', $raw);

        $url = null;
        $title = $fixedTitle;
        if (preg_match('/\A---\n(.*?)\n---\n/s', $raw, $m)) {
            if (preg_match('/^title:\s*"?(.*?)"?\s*$/m', $m[1], $t)) {
                $title = $t[1];
            }
            if (preg_match('/^source:\s*"?(https:\/\/[^"\s]+)/m', $m[1], $u)) {
                $url = $u[1];
            }
        } elseif ($type === 'product' && preg_match('/^Sources?: (https:\/\/[^,\s]+)/m', $raw, $u)) {
            $url = $u[1];
        }
        if ($title === null) {
            $title = preg_match('/^# (.+)$/m', $raw, $h) ? trim($h[1]) : basename($file, '.md');
        }
        // The problems file opens with notes for editors, which are not for merchants.
        if ($type === 'faq' && ($start = strpos($raw, "\n## ")) !== false) {
            $raw = substr($raw, $start + 1);
        }
        $text = TextExtractor::markdown($raw);

        $match = null;
        foreach ($existing as $doc) {
            $sameTitle = mb_strtolower(trim($doc['title'])) === mb_strtolower(trim($title));
            $sameSlug = $url !== null && in_array($type, ['guide', 'case_study'], true) && $slug($doc['public_url']) === $slug($url);
            if ($sameTitle || $sameSlug) {
                $match = $doc;
                break;
            }
        }

        echo ($match ? 'update' : 'add   ') . "  $type  $title\n";
        if ($match) {
            $seen[(int) $match['id']] = true;
            $updated++;
        } else {
            $added++;
        }
        if (!$apply) {
            continue;
        }

        if ($match) {
            $text = TextExtractor::normalize($text);
            db_update('kb_documents', [
                'content'    => $text,
                'public_url' => $match['public_url'] ?: $url,
                'updated_at' => now(),
            ], 'id = ?', [(int) $match['id']]);
            KnowledgeBase::index((int) $match['id']);
        } else {
            KnowledgeBase::create(['title' => mb_substr($title, 0, 255), 'doc_type' => $type, 'public_url' => $url], $text);
        }
    }
}

echo "\n" . ($apply ? 'Done' : 'Dry run, nothing written') . ": $added to add, $updated to update.\n";

$others = array_filter($existing, static fn (array $doc): bool => $doc['is_active'] && !isset($seen[(int) $doc['id']]));
if ($others) {
    echo "\nAlready in the knowledge base and not in this folder. Check them for old facts in Admin > Knowledge base:\n";
    foreach ($others as $doc) {
        echo "  - {$doc['title']}\n";
    }
}
