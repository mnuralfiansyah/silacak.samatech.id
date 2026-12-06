<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = config('database.connections.mysql');
Illuminate\Support\Facades\DB::connection('mysql')->statement('CREATE DATABASE IF NOT EXISTS silacak_satuan_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$env = getenv();
foreach (['APP_ENV'=>'testing','CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','QUEUE_CONNECTION'=>'sync','MAIL_MAILER'=>'array','DB_CONNECTION'=>'mysql','DB_DATABASE'=>'silacak_satuan_testing','DB_HOST'=>$c['host'],'DB_PORT'=>$c['port'],'DB_USERNAME'=>$c['username'],'DB_PASSWORD'=>$c['password']] as $k=>$v) { $env[$k] = (string)$v; }
$args = [PHP_BINARY, 'artisan', 'test', '--no-ansi'];
if (isset($argv[1])) $args[] = '--filter='.$argv[1];
$process = proc_open($args, [STDIN, STDOUT, STDERR], $pipes, __DIR__, $env);
exit(proc_close($process));
