<?php
function redlabAchievements(PDO $pdo,int $uid): array
{
    $count=static function($sql)use($pdo,$uid){$s=$pdo->prepare($sql);$s->execute([$uid]);return (int)$s->fetchColumn();};
    $lessons=$count('SELECT COUNT(*) FROM academy_lesson_progress WHERE user_id=?');
    $missions=$count("SELECT COUNT(*) FROM mission_progress WHERE user_id=? AND status='completed'");
    $quizzes=$count('SELECT COUNT(DISTINCT quiz_slug) FROM quiz_attempts WHERE user_id=? AND score*100>=total*70');
    $projects=$count('SELECT COUNT(*) FROM projects WHERE user_id=?');
    $xp=$lessons*50+$missions*100+$quizzes*75;
    $badges=[];
    if($lessons) $badges[]='Mësues në trajnim';
    if($missions) $badges[]='Analist i skenarëve';
    if($quizzes) $badges[]='Njohuri të verifikuara';
    if($projects) $badges[]='Ndërtues rrjeti';
    return compact('lessons','missions','quizzes','projects','xp','badges')+['level'=>1+(int)floor($xp/250)];
}
