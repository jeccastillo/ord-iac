<?php
// Phase 2 walk database check (planning artifact, read by the 02-10 gate). Read-only.
// Run: php .planning/phases/02-browser-verification-and-polish/check-db.php
$fail = [];
$run = trim((string) @file_get_contents(__DIR__.'/evidence/run-id.txt'));
if ($run === '') { echo "evidence/run-id.txt missing\n"; exit(1); }
$walkTitle = "Phase 2 walk manuscript $run";
$walker = "walker-$run@external.test";
try {
    $db = new PDO('sqlite:'.__DIR__.'/../../../database/database.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $latest = function (string $title) use ($db) {
        $q = $db->prepare('select * from manuscripts where title = ? order by id desc limit 1');
        $q->execute([$title]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    };
    $want = [
        'Sample manuscript: submitted' => 'returned_for_formatting',   // F-16
        'Sample manuscript: under_desk_review' => 'desk_rejected',      // F-17
        'Sample manuscript: under_review' => 'accepted',                // F-18
        $walkTitle => 'revision_submitted',                             // F-04..F-15
    ];
    foreach ($want as $title => $status) {
        $m = $latest($title);
        if (!$m || $m['status'] !== $status) $fail[] = "$title: expected $status, got ".($m['status'] ?? 'no row');
    }
    $walk = $latest($walkTitle);
    if ($walk) {
        if (!array_key_exists('article_type', $walk) || $walk['article_type'] === null || $walk['article_type'] === '') $fail[] = 'walk manuscript has no article_type';
        $q = $db->prepare("select visibility from comments where submission_type = 'manuscript' and submission_id = ? order by id");
        $q->execute([$walk['id']]);
        $v = $q->fetchAll(PDO::FETCH_COLUMN);
        if (array_slice($v, 0, 4) !== ['everyone', 'reviewers', 'confidential', 'staff']) $fail[] = 'walk comments are not everyone,reviewers,confidential,staff in order: '.implode(',', $v);
    }
    $q = $db->prepare('select email_verified_at from users where email = ?');
    $q->execute([$walker]);
    if (!$q->fetchColumn()) $fail[] = "$walker is missing or not verified";  // F-19..F-21
} catch (Throwable $e) {
    $fail[] = 'db error: '.$e->getMessage();
}
if ($fail) { echo implode("\n", $fail)."\n"; exit(1); }
echo "db ok\n";
