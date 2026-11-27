<?php
require __DIR__.'/bootstrap.php';
if (is_file(CONFIG_FILE)) { http_response_code(403); exit('Family Manager is already installed. Delete install.php from the server.'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  try {
    $dbHost=post('db_host','localhost'); $dbName=post('db_name'); $dbUser=post('db_user'); $dbPass=(string)($_POST['db_pass']??'');
    $name=post('admin_name'); $email=strtolower(post('admin_email')); $password=(string)($_POST['admin_password']??'');
    if(!$dbName||!$dbUser||!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12) throw new RuntimeException('Complete every field. The admin password must be at least 12 characters.');
    $pdo=new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",$dbUser,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $sql=file_get_contents(__DIR__.'/schema.sql'); foreach(array_filter(array_map('trim',explode(';',$sql))) as $statement)$pdo->exec($statement);
    $q=$pdo->prepare('INSERT INTO users(name,email,password_hash,is_admin) VALUES(?,?,?,1)'); $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
    $q=$pdo->prepare('INSERT INTO family_members(name,colour,sort_order) VALUES(?,?,?)'); foreach([['John','#367bd3',0],['Louise','#c45a9e',1],['Alex','#42a36e',2],['Grace','#e9a63f',3]] as $m)$q->execute($m);
    $config=['db_host'=>$dbHost,'db_name'=>$dbName,'db_user'=>$dbUser,'db_pass'=>$dbPass,'cron_key'=>bin2hex(random_bytes(24))];
    $written=file_put_contents(CONFIG_FILE,"<?php\nreturn ".var_export($config,true).";\n",LOCK_EX); if(!$written)throw new RuntimeException('Could not write storage/config.php. Check folder permissions.');
    chmod(CONFIG_FILE,0600); header('Location: '.app_url('login?installed=1')); exit;
  } catch(Throwable $e) { $error=$e->getMessage(); }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install Family Manager</title><link rel="stylesheet" href="<?=app_url('assets/app.css')?>"></head><body class="auth-page"><main class="install-card"><div class="brand-badge">FM</div><h1>Install Family Manager</h1><p>Connect the database you created in cPanel and make your Dad/admin account.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post" class="form-grid"><h2>Database</h2><label>Database host<input name="db_host" value="localhost" required></label><label>Database name<input name="db_name" required></label><label>Database username<input name="db_user" required></label><label>Database password<input type="password" name="db_pass"></label><h2>Dad/admin account</h2><label>Your name<input name="admin_name" value="John" required></label><label>Your email<input type="email" name="admin_email" required></label><label>Password<input type="password" name="admin_password" minlength="12" required><small>At least 12 characters.</small></label><button class="primary" type="submit">Install Family Manager</button></form></main></body></html>
