<?php
// AI use: about 60% me, 40% Claude.
/** Shared <head> for printable documents (invoice, spec sheet). Expects $docTitle. */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($docTitle) ?></title>
  <link rel="icon" href="<?= e(url('images/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(url('css/print-doc.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/ai-banner.css')) ?>">
</head>
<body>
<?php require __DIR__ . '/ai_banner.php'; ?>
<div class="doc-bar">
  <a href="javascript:history.back()">← Back</a>
  <button type="button" onclick="window.print()">Download PDF / Print</button>
</div>
<p class="doc-hint">Choose <strong>Save as PDF</strong> as the printer to download a copy.</p>
