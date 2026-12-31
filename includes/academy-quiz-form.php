<form method="post" action="<?= htmlspecialchars($quizUrl) ?>" class="academy-quiz-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(redlabCsrfToken()) ?>">
    <input type="hidden" name="nonce" value="<?= htmlspecialchars($nonce) ?>">
    <?php foreach ($questions as $i => $question): ?>
        <fieldset class="quiz-question-card module-panel">
            <legend><strong><?= $i + 1 ?>. <?= htmlspecialchars($question['question']) ?></strong></legend>
            <?php foreach ($question['options'] as $key => $option): ?>
                <label class="quiz-option"><input type="radio" name="answers[<?= $i ?>]" value="<?= htmlspecialchars((string) $key) ?>" required> <?= htmlspecialchars($option) ?></label>
            <?php endforeach; ?>
        </fieldset>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Dorëzo kuizin</button>
</form>
