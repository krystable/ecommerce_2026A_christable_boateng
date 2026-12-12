<?php
// AI use: written with Claude's help; the figures are my own.
/**
 * AI declaration banner, shown at the top of every page (Task 1.4).
 * Figures and notes come from core/ai_declaration.php.
 */
$aiDecl = ai_declaration_for_current_page();
?>
<details class="ai-banner" data-ai-banner>
  <summary>
    <span class="ai-banner__label">AI declaration</span>
    <span class="ai-banner__figures">
      This page: <strong><?= (int) $aiDecl['me'] ?>% by me</strong> (Christable Boateng Abena)
      &middot; <strong><?= (int) $aiDecl['ai'] ?>% AI-assisted</strong> (Claude)
    </span>
    <span class="ai-banner__more">Details</span>
  </summary>
  <div class="ai-banner__body">
    <div>
      <h2>AI-assisted parts</h2>
      <p><?= e($aiDecl['ai_parts']) ?></p>
    </div>
    <div>
      <h2>My contribution</h2>
      <p><?= e($aiDecl['my_parts']) ?></p>
    </div>
    <div>
      <h2>Implications</h2>
      <p><?= e(AI_IMPLICATIONS) ?></p>
      <p class="ai-banner__overall">Whole project: <?= AI_OVERALL_ME ?>% by me, <?= AI_OVERALL_AI ?>% AI-assisted.</p>
    </div>
  </div>
</details>
