<?php
require_once __DIR__.'/bootstrap.php';

function nav_items(): array { return ['planner'=>['Planner','calendar-days'],'shopping'=>['Shopping','basket'],'recipes'=>['Recipes','chef-hat'],'birthdays'=>['Birthdays','cake'],'timetable'=>['Timetable','clock'],'contacts'=>['Emergency','phone'],'wishlist'=>['Wish lists','heart']]; }
function ensure_contact_access_features(): void { $pdo=db();$columns=$pdo->query('SHOW COLUMNS FROM emergency_contacts')->fetchAll(PDO::FETCH_COLUMN);if(!in_array('phone_unlock',$columns,true))$pdo->exec('ALTER TABLE emergency_contacts ADD COLUMN phone_unlock TEXT NULL AFTER notes');if(!in_array('computer_unlock',$columns,true))$pdo->exec('ALTER TABLE emergency_contacts ADD COLUMN computer_unlock TEXT NULL AFTER phone_unlock'); }
function ensure_recipe_features(): void { db()->exec("CREATE TABLE IF NOT EXISTS recipes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(255) NOT NULL,source_url TEXT NULL,image_url TEXT NULL,description TEXT NULL,prep_time VARCHAR(60) NULL,cook_time VARCHAR(60) NULL,total_time VARCHAR(60) NULL,servings VARCHAR(100) NULL,ingredients LONGTEXT NOT NULL,instructions LONGTEXT NOT NULL,tags VARCHAR(500) NULL,created_by INT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_recipe_title(title),CONSTRAINT fk_recipe_user FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); }
function recipe_text(mixed $value): string { if(is_string($value))return trim(preg_replace('/\s+/u',' ',strip_tags(html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8')))??'');if(is_array($value)){foreach(['text','name'] as $key)if(isset($value[$key]))return recipe_text($value[$key]);}return ''; }
function recipe_instructions(mixed $value): array { $lines=[];if(is_string($value)){$parts=preg_split('/(?:\r?\n)+/',$value)?:[];foreach($parts as $part)if(($text=recipe_text($part))!=='')$lines[]=$text;}elseif(is_array($value)){foreach($value as $item){if(is_array($item)&&isset($item['itemListElement']))$lines=array_merge($lines,recipe_instructions($item['itemListElement']));elseif(($text=recipe_text($item))!=='')$lines[]=$text;}}return array_values(array_unique($lines)); }
function recipe_type(mixed $type): bool { foreach((array)$type as $item)if(strtolower((string)$item)==='recipe'||str_ends_with(strtolower((string)$item),'/recipe'))return true;return false; }
function find_recipe_node(mixed $node): ?array { if(!is_array($node))return null;if(recipe_type($node['@type']??null))return $node;if(isset($node['@graph'])&&is_array($node['@graph']))foreach($node['@graph'] as $child)if($found=find_recipe_node($child))return $found;if(array_is_list($node))foreach($node as $child)if($found=find_recipe_node($child))return $found;return null; }
function fetch_recipe(string $url): array {
  if(!function_exists('curl_init')||!safe_preview_url($url))throw new RuntimeException('That recipe address is not valid or cannot be accessed safely.');
  $current=$url;
  for($hop=0;$hop<4;$hop++){
    if(!safe_preview_url($current))throw new RuntimeException('The recipe website redirected to an unsafe address.');
    $body='';
    $ch=curl_init($current);
    curl_setopt_array($ch,[
      CURLOPT_RETURNTRANSFER=>false,
      CURLOPT_FOLLOWLOCATION=>false,
      CURLOPT_CONNECTTIMEOUT=>10,
      CURLOPT_TIMEOUT=>25,
      CURLOPT_HTTP_VERSION=>CURL_HTTP_VERSION_1_1,
      CURLOPT_ENCODING=>'',
      CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36',
      CURLOPT_HTTPHEADER=>['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8','Accept-Language: en-GB,en;q=0.9','Cache-Control: no-cache','Pragma: no-cache','Upgrade-Insecure-Requests: 1','Expect:'],
      CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>2500000)return 0;$body.=$chunk;return strlen($chunk);}
    ]);
    $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);$redirect=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL);curl_close($ch);
    if($status>=300&&$status<400&&$redirect!==''){$current=absolute_preview_url($redirect,$current);continue;}
    $looksHtml=stripos($body,'<html')!==false||stripos($body,'<!doctype html')!==false||stripos($body,'application/ld+json')!==false;
    if($status<200||$status>=300)throw new RuntimeException('The recipe website returned HTTP '.$status.'.');
    if(($ok===false&&$body==='')||(!$looksHtml&&!str_contains(strtolower($type),'html')))throw new RuntimeException('The recipe website returned data that was not a readable web page.');
    if(stripos($body,'request is being verified')!==false||stripos($body,'cf-chl-')!==false)throw new RuntimeException('The recipe website requires browser verification and has blocked the import.');
    preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is',$body,$matches);
    foreach($matches[1]??[] as $json){
      $data=json_decode(html_entity_decode(trim($json),ENT_QUOTES|ENT_HTML5,'UTF-8'),true);$recipe=find_recipe_node($data);if(!$recipe)continue;
      $image=$recipe['image']??'';if(is_array($image))$image=$image['url']??$image[0]??'';if(is_array($image))$image=$image['url']??'';
      $ingredients=array_values(array_filter(array_map('recipe_text',(array)($recipe['recipeIngredient']??[]))));$instructions=recipe_instructions($recipe['recipeInstructions']??[]);if(!$ingredients&&!$instructions)continue;
      return ['title'=>recipe_text($recipe['name']??'Imported recipe'),'source_url'=>$current,'image_url'=>safe_preview_url((string)$image)?(string)$image:'','description'=>recipe_text($recipe['description']??''),'prep_time'=>recipe_text($recipe['prepTime']??''),'cook_time'=>recipe_text($recipe['cookTime']??''),'total_time'=>recipe_text($recipe['totalTime']??''),'servings'=>recipe_text($recipe['recipeYield']??''),'ingredients'=>$ingredients,'instructions'=>$instructions];
    }
    throw new RuntimeException('No structured recipe was found on that page. You can try another recipe website.');
  }
  throw new RuntimeException('The recipe website redirected too many times.');
}
function normalise_tags(string $tags): string { $clean=[];foreach(preg_split('/[,;]+/',$tags)?:[] as $tag){$tag=trim(preg_replace('/\s+/',' ',$tag)??'');if($tag!==''&&!in_array(mb_strtolower($tag),array_map('mb_strtolower',$clean),true))$clean[]=mb_substr($tag,0,40);if(count($clean)>=10)break;}return implode(', ',$clean); }
function safe_preview_url(string $url): bool { if(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true))return false;$host=(string)parse_url($url,PHP_URL_HOST);if($host===''||in_array(strtolower($host),['localhost','localhost.localdomain'],true))return false;$records=@dns_get_record($host,DNS_A|DNS_AAAA)?:[];if(!$records)return false;foreach($records as $record){$ip=$record['ip']??$record['ipv6']??'';if(!$ip||filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)===false)return false;}return true; }
function absolute_preview_url(string $value,string $base): string { if(preg_match('#^https?://#i',$value))return $value;$parts=parse_url($base);if(!$parts||empty($parts['host']))return '';$root=$parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');if(str_starts_with($value,'//'))return $parts['scheme'].':'.$value;if(str_starts_with($value,'/'))return $root.$value;$path=$parts['path']??'/';return $root.rtrim(dirname($path),'/').'/'.$value; }
function preview_meta(string $html,string $name): string { $quoted=preg_quote($name,'/');foreach(["/<meta[^>]+(?:property|name)=[\"']{$quoted}[\"'][^>]+content=[\"']([^\"']+)[\"'][^>]*>/i","/<meta[^>]+content=[\"']([^\"']+)[\"'][^>]+(?:property|name)=[\"']{$quoted}[\"'][^>]*>/i"] as $pattern)if(preg_match($pattern,$html,$match))return trim(html_entity_decode($match[1],ENT_QUOTES|ENT_HTML5,'UTF-8'));return ''; }
function fetch_wish_preview(string $url): array { if(!function_exists('curl_init')||!safe_preview_url($url))return [];$current=$url;for($hop=0;$hop<4;$hop++){if(!safe_preview_url($current))return [];$body='';$ch=curl_init($current);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>15,CURLOPT_USERAGENT=>'Mozilla/5.0 FamilyManager/2.1',CURLOPT_HTTPHEADER=>['Accept: text/html,application/xhtml+xml','Expect:'],CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>600000)return 0;$body.=$chunk;return strlen($chunk);}]);$ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);$redirect=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL);curl_close($ch);if($status>=300&&$status<400&&$redirect!==''){$current=absolute_preview_url($redirect,$current);continue;}if(($ok===false&&$body==='')||$status<200||$status>=300||!str_contains(strtolower($type),'html'))return [];$title=preview_meta($body,'og:title');if($title===''&&preg_match('/<title[^>]*>(.*?)<\/title>/is',$body,$m))$title=trim(html_entity_decode(strip_tags($m[1]),ENT_QUOTES|ENT_HTML5,'UTF-8'));$description=preview_meta($body,'og:description')?:preview_meta($body,'description');$image=preview_meta($body,'og:image');if($image!=='')$image=absolute_preview_url($image,$current);return ['title'=>mb_substr($title,0,500),'description'=>mb_substr($description,0,1000),'image'=>safe_preview_url($image)?$image:''];}return []; }
function page_header(string $title,string $active,array $user): void {
  $flash=take_flash();
  ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#245846">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Family Manager">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="format-detection" content="telephone=no">
<title>
<?=e($title)?> · Family Manager</title>
<link rel="manifest" href="<?=app_url('manifest.webmanifest')?>">
<link rel="stylesheet" href="<?=app_url('assets/app.css')?>">
<link rel="stylesheet" href="<?=app_url('assets/extra.css?v=4.1')?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?=app_url('assets/apple-touch-icon.png?v=3.0')?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?=app_url('assets/icon-192.png?v=3.0')?>">
<link rel="icon" type="image/png" sizes="512x512" href="<?=app_url('assets/icon-512.png?v=3.0')?>">
<link rel="icon" href="<?=app_url('assets/icon.svg')?>">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="logo" href="<?=app_url('planner')?>">
<span>FM</span>
<strong>Family Manager</strong>
</a>
<nav>
<?php foreach(nav_items() as $path=>$item):?>
<a class="<?=$active===$path?'active':''?>" href="<?=app_url($path)?>">
<i data-icon="<?=$item[1]?>">
</i>
<?=$item[0]?>
</a>
<?php endforeach;?>
<?php if((int)$user['is_admin']):?>
<a class="<?=$active==='admin'?'active':''?>" href="<?=app_url('admin')?>">
<i data-icon="settings">
</i>Admin</a>
<?php endif;?>
</nav>
<div class="user-box">
<span>
<?=e(strtoupper(substr($user['name'],0,1)))?>
</span>
<div>
<strong>
<?=e($user['name'])?>
</strong>
<a href="<?=app_url('logout')?>">Sign out</a>
</div>
</div>
</aside>
<main class="main">
<header class="mobile-head">
<a class="logo" href="<?=app_url('planner')?>">
<span>FM</span>
<strong>Family Manager</strong>
</a>
<button id="menuButton" aria-label="Open menu">☰</button>
</header>
<?php if($flash):?>
<div class="alert success">
<?=e($flash)?>
</div>
<?php endif;?>
<?php
}
function page_footer(): void { ?>
</main>
<nav class="bottom-nav">
<?php foreach(nav_items() as $path=>$item):?>
<a class="<?=request_path()==='/'.$path?'active':''?>" href="<?=app_url($path)?>">
<i data-icon="<?=$item[1]?>">
</i>
<span>
<?=$item[0]?>
</span>
</a>
<?php endforeach;?>
</nav>
</div>
<script src="<?=app_url('assets/app.js')?>" defer>
</script>
<script src="<?=app_url('assets/apple-pwa.js?v=3.0')?>" defer>
</script>
</body>
</html>
<?php }
function page_title(string $eyebrow,string $title,string $text='',string $action=''): void { ?>
<section class="page-title">
<div>
<span>
<?=e($eyebrow)?>
</span>
<h1>
<?=e($title)?>
</h1>
<?php if($text):?>
<p>
<?=e($text)?>
</p>
<?php endif;?>
</div>
<?=$action?>
</section>
<?php }
function run_action(array $user): void {
  verify_csrf(); $action=post('action'); $pdo=db();
  if(str_starts_with($action,'birthday_')||str_starts_with($action,'timetable_'))ensure_family_features();
  if(str_starts_with($action,'recipe_'))ensure_recipe_features();
  $allowed=['shopping_add','shopping_toggle','shopping_delete','contact_add','contact_update','contact_delete','link_add','link_delete','wish_add','wish_update','wish_tags','wish_refresh','wish_claim','wish_delete','birthday_add','birthday_update','birthday_delete','timetable_add','timetable_delete','recipe_import','recipe_manual','recipe_update','recipe_delete','recipe_shop'];
  if(!in_array($action,$allowed,true)&&!(int)$user['is_admin']) { http_response_code(403); exit('Not allowed.'); }
  switch($action){
    case 'shopping_add': $q=$pdo->prepare('INSERT INTO shopping_items(name,quantity,category,added_by) VALUES(?,?,?,?)');$q->execute([post('name'),post('quantity','1'),post('category')==='cleaning'?'cleaning':'food',$user['id']]);flash('Added to the family shopping list.');redirect('shopping');
    case 'shopping_toggle': $pdo->prepare('UPDATE shopping_items SET completed=1-completed WHERE id=?')->execute([post_int('id')]);redirect('shopping');
    case 'shopping_delete': $pdo->prepare('DELETE FROM shopping_items WHERE id=?')->execute([post_int('id')]);redirect('shopping');
    case 'contact_add': ensure_contact_access_features();$pdo->prepare('INSERT INTO emergency_contacts(name,relationship,phone,email,notes,phone_unlock,computer_unlock,created_by) VALUES(?,?,?,?,?,?,?,?)')->execute([post('name'),post('relationship'),post('phone'),post('email'),post('notes'),post('phone_unlock')?:null,post('computer_unlock')?:null,$user['id']]);flash('Emergency contact saved.');redirect('contacts');
    case 'contact_update': ensure_contact_access_features();$id=post_int('id');if($id<1||post('name')===''||post('phone')==='')throw new RuntimeException('A contact name and phone number are required.');$clear=isset($_POST['clear_device_access']);$phoneUnlock=$clear?'':post('phone_unlock');$computerUnlock=$clear?'':post('computer_unlock');$pdo->prepare('UPDATE emergency_contacts SET name=?,relationship=?,phone=?,email=?,notes=?,phone_unlock=CASE WHEN ?=1 THEN NULL WHEN ?<>\'\' THEN ? ELSE phone_unlock END,computer_unlock=CASE WHEN ?=1 THEN NULL WHEN ?<>\'\' THEN ? ELSE computer_unlock END WHERE id=?')->execute([post('name'),post('relationship')?:null,post('phone'),post('email')?:null,post('notes')?:null,$clear?1:0,$phoneUnlock,$phoneUnlock?:null,$clear?1:0,$computerUnlock,$computerUnlock?:null,$id]);flash('Emergency contact updated.');redirect('contacts');
    case 'contact_delete': $pdo->prepare('DELETE FROM emergency_contacts WHERE id=?')->execute([post_int('id')]);redirect('contacts');
    case 'link_add': $url=post('url');if(!filter_var($url,FILTER_VALIDATE_URL)){$url='https://'.$url;} $pdo->prepare('INSERT INTO shared_links(title,url,category,notes,created_by) VALUES(?,?,?,?,?)')->execute([post('title'),$url,post('category'),post('notes'),$user['id']]);flash('Shared link saved.');redirect('links');
    case 'link_delete': $pdo->prepare('DELETE FROM shared_links WHERE id=?')->execute([post_int('id')]);redirect('links');
    case 'birthday_add': $date=post('birth_date');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Please enter a valid birthday.');$member=post_int('member_id')?:null;$pdo->prepare('INSERT INTO birthdays(name,birth_date,member_id,notes,created_by) VALUES(?,?,?,?,?)')->execute([post('name'),$date,$member,post('notes')?:null,$user['id']]);flash('Birthday added to the family planner.');redirect('birthdays');
    case 'birthday_update': $date=post('birth_date');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Please enter a valid birthday.');$member=post_int('member_id')?:null;$pdo->prepare('UPDATE birthdays SET name=?,birth_date=?,member_id=?,notes=? WHERE id=?')->execute([post('name'),$date,$member,post('notes')?:null,post_int('id')]);flash('Birthday updated.');redirect('birthdays');
    case 'birthday_delete': $pdo->prepare('DELETE FROM birthdays WHERE id=?')->execute([post_int('id')]);redirect('birthdays');
    case 'timetable_add': $start=post('start_time');$end=post('end_time');if($start<'08:30'||$end>'17:00'||$end<=$start)throw new RuntimeException('Timetable entries must be between 08:30 and 17:00.');$pdo->prepare('INSERT INTO timetable_entries(member_id,day_of_week,start_time,end_time,title,notes,created_by) VALUES(?,?,?,?,?,?,?)')->execute([post_int('member_id'),max(1,min(7,post_int('day_of_week'))),$start,$end,post('title'),post('notes')?:null,$user['id']]);flash('Weekly timetable entry added.');redirect('timetable');
    case 'timetable_delete': $pdo->prepare('DELETE FROM timetable_entries WHERE id=?')->execute([post_int('id')]);redirect('timetable');
    case 'recipe_import': try{$url=post('url');if(!preg_match('#^https?://#i',$url))$url='https://'.$url;$recipe=fetch_recipe($url);$pdo->prepare('INSERT INTO recipes(title,source_url,image_url,description,prep_time,cook_time,total_time,servings,ingredients,instructions,tags,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$recipe['title'],$recipe['source_url'],$recipe['image_url']?:null,$recipe['description']?:null,$recipe['prep_time']?:null,$recipe['cook_time']?:null,$recipe['total_time']?:null,$recipe['servings']?:null,json_encode($recipe['ingredients'],JSON_UNESCAPED_UNICODE),json_encode($recipe['instructions'],JSON_UNESCAPED_UNICODE),null,$user['id']]);flash('Recipe imported. Please check the ingredients and method.');}catch(Throwable $error){flash('Recipe could not be imported: '.$error->getMessage());}redirect('recipes');
    case 'recipe_manual': $ingredients=array_values(array_filter(array_map('trim',preg_split('/\r?\n/',post('ingredients'))?:[])));$instructions=array_values(array_filter(array_map('trim',preg_split('/\r?\n/',post('instructions'))?:[])));if(post('title')===''||!$ingredients||!$instructions)throw new RuntimeException('A recipe needs a name, ingredients and cooking directions.');$source=post('source_url');$image=post('image_url');if($source!==''&&!filter_var($source,FILTER_VALIDATE_URL))throw new RuntimeException('The source address is not valid.');if($image!==''&&!filter_var($image,FILTER_VALIDATE_URL))throw new RuntimeException('The image address is not valid.');$pdo->prepare('INSERT INTO recipes(title,source_url,image_url,description,prep_time,cook_time,total_time,servings,ingredients,instructions,tags,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([post('title'),$source?:null,$image?:null,post('description')?:null,post('prep_time')?:null,post('cook_time')?:null,post('total_time')?:null,post('servings')?:null,json_encode($ingredients,JSON_UNESCAPED_UNICODE),json_encode($instructions,JSON_UNESCAPED_UNICODE),normalise_tags(post('tags'))?:null,$user['id']]);flash('Manual recipe added.');redirect('recipes');
    case 'recipe_update': $ingredients=array_values(array_filter(array_map('trim',preg_split('/\r?\n/',post('ingredients'))?:[])));$instructions=array_values(array_filter(array_map('trim',preg_split('/\r?\n/',post('instructions'))?:[])));if(post('title')===''||!$ingredients||!$instructions)throw new RuntimeException('A recipe needs a name, ingredients and cooking directions.');$pdo->prepare('UPDATE recipes SET title=?,source_url=?,image_url=?,description=?,prep_time=?,cook_time=?,total_time=?,servings=?,ingredients=?,instructions=?,tags=? WHERE id=?')->execute([post('title'),post('source_url')?:null,post('image_url')?:null,post('description')?:null,post('prep_time')?:null,post('cook_time')?:null,post('total_time')?:null,post('servings')?:null,json_encode($ingredients,JSON_UNESCAPED_UNICODE),json_encode($instructions,JSON_UNESCAPED_UNICODE),normalise_tags(post('tags'))?:null,post_int('id')]);flash('Recipe updated.');redirect('recipes');
    case 'recipe_shop': $ingredients=$_POST['ingredients']??[];if(!is_array($ingredients))$ingredients=[];$added=0;$q=$pdo->prepare('INSERT INTO shopping_items(name,quantity,category,added_by) VALUES(?,"1","food",?)');foreach(array_slice($ingredients,0,100) as $ingredient){$ingredient=trim((string)$ingredient);if($ingredient==='')continue;$q->execute([mb_substr($ingredient,0,255),$user['id']]);$added++;}flash($added.' ingredient'.($added===1?'':'s').' added to the shared shopping list.');redirect('recipes');
    case 'recipe_delete': $pdo->prepare('DELETE FROM recipes WHERE id=?')->execute([post_int('id')]);flash('Recipe deleted.');redirect('recipes');
    case 'wish_add': ensure_wishlist_features();$url=post('url');if($url!==''&&!preg_match('#^https?://#i',$url))$url='https://'.$url;$preview=$url!==''?fetch_wish_preview($url):[];$pdo->prepare('INSERT INTO wishlist_items(owner_user_id,title,url,price,notes,tags,preview_title,preview_description,preview_image) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$user['id'],post('title'),$url?:null,post('price')?:null,post('notes'),normalise_tags(post('tags'))?:null,$preview['title']??null,$preview['description']??null,$preview['image']??null]);flash('Wish added'.($url!==''&&empty($preview)?' — the website did not provide a preview.':'.'));redirect('wishlist');
    case 'wish_update': ensure_wishlist_features();$id=post_int('id');$q=$pdo->prepare('SELECT owner_user_id,url,preview_title,preview_description,preview_image FROM wishlist_items WHERE id=?');$q->execute([$id]);$existing=$q->fetch();if(!$existing||((int)$existing['owner_user_id']!==(int)$user['id']&&!(int)$user['is_admin'])){http_response_code(403);exit('You can only edit your own wishes unless you are an admin.');}if(post('title')==='')throw new RuntimeException('The wish or item name is required.');$url=post('url');if($url!==''&&!preg_match('#^https?://#i',$url))$url='https://'.$url;$changed=$url!==(string)($existing['url']??'');$preview=$changed&&$url!==''?fetch_wish_preview($url):[];$previewTitle=$changed?($preview['title']??null):$existing['preview_title'];$previewDescription=$changed?($preview['description']??null):$existing['preview_description'];$previewImage=$changed?($preview['image']??null):$existing['preview_image'];$pdo->prepare('UPDATE wishlist_items SET title=?,url=?,price=?,notes=?,tags=?,preview_title=?,preview_description=?,preview_image=? WHERE id=?')->execute([post('title'),$url?:null,post('price')?:null,post('notes'),normalise_tags(post('tags'))?:null,$previewTitle,$previewDescription,$previewImage,$id]);flash('Wish updated'.($changed&&$url!==''&&empty($preview)?' — the new website did not provide a preview.':'.'));redirect('wishlist');
    case 'wish_tags': ensure_wishlist_features();$pdo->prepare('UPDATE wishlist_items SET tags=? WHERE id=? AND owner_user_id=?')->execute([normalise_tags(post('tags'))?:null,post_int('id'),$user['id']]);flash('Wish tags updated.');redirect('wishlist');
    case 'wish_refresh': ensure_wishlist_features();$q=$pdo->prepare('SELECT url FROM wishlist_items WHERE id=?');$q->execute([post_int('id')]);$url=(string)($q->fetchColumn()?:'');$preview=$url!==''?fetch_wish_preview($url):[];if($preview)$pdo->prepare('UPDATE wishlist_items SET preview_title=?,preview_description=?,preview_image=? WHERE id=?')->execute([$preview['title']??null,$preview['description']??null,$preview['image']??null,post_int('id')]);flash($preview?'Preview refreshed.':'That website did not provide a usable preview.');redirect('wishlist');
    case 'wish_claim': $id=post_int('id');$q=$pdo->prepare('SELECT owner_user_id,claimed_by_user_id FROM wishlist_items WHERE id=?');$q->execute([$id]);$wish=$q->fetch();if($wish&&(int)$wish['owner_user_id']!==(int)$user['id']){if((int)$wish['claimed_by_user_id']===(int)$user['id']){$pdo->prepare('UPDATE wishlist_items SET claimed_by_user_id=NULL WHERE id=? AND claimed_by_user_id=?')->execute([$id,$user['id']]);flash('Gift reservation removed.');}elseif(empty($wish['claimed_by_user_id'])){$pdo->prepare('UPDATE wishlist_items SET claimed_by_user_id=? WHERE id=? AND claimed_by_user_id IS NULL')->execute([$user['id'],$id]);flash('Marked as bought. It is now hidden from everyone else.');}}redirect('wishlist');
    case 'wish_delete': $pdo->prepare('DELETE FROM wishlist_items WHERE id=? AND owner_user_id=?')->execute([post_int('id'),$user['id']]);redirect('wishlist');
    case 'admin_user': require_admin();$password=(string)($_POST['password']??'');if(strlen($password)<12)throw new RuntimeException('Password must be 12 characters.');$pdo->prepare('INSERT INTO users(name,email,password_hash,is_admin) VALUES(?,?,?,?)')->execute([post('name'),strtolower(post('email')),password_hash($password,PASSWORD_DEFAULT),isset($_POST['is_admin'])?1:0]);flash('Family account created.');redirect('admin');
    case 'admin_member_add': require_admin();$pdo->prepare('INSERT INTO family_members(name,colour,ics_url,sort_order,active) VALUES(?,?,?,?,1)')->execute([post('name'),post('colour')?:'#4f7ddd',post('ics_url')?:null,post_int('sort_order')]);flash('Family member added.');redirect('admin');
    case 'admin_member': require_admin();$feed=post('ics_url');$pdo->prepare("UPDATE family_members SET name=?,colour=?,ics_url=IF(?='',ics_url,?),sort_order=? WHERE id=?")->execute([post('name'),post('colour'),$feed,$feed,post_int('sort_order'),post_int('id')]);flash('Calendar feed saved.');redirect('admin');
    case 'admin_member_delete': require_admin();$id=post_int('id');$pdo->prepare('DELETE FROM calendar_events WHERE member_id=?')->execute([$id]);$pdo->prepare('DELETE FROM family_members WHERE id=?')->execute([$id]);flash('Family member and cached calendar events removed.');redirect('admin');
    case 'sync_now': require_admin();require_once __DIR__.'/cron/sync-lib.php';$result=sync_all_calendars_detailed();$parts=[];if($result['error'])$parts[]=$result['error'];foreach($result['reports'] as $report)$parts[]=$report['error']?$report['name'].': '.$report['error']:$report['name'].': '.$report['count'].' events loaded';flash(implode(' | ',$parts)?:'No calendar feeds were processed.');redirect('planner');
    case 'admin_password': require_admin();$password=(string)($_POST['password']??'');if(strlen($password)<12)throw new RuntimeException('Password must be 12 characters.');$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),post_int('id')]);flash('Password reset.');redirect('admin');
  }
}
