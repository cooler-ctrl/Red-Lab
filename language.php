<?php
require_once __DIR__.'/config/constants.php';
$lang=($_GET['lang'] ?? '')==='en'?'en':'sq';
$return=$_GET['return'] ?? BASE_URL.'/';
if (!is_string($return) || preg_match('/[\x00-\x1f\x7f\\\\]/',rawurldecode($return))
    || !str_starts_with($return,BASE_URL.'/') || str_starts_with($return,'//')) $return=BASE_URL.'/';
setcookie('redlab_lang',$lang,['expires'=>time()+31536000,'path'=>BASE_URL.'/',
    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
header('Location: '.$return, true, 303);
exit;
