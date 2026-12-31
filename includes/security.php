<?php
function redlabCsrfToken(): string
{
    if (empty($_SESSION['redlab_learning_csrf'])) {
        $_SESSION['redlab_learning_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['redlab_learning_csrf'];
}
function redlabValidCsrfToken($submitted): bool
{
    return is_string($submitted) && !empty($_SESSION['redlab_learning_csrf'])
        && hash_equals($_SESSION['redlab_learning_csrf'], $submitted);
}
function redlabRequireCsrf($token): void
{
    if (!redlabValidCsrfToken($token)) {
        http_response_code(400);
        exit('Sesioni i formularit skadoi. Rifresko faqen dhe provo përsëri.');
    }
}
