<?php
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
$username=getenv('REDLAB_ADMIN_USERNAME') ?: '';
$email=getenv('REDLAB_ADMIN_EMAIL') ?: '';
$password=getenv('REDLAB_ADMIN_PASSWORD') ?: '';
if(strlen($username)<3 || strlen($username)>50 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10) {
    fwrite(STDERR,"Set REDLAB_ADMIN_USERNAME, REDLAB_ADMIN_EMAIL and REDLAB_ADMIN_PASSWORD (10+ characters).\n");exit(1);
}
try {
    getDBConnection()->prepare("INSERT INTO users (username,email,password,role) VALUES (?,?,?,'admin')")
        ->execute([$username,$email,password_hash($password,PASSWORD_DEFAULT)]);
    echo "Administrator created.\n";
} catch(Throwable $e) {fwrite(STDERR,"Could not create administrator. Check database and duplicate account details.\n");exit(1);}
