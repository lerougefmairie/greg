<?php
if (PHP_SAPI !== 'cli')
    exit;
if (function_exists('random_bytes'))
    $octets = random_bytes(20);
else
{
    $octets = openssl_random_pseudo_bytes(20, $fort);
    if (!$fort || strlen($octets) !== 20)
        exit(1);
}
$mot = bin2hex($octets);
$empreinte = password_hash($mot, PASSWORD_BCRYPT);
if (!$empreinte)
    exit(1);
echo $mot, PHP_EOL;
echo "define('GREG_API_ADMIN_HASH', '", $empreinte, "');", PHP_EOL;