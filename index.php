<?php
require __DIR__.'/app.php';
if(!is_file(CONFIG_FILE)) { header('Location: '.app_url('install.php')); exit; }
$path=request_path();
if($path==='/family')redirect('birthdays');
if($path==='/login'){
  start_secure_session();$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$q=db()->prepare('SELECT id,password_hash FROM users WHERE email=? AND active=1');$q->execute([strtolower(post('email'))]);$row=$q->fetch();if($row&&password_verify((string)($_POST['password']??''),$row['password_hash'])){session_regenerate_id(true);$_SESSION['user_id']=$row['id'];redirect('planner');}$error='The email address or password is incorrect.';}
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
<link rel="manifest" href="<?=app_url('manifest.webmanifest')?>">
<link rel="stylesheet" href="<?=app_url('assets/app.css')?>">
<link rel="stylesheet" href="<?=app_url('assets/extra.css?v=3.1')?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?=app_url('assets/apple-touch-icon.png?v=3.0')?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?=app_url('assets/icon-192.png?v=3.0')?>">
<title>Sign in · Family Manager</title>
</head>
<body class="auth-page">
<main class="login-card">
<div class="brand-badge">FM</div>
<span>Williams family</span>
<h1>Welcome home</h1>
<p>Sign in to open the family planner.</p>
<?php if($error):?>
<div class="alert error">
<?=e($error)?>
</div>
<?php endif;?>
<form method="post">
<?=csrf_field()?>
<label>Email address<input type="email" name="email" autocomplete="email" required>
</label>
<label>Password<input type="password" name="password" autocomplete="current-password" required>
</label>
<button class="primary" type="submit">Sign in</button>
</form>
</main>
<script src="<?=app_url('assets/app.js')?>" defer></script>
<script src="<?=app_url('assets/apple-pwa.js?v=3.0')?>" defer></script>
</body>
</html>
<?php exit;
}
if($path==='/logout'){start_secure_session();$_SESSION=[];session_destroy();redirect('login');}
$user=require_user();if($_SERVER['REQUEST_METHOD']==='POST')run_action($user);
$page=trim($path,'/')?:'planner';
page_header(ucfirst($page),$page,$user);

if($page==='planner'){
  ensure_family_features();$view=($_GET['view']??'week')==='month'?'month':'week';$today=new DateTimeImmutable('today');$anchor=$today;if(isset($_GET['date'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$_GET['date'])){$candidate=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$_GET['date']);if($candidate)$anchor=$candidate;}$start=$view==='month'?$anchor->modify('first day of this month')->setTime(0,0):$anchor->modify('monday this week')->setTime(0,0);$days=$view==='month'?(int)$start->format('t'):7;$previous=$view==='month'?$start->modify('-1 month'):$start->modify('-7 days');$next=$view==='month'?$start->modify('+1 month'):$start->modify('+7 days');
  $end=$start->modify("+{$days} days");$q=db()->prepare('SELECT e.*,m.name member_name,m.colour FROM calendar_events e JOIN family_members m ON m.id=e.member_id WHERE e.starts_at>=? AND e.starts_at<? ORDER BY e.starts_at');$q->execute([$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s')]);$events=$q->fetchAll();$birthdays=db()->query('SELECT b.*,m.name member_name,m.colour FROM birthdays b LEFT JOIN family_members m ON m.id=b.member_id')->fetchAll();foreach($birthdays as $birthday){for($year=(int)$start->format('Y');$year<=(int)$end->format('Y');$year++){$birthdayDate=DateTimeImmutable::createFromFormat('!Y-m-d',$year.substr($birthday['birth_date'],4));$errors=DateTimeImmutable::getLastErrors();if(!$birthdayDate||($errors!==false&&($errors['warning_count']||$errors['error_count']))||$birthdayDate<$start||$birthdayDate>=$end)continue;$age=$year-(int)substr($birthday['birth_date'],0,4);$events[]=['member_id'=>$birthday['member_id'],'member_name'=>$birthday['member_name']?:'Birthday','colour'=>$birthday['colour']?:'#c55375','starts_at'=>$birthdayDate->format('Y-m-d 00:00:00'),'ends_at'=>$birthdayDate->format('Y-m-d 23:59:59'),'all_day'=>1,'title'=>'🎂 '.$birthday['name'].($age>0?' turns '.$age:''),'location'=>''];}}usort($events,fn($a,$b)=>strcmp($a['starts_at'],$b['starts_at']));
  ob_start();?>
<div class="title-actions">
<a class="button secondary" href="?view=<?=$view?>&date=<?=$previous->format('Y-m-d')?>" aria-label="Previous <?=$view?>">← Previous</a>
<a class="button secondary" href="?view=<?=$view?>">Today</a>
<a class="button secondary" href="?view=<?=$view?>&date=<?=$next->format('Y-m-d')?>" aria-label="Next <?=$view?>">Next →</a>
<a class="button view-switch" href="?view=<?=$view==='week'?'month':'week'?>">
<?=$view==='week'?'Month view':'Week view'?>
</a>
<button class="button secondary" onclick="window.print()">Print / PDF</button>
<?php if((int)$user['is_admin']):?>
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="sync_now">
<button class="button secondary">Refresh feeds</button>
</form>
<?php endif;?>
</div>
<?php $actions=ob_get_clean();$weekEnd=$start->modify('+6 days');$weekLabel=$start->format('j M').' – '.$weekEnd->format('j M Y');page_title('Everyone together',$view==='month'?'Monthly planner':'Weekly planner',$view==='month'?$start->format('F Y'):$weekLabel,$actions);
  ?>
<div class="member-key">
<?php foreach(db()->query('SELECT id,name,colour FROM family_members WHERE active=1 ORDER BY sort_order') as $m):?>
<button type="button" class="member-filter active" data-member-filter="<?=$m['id']?>" aria-pressed="true">
<i style="background:<?=e($m['colour'])?>">
</i>
<?=e($m['name'])?>
</button>
<?php endforeach;?>
</div>
<?php $monthLeading=$view==='month'?(int)$start->format('N')-1:0;$monthRows=$view==='month'?(int)ceil(($monthLeading+$days)/7):1;?>
<section class="agenda <?=$view==='month'?'month-view':'week-view'?>" <?=$view==='month'?'style="--month-rows:'.$monthRows.'"':''?>>
<?php if($view==='month'):for($blank=0;$blank<$monthLeading;$blank++):?><div class="month-blank" aria-hidden="true"></div><?php endfor;endif;?>
<?php for($d=0;$d<$days;$d++):$day=$start->modify("+{$d} days");$daily=array_filter($events,fn($ev)=>substr($ev['starts_at'],0,10)===$day->format('Y-m-d'));?>
<article class="agenda-day <?=$day->format('Y-m-d')===$today->format('Y-m-d')?'today':''?> <?=count($daily)>6?'agenda-packed':(count($daily)>4?'agenda-dense':'')?>">
<header>
<span>
<?=$day->format('D')?>
</span>
<strong>
<?=$day->format('j')?>
</strong>
<small>
<?=$day->format('M')?>
</small>
</header>
<div>
<?php if(!$daily):?>
<p class="empty">Nothing planned</p>
<?php endif;?>
<?php foreach($daily as $ev):?>
<div class="agenda-event" <?=$ev['member_id']?'data-member="'.(int)$ev['member_id'].'"':''?> style="--person:<?=e($ev['colour'])?>">
<span>
<?=e($ev['member_name'])?>
</span>
<strong>
<?=e($ev['title'])?>
</strong>
<small>
<?=(int)$ev['all_day']?'All day':date('H:i',strtotime($ev['starts_at'])).'–'.date('H:i',strtotime($ev['ends_at']))?>
<?=!empty($ev['location'])?' · '.e($ev['location']):''?>
</small>
</div>
<?php endforeach;?>
</div>
</article>
<?php endfor;?>
<?php if($view==='month'):for($blank=0;$blank<(7-(($monthLeading+$days)%7))%7;$blank++):?><div class="month-blank" aria-hidden="true"></div><?php endfor;endif;?>
</section>
<?php
} elseif($page==='shopping'){
  $items=db()->query('SELECT s.*,u.name added_name FROM shopping_items s JOIN users u ON u.id=s.added_by ORDER BY completed,category,created_at')->fetchAll();page_title('Shared list','Shopping','Food and cleaning products in one place.','<button class="button ocado" id="copyOcado">Copy for Ocado</button>');
  ?>
<form method="post" class="quick-form">
<?=csrf_field()?>
<input type="hidden" name="action" value="shopping_add">
<label>Item<input name="name" placeholder="Semi-skimmed milk" required>
</label>
<label>Quantity<input name="quantity" value="1">
</label>
<label>Category<select name="category">
<option value="food">Food</option>
<option value="cleaning">Cleaning</option>
</select>
</label>
<button class="primary">Add item</button>
</form>
<div class="two-col">
<?php foreach(['food'=>'Food','cleaning'=>'Cleaning & household'] as $cat=>$label):?>
<section class="panel">
<h2>
<?=$label?>
</h2>
<?php foreach(array_filter($items,fn($i)=>$i['category']===$cat) as $i):?>
<div class="list-row <?=$i['completed']?'done':''?>" data-ocado="<?=e(($i['quantity']!=='1'?$i['quantity'].' × ':'').$i['name'])?>">
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="shopping_toggle">
<input type="hidden" name="id" value="<?=$i['id']?>">
<button class="check">✓</button>
</form>
<div>
<strong>
<?=e($i['name'])?>
</strong>
<small>Added by <?=e($i['added_name'])?>
</small>
</div>
<span>
<?=e($i['quantity'])?>
</span>
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="shopping_delete">
<input type="hidden" name="id" value="<?=$i['id']?>">
<button class="delete">×</button>
</form>
</div>
<?php endforeach;?>
</section>
<?php endforeach;?>
</div>
<?php
} elseif($page==='contacts'){
  ensure_contact_access_features();$rows=db()->query('SELECT * FROM emergency_contacts ORDER BY name')->fetchAll();page_title('Important numbers','Emergency contacts','Contact information and emergency device-access details in one place.');?>
<form method="post" class="quick-form stacked">
<?=csrf_field()?>
<input type="hidden" name="action" value="contact_add">
<label>Name<input name="name" required>
</label>
<label>Relationship<input name="relationship">
</label>
<label>Phone<input name="phone" inputmode="tel" required>
</label>
<label>Email<input name="email" type="email">
</label>
<label class="wide">Notes<input name="notes">
</label>
<fieldset class="wide device-access-fields"><legend>Device access — optional</legend><label>Phone unlock PIN or pattern<textarea name="phone_unlock" rows="3" autocomplete="off" spellcheck="false" placeholder="PIN, password, or a description of the unlock pattern"></textarea></label><label>Laptop or computer access<textarea name="computer_unlock" rows="3" autocomplete="off" spellcheck="false" placeholder="Password, PIN, account name, or recovery instructions"></textarea></label></fieldset>
<button class="primary">Save contact</button>
</form>
<section class="card-grid">
<?php foreach($rows as $r):?>
<article class="contact-card">
<div class="avatar">
<?=e(strtoupper(substr($r['name'],0,1)))?>
</div>
<div>
<h2>
<?=e($r['name'])?>
</h2>
<p>
<?=e($r['relationship'])?>
</p>
<a href="tel:<?=e($r['phone'])?>">
<?=e($r['phone'])?>
</a>
<?php if($r['email']):?>
<a href="mailto:<?=e($r['email'])?>">
<?=e($r['email'])?>
</a>
<?php endif;?>
<small>
<?=e($r['notes'])?>
</small>
<?php if(!empty($r['phone_unlock'])||!empty($r['computer_unlock'])):?><details class="device-access"><summary>Show phone &amp; laptop access</summary><div><?php if(!empty($r['phone_unlock'])):?><section><strong>Phone unlock</strong><p><?=nl2br(e($r['phone_unlock']))?></p></section><?php endif;?><?php if(!empty($r['computer_unlock'])):?><section><strong>Laptop or computer</strong><p><?=nl2br(e($r['computer_unlock']))?></p></section><?php endif;?></div></details><?php endif;?>
</div>
<button class="contact-edit-button" type="button" onclick="document.getElementById('contact-edit-<?=$r['id']?>').showModal()">Edit contact</button>
<dialog class="contact-dialog" id="contact-edit-<?=$r['id']?>">
<header><div><small>Emergency contact</small><h2>Edit <?=e($r['name'])?></h2></div><button type="button" aria-label="Close editor" onclick="this.closest('dialog').close()">×</button></header>
<form method="post" class="contact-dialog-form"><?=csrf_field()?><input type="hidden" name="action" value="contact_update"><input type="hidden" name="id" value="<?=$r['id']?>"><label>Name<input name="name" value="<?=e($r['name'])?>" required></label><label>Relationship<input name="relationship" value="<?=e($r['relationship'])?>"></label><label>Phone<input name="phone" inputmode="tel" value="<?=e($r['phone'])?>" required></label><label>Email<input name="email" type="email" value="<?=e($r['email'])?>"></label><label class="wide">Notes<textarea name="notes" rows="3"><?=e($r['notes'])?></textarea></label><fieldset class="wide device-access-fields"><legend>Device access</legend><label>New phone PIN or pattern<textarea name="phone_unlock" rows="4" autocomplete="off" spellcheck="false" placeholder="Leave blank to keep the saved details"></textarea></label><label>New laptop or computer access<textarea name="computer_unlock" rows="4" autocomplete="off" spellcheck="false" placeholder="Leave blank to keep the saved details"></textarea></label><label class="clear-device-access"><input type="checkbox" name="clear_device_access" value="1"> Remove all saved device-access details</label></fieldset><div class="dialog-actions"><button class="button secondary" type="button" onclick="this.closest('dialog').close()">Cancel</button><button class="primary" type="submit">Save changes</button></div></form>
</dialog>
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="contact_delete">
<input type="hidden" name="id" value="<?=$r['id']?>">
<button class="delete">×</button>
</form>
</article>
<?php endforeach;?>
</section>
<?php
} elseif($page==='recipes'){
  ensure_recipe_features();$recipes=db()->query('SELECT r.*,u.name added_name FROM recipes r JOIN users u ON u.id=r.created_by ORDER BY r.title')->fetchAll();$recipeTagMap=[];foreach($recipes as $savedRecipe)foreach(array_filter(array_map('trim',explode(',',(string)$savedRecipe['tags']))) as $tag)$recipeTagMap[mb_strtolower($tag)]=$tag;natcasesort($recipeTagMap);page_title('Family cookbook','Recipes','Import from a supported website or add a recipe manually — no AI involved.');?>
<form method="post" class="recipe-import">
<?=csrf_field()?>
<input type="hidden" name="action" value="recipe_import">
<label>Recipe web address<input type="url" name="url" placeholder="https://www.simplyrecipes.com/recipes/…" required></label>
<button class="primary" type="submit">Import recipe</button>
</form>
<details class="manual-recipe panel"><summary>Add recipe manually</summary><form method="post" class="manual-recipe-form"><?=csrf_field()?><input type="hidden" name="action" value="recipe_manual"><label>Name<input name="title" placeholder="Dragon Chicken" required></label><label>Servings<input name="servings" placeholder="4 people"></label><label>Prep time<input name="prep_time" placeholder="20 minutes"></label><label>Cooking time<input name="cook_time" placeholder="40 minutes"></label><label>Total time<input name="total_time" placeholder="1 hour"></label><label>Tags<input name="tags" placeholder="Christmas, dinner, favourite"></label><label class="wide">Description<textarea name="description" rows="3" placeholder="Optional short description"></textarea></label><label class="wide">Ingredients — one per line<textarea name="ingredients" rows="10" placeholder="500g chicken&#10;1 tablespoon soy sauce&#10;2 spring onions" required></textarea></label><label class="wide">Directions — one step per line<textarea name="instructions" rows="10" placeholder="Mix the marinade ingredients.&#10;Add the chicken and refrigerate.&#10;Cook until browned." required></textarea></label><label class="wide">Original recipe address<input type="url" name="source_url" placeholder="https://"></label><label class="wide">Image address<input type="url" name="image_url" placeholder="https://"></label><button class="primary" type="submit">Save manual recipe</button></form></details>
<?php if($recipes):?><section class="recipe-tools"><label class="recipe-search">Search recipes<input type="search" id="recipeSearch" placeholder="Search by name, ingredient or tag…"></label><div class="recipe-tag-filters" aria-label="Filter recipes by tag"><button type="button" class="recipe-filter active" data-recipe-filter="all">All recipes</button><?php foreach($recipeTagMap as $tagKey=>$tagLabel):?><button type="button" class="recipe-filter" data-recipe-filter="<?=e($tagKey)?>"><?=e($tagLabel)?></button><?php endforeach;?></div></section><?php endif;?>
<?php if(!$recipes):?><section class="panel recipe-empty"><h2>No saved recipes yet</h2><p>Paste a recipe address above. Family Manager reads the website’s standard structured recipe data and saves a private copy for your family.</p></section><?php endif;?>
<section class="recipe-grid">
<?php foreach($recipes as $recipe):$ingredients=json_decode((string)$recipe['ingredients'],true);$instructions=json_decode((string)$recipe['instructions'],true);if(!is_array($ingredients))$ingredients=[];if(!is_array($instructions))$instructions=[];$recipeTags=array_filter(array_map('trim',explode(',',(string)$recipe['tags'])));?>
<article class="recipe-card panel" data-recipe-card data-recipe-tags="<?=e(implode('|',array_map('mb_strtolower',$recipeTags)))?>" data-recipe-search="<?=e(mb_strtolower($recipe['title'].' '.$recipe['description'].' '.$recipe['tags'].' '.implode(' ',$ingredients)))?>">
<?php if($recipe['image_url']):?><img class="recipe-photo" src="<?=e($recipe['image_url'])?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif;?>
<div class="recipe-summary">
<span>Added by <?=e($recipe['added_name'])?></span>
<h2><?=e($recipe['title'])?></h2>
<?php if($recipe['description']):?><p><?=e($recipe['description'])?></p><?php endif;?>
<div class="recipe-meta"><?php if($recipe['prep_time']):?><span>Prep <?=e($recipe['prep_time'])?></span><?php endif;?><?php if($recipe['cook_time']):?><span>Cook <?=e($recipe['cook_time'])?></span><?php endif;?><?php if($recipe['total_time']):?><span>Total <?=e($recipe['total_time'])?></span><?php endif;?><?php if($recipe['servings']):?><span>Serves <?=e($recipe['servings'])?></span><?php endif;?></div>
<?php if($recipeTags):?><div class="wish-tags"><?php foreach($recipeTags as $tag):?><span><?=e($tag)?></span><?php endforeach;?></div><?php endif;?>
<?php if($recipe['source_url']):?><a class="recipe-source" href="<?=e($recipe['source_url'])?>" target="_blank" rel="noopener">Original recipe ↗</a><?php endif;?>
<button class="button secondary recipe-print" type="button" data-print-recipe>Print recipe</button>
</div>
<details class="recipe-view"><summary>Open recipe</summary><div class="recipe-content">
<section><h3>Ingredients</h3><form method="post" class="ingredient-form"><?=csrf_field()?><input type="hidden" name="action" value="recipe_shop"><input type="hidden" name="id" value="<?=$recipe['id']?>"><ul><?php foreach($ingredients as $ingredient):?><li><label><input type="checkbox" name="ingredients[]" value="<?=e((string)$ingredient)?>" checked><span><?=e((string)$ingredient)?></span></label></li><?php endforeach;?></ul><button class="button secondary" type="submit">Add selected to shopping</button></form></section>
<section><h3>Directions</h3><ol><?php foreach($instructions as $instruction):?><li><?=e((string)$instruction)?></li><?php endforeach;?></ol></section>
</div></details>
<details class="recipe-edit"><summary>Edit recipe</summary><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="recipe_update"><input type="hidden" name="id" value="<?=$recipe['id']?>"><label>Name<input name="title" value="<?=e($recipe['title'])?>" required></label><label>Servings<input name="servings" value="<?=e($recipe['servings'])?>"></label><label>Prep time<input name="prep_time" value="<?=e($recipe['prep_time'])?>"></label><label>Cooking time<input name="cook_time" value="<?=e($recipe['cook_time'])?>"></label><label>Total time<input name="total_time" value="<?=e($recipe['total_time'])?>"></label><label>Tags<input name="tags" value="<?=e($recipe['tags'])?>" placeholder="Dinner, favourite, vegetarian"></label><label class="wide">Description<textarea name="description" rows="3"><?=e($recipe['description'])?></textarea></label><label class="wide">Ingredients — one per line<textarea name="ingredients" rows="10" required><?=e(implode("\n",$ingredients))?></textarea></label><label class="wide">Directions — one step per line<textarea name="instructions" rows="10" required><?=e(implode("\n",$instructions))?></textarea></label><label class="wide">Source address<input type="url" name="source_url" value="<?=e($recipe['source_url'])?>"></label><label class="wide">Image address<input type="url" name="image_url" value="<?=e($recipe['image_url'])?>"></label><button class="primary" type="submit">Save recipe</button></form></details>
<form method="post" class="recipe-delete" onsubmit="return confirm('Delete this recipe?')"><?=csrf_field()?><input type="hidden" name="action" value="recipe_delete"><input type="hidden" name="id" value="<?=$recipe['id']?>"><button class="delete" type="submit">Delete recipe</button></form>
</article>
<?php endforeach;?>
</section>
<script>
(()=>{const search=document.querySelector('#recipeSearch'),cards=[...document.querySelectorAll('[data-recipe-card]')],buttons=[...document.querySelectorAll('[data-recipe-filter]')];if(!search)return;let tag='all';const apply=()=>{const term=search.value.trim().toLocaleLowerCase();cards.forEach(card=>{const tags=(card.dataset.recipeTags||'').split('|');card.hidden=!((tag==='all'||tags.includes(tag))&&(!term||(card.dataset.recipeSearch||'').includes(term)));});};search.addEventListener('input',apply);buttons.forEach(button=>button.addEventListener('click',()=>{tag=button.dataset.recipeFilter||'all';buttons.forEach(item=>item.classList.toggle('active',item===button));apply();}));})();
(()=>{let target=null,wasOpen=false,oldTitle='';const finish=()=>{if(!target)return;target.classList.remove('print-target');const view=target.querySelector('.recipe-view');if(view&&!wasOpen)view.removeAttribute('open');document.body.classList.remove('printing-recipe');document.title=oldTitle;target=null;};document.querySelectorAll('[data-print-recipe]').forEach(button=>button.addEventListener('click',()=>{target=button.closest('[data-recipe-card]');if(!target)return;const view=target.querySelector('.recipe-view');wasOpen=Boolean(view?.open);if(view)view.open=true;oldTitle=document.title;document.title=(target.querySelector('.recipe-summary h2')?.textContent.trim()||'Recipe')+' · Family Manager';target.classList.add('print-target');document.body.classList.add('printing-recipe');setTimeout(()=>window.print(),50);}));window.addEventListener('afterprint',finish);})();
</script>
<?php
} elseif($page==='birthdays'){
  ensure_family_features();$birthdays=db()->query("SELECT b.*,m.name member_name,m.colour FROM birthdays b LEFT JOIN family_members m ON m.id=b.member_id ORDER BY CASE WHEN DATE_FORMAT(b.birth_date,'%m%d')>=DATE_FORMAT(CURDATE(),'%m%d') THEN 0 ELSE 1 END,DATE_FORMAT(b.birth_date,'%m%d')")->fetchAll();$members=db()->query('SELECT id,name,colour FROM family_members WHERE active=1 ORDER BY sort_order')->fetchAll();page_title('Important dates','Birthdays','Recurring birthdays appear automatically in the weekly and monthly planners.');?>
<section class="panel birthday-panel single-feature-panel">
<h2>Add a birthday</h2>
<form method="post" class="family-form birthday-form">
<?=csrf_field()?>
<input type="hidden" name="action" value="birthday_add">
<label>Name<input name="name" required></label>
<label>Birthday<input type="date" name="birth_date" required></label>
<label>Family calendar<select name="member_id"><option value="">General family birthday</option><?php foreach($members as $m):?><option value="<?=$m['id']?>"><?=e($m['name'])?></option><?php endforeach;?></select></label>
<label>Notes<input name="notes" placeholder="Optional"></label>
<button class="primary">Add birthday</button>
</form>
<h3>Birthdays</h3>
<div class="birthday-list">
<?php if(!$birthdays):?><p class="empty-state">No birthdays added yet.</p><?php endif;?>
<?php foreach($birthdays as $birthday):$monthDay=substr($birthday['birth_date'],5);$nextBirthday=DateTimeImmutable::createFromFormat('!Y-m-d',date('Y').'-'.$monthDay);if($nextBirthday<new DateTimeImmutable('today'))$nextBirthday=$nextBirthday->modify('+1 year');$daysUntil=(int)(new DateTimeImmutable('today'))->diff($nextBirthday)->format('%a');?>
<div class="birthday-row">
<span class="birthday-date"><strong><?=date('j',strtotime($birthday['birth_date']))?></strong><?=date('M',strtotime($birthday['birth_date']))?></span>
<div><strong><?=e($birthday['name'])?></strong><small><?=e($birthday['member_name']?:'General family birthday')?><?=!empty($birthday['notes'])?' · '.e($birthday['notes']):''?></small><em><?=$daysUntil===0?'Today':($daysUntil===1?'Tomorrow':$daysUntil.' days away')?></em></div>
<details class="birthday-edit"><summary>Edit</summary><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="birthday_update"><input type="hidden" name="id" value="<?=$birthday['id']?>"><label>Name<input name="name" value="<?=e($birthday['name'])?>" required></label><label>Birthday<input type="date" name="birth_date" value="<?=e($birthday['birth_date'])?>" required></label><label>Family calendar<select name="member_id"><option value="">General family birthday</option><?php foreach($members as $m):?><option value="<?=$m['id']?>" <?=(int)$birthday['member_id']===(int)$m['id']?'selected':''?>><?=e($m['name'])?></option><?php endforeach;?></select></label><label>Notes<input name="notes" value="<?=e($birthday['notes'])?>"></label><button class="primary">Save changes</button></form></details>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="birthday_delete"><input type="hidden" name="id" value="<?=$birthday['id']?>"><button class="delete" aria-label="Delete birthday">×</button></form>
</div>
<?php endforeach;?>
</div>
</section>
<?php
} elseif($page==='timetable'){
  ensure_family_features();$timetable=db()->query('SELECT t.*,m.name member_name,m.colour FROM timetable_entries t JOIN family_members m ON m.id=t.member_id ORDER BY day_of_week,start_time')->fetchAll();$members=db()->query('SELECT id,name,colour FROM family_members WHERE active=1 ORDER BY sort_order')->fetchAll();$daysOfWeek=[1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'];$timeOptions=[];for($minutes=8*60+30;$minutes<=17*60;$minutes+=15)$timeOptions[]=sprintf('%02d:%02d',intdiv($minutes,60),$minutes%60);page_title('Weekly routines','Timetable','The shared family week from 08:30 to 17:00.');?>
<section class="timetable-layout">
<details class="panel timetable-add-panel">
<summary>Add weekly timetable entry</summary>
<form method="post" class="family-form timetable-form">
<?=csrf_field()?>
<input type="hidden" name="action" value="timetable_add">
<label>Person<select name="member_id" required><?php foreach($members as $m):?><option value="<?=$m['id']?>"><?=e($m['name'])?></option><?php endforeach;?></select></label>
<label>Day<select name="day_of_week"><?php foreach($daysOfWeek as $number=>$dayName):?><option value="<?=$number?>"><?=$dayName?></option><?php endforeach;?></select></label>
<label>Starts<select name="start_time"><?php foreach(array_slice($timeOptions,0,-1) as $time):?><option value="<?=$time?>"><?=$time?></option><?php endforeach;?></select></label>
<label>Ends<select name="end_time"><?php foreach(array_slice($timeOptions,1) as $time):?><option value="<?=$time?>"><?=$time?></option><?php endforeach;?></select></label>
<label class="wide">Activity<input name="title" placeholder="College, work, lesson…" required></label>
<label class="wide">Notes<input name="notes" placeholder="Optional location or detail"></label>
<button class="primary">Add to timetable</button>
</form>
</details>
</section>
<div class="timetable-member-key" aria-label="Show or hide people on the timetable">
<?php foreach($members as $m):?>
<button type="button" class="timetable-person-filter active" data-timetable-filter="<?=$m['id']?>" aria-pressed="true"><i style="--filter-colour:<?=e($m['colour'])?>"></i><?=e($m['name'])?></button>
<?php endforeach;?>
</div>
<section class="panel timetable-panel">
<h2>Weekly timetable <small>08:30–17:00 · 15-minute intervals</small></h2>
<div class="timetable-scroll">
<div class="timetable-grid">
<div class="timetable-corner">Time</div><?php foreach($daysOfWeek as $number=>$dayName):?><div class="timetable-day" style="grid-column:<?=$number+1?>"><?=$dayName?></div><?php endforeach;?>
<?php foreach(array_slice($timeOptions,0,-1) as $slot=>$time):$row=$slot+2;?><div class="timetable-time" style="grid-row:<?=$row?>"><?=$time?></div><?php foreach($daysOfWeek as $number=>$dayName):?><div class="timetable-cell" style="grid-column:<?=$number+1?>;grid-row:<?=$row?>"></div><?php endforeach;?><?php endforeach;?>
<?php foreach($timetable as $entry):$startParts=explode(':',$entry['start_time']);$endParts=explode(':',$entry['end_time']);$startMinutes=(int)$startParts[0]*60+(int)$startParts[1];$endMinutes=(int)$endParts[0]*60+(int)$endParts[1];$startRow=(int)(($startMinutes-(8*60+30))/15)+2;$span=max(1,(int)(($endMinutes-$startMinutes)/15));?>
<article class="timetable-entry" data-timetable-member="<?=$entry['member_id']?>" style="--person:<?=e($entry['colour'])?>;grid-column:<?=(int)$entry['day_of_week']+1?>;grid-row:<?=$startRow?> / span <?=$span?>">
<strong><?=e($entry['title'])?></strong><span><?=e($entry['member_name'])?> · <?=substr($entry['start_time'],0,5)?>–<?=substr($entry['end_time'],0,5)?></span><?php if($entry['notes']):?><small><?=e($entry['notes'])?></small><?php endif;?>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="timetable_delete"><input type="hidden" name="id" value="<?=$entry['id']?>"><button class="delete" aria-label="Delete timetable entry">×</button></form>
</article>
<?php endforeach;?>
</div>
</div>
<div class="mobile-timetable">
<?php foreach($daysOfWeek as $number=>$dayName):$dayEntries=array_filter($timetable,fn($entry)=>(int)$entry['day_of_week']===$number);?>
<details class="mobile-day" data-timetable-day data-total-entries="<?=count($dayEntries)?>" <?=$number===(int)date('N')?'open':''?>>
<summary><span><?=$dayName?></span><small data-visible-count><?=count($dayEntries)?> <?=count($dayEntries)===1?'entry':'entries'?></small></summary>
<div class="mobile-day-entries">
<?php if(!$dayEntries):?><p class="empty-state">Nothing scheduled.</p><?php endif;?>
<?php if($dayEntries):?><p class="empty-state timetable-filter-empty" hidden>No visible entries.</p><?php endif;?>
<?php foreach($dayEntries as $entry):?>
<article class="mobile-time-entry" data-timetable-member="<?=$entry['member_id']?>" style="--person:<?=e($entry['colour'])?>">
<time><?=substr($entry['start_time'],0,5)?><small>to <?=substr($entry['end_time'],0,5)?></small></time>
<div><strong><?=e($entry['title'])?></strong><span><?=e($entry['member_name'])?></span><?php if($entry['notes']):?><small><?=e($entry['notes'])?></small><?php endif;?></div>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="timetable_delete"><input type="hidden" name="id" value="<?=$entry['id']?>"><button class="delete" aria-label="Delete timetable entry">×</button></form>
</article>
<?php endforeach;?>
</div>
</details>
<?php endforeach;?>
</div>
</section>
<script>
(()=>{const buttons=[...document.querySelectorAll('[data-timetable-filter]')],entries=[...document.querySelectorAll('[data-timetable-member]')];if(!buttons.length)return;let hiddenPeople=[];try{hiddenPeople=JSON.parse(localStorage.getItem('fm-timetable-hidden')||'[]');if(!Array.isArray(hiddenPeople))hiddenPeople=[];}catch(error){hiddenPeople=[];}const hidden=new Set(hiddenPeople.map(String));const apply=()=>{buttons.forEach(button=>{const shown=!hidden.has(button.dataset.timetableFilter);button.classList.toggle('active',shown);button.setAttribute('aria-pressed',shown?'true':'false');});entries.forEach(entry=>{entry.hidden=hidden.has(entry.dataset.timetableMember);});document.querySelectorAll('[data-timetable-day]').forEach(day=>{const visible=[...day.querySelectorAll('.mobile-time-entry')].filter(entry=>!entry.hidden).length;const count=day.querySelector('[data-visible-count]');if(count)count.textContent=visible+' '+(visible===1?'entry':'entries');const empty=day.querySelector('.timetable-filter-empty');if(empty)empty.hidden=visible!==0;});localStorage.setItem('fm-timetable-hidden',JSON.stringify([...hidden]));};buttons.forEach(button=>button.addEventListener('click',()=>{const id=button.dataset.timetableFilter;if(hidden.has(id))hidden.delete(id);else hidden.add(id);apply();}));apply();})();
</script>
<?php
} elseif($page==='wishlist'){
  ensure_wishlist_features();$wishQuery=db()->prepare('SELECT w.*,u.name owner_name FROM wishlist_items w JOIN users u ON u.id=w.owner_user_id WHERE w.claimed_by_user_id IS NULL OR w.owner_user_id=? OR w.claimed_by_user_id=? ORDER BY u.name,w.created_at DESC');$wishQuery->execute([$user['id'],$user['id']]);$rows=$wishQuery->fetchAll();$allTags=[];foreach($rows as $wish)foreach(array_filter(array_map('trim',explode(',',(string)$wish['tags']))) as $tag)$allTags[mb_strtolower($tag)]=$tag;natcasesort($allTags);page_title('Ideas and presents','Family wish lists','Reserve presents privately, then filter and sort everyone’s ideas.');?>
<form method="post" class="quick-form stacked">
<?=csrf_field()?>
<input type="hidden" name="action" value="wish_add">
<label>Wish or item<input name="title" required>
</label>
<label>Link<input name="url" placeholder="https://">
</label>
<label>Price (£)<input name="price" type="number" step="0.01">
</label>
<label class="wide">Notes<textarea name="notes" rows="3" placeholder="Size, colour, model or any other helpful detail"></textarea>
</label>
<label class="wide">Tags<input name="tags" placeholder="Home improvement, Christmas, Kitchen">
</label>
<button class="primary">Add to my list</button>
</form>
<?php if($rows):?><section class="wishlist-tools" aria-label="Filter and sort wish lists"><label>Person<select id="wishOwnerFilter"><option value="all">Everyone</option><?php foreach(array_unique(array_column($rows,'owner_name')) as $owner):?><option value="<?=e(mb_strtolower($owner))?>"><?=e($owner)?></option><?php endforeach;?></select></label><label>Tag<select id="wishTagFilter"><option value="all">All tags</option><?php foreach($allTags as $tagKey=>$tagLabel):?><option value="<?=e($tagKey)?>"><?=e($tagLabel)?></option><?php endforeach;?></select></label><label>Show<select id="wishStatusFilter"><option value="all">All visible wishes</option><option value="available">Available</option><option value="mine">Bought by me</option></select></label><label>Sort by<select id="wishSort"><option value="newest">Newest first</option><option value="name">Name A–Z</option><option value="price-asc">Price low–high</option><option value="price-desc">Price high–low</option></select></label></section><?php endif;?>
<?php foreach(array_unique(array_column($rows,'owner_name')) as $owner):?>
<section class="panel wish-panel" data-wish-owner="<?=e(mb_strtolower($owner))?>">
<h2>
<?=e($owner)?>’s wishes</h2>
<div class="card-grid">
<?php foreach(array_filter($rows,fn($r)=>$r['owner_name']===$owner) as $r):$wishTags=array_filter(array_map('trim',explode(',',(string)$r['tags'])));$tagKeys=array_map('mb_strtolower',$wishTags);?>
<article class="wish-card" data-wish-card data-wish-tags="<?=e(implode('|',$tagKeys))?>" data-wish-name="<?=e(mb_strtolower($r['title']))?>" data-wish-price="<?=e($r['price']??'')?>" data-wish-date="<?=e($r['created_at'])?>" data-wish-status="<?=(int)$r['claimed_by_user_id']===(int)$user['id']?'mine':'available'?>">
<?php if($r['preview_image']):?><a class="wish-preview-image" href="<?=e($r['url'])?>" target="_blank" rel="noopener"><img src="<?=e($r['preview_image'])?>" alt="" loading="lazy" referrerpolicy="no-referrer"></a><?php endif;?>
<div class="wish-card-body">
<h3>
<?=e($r['title'])?>
</h3>
<?php if($r['price']):?>
<strong>£<?=number_format((float)$r['price'],2)?>
</strong>
<?php endif;?>
<p class="wish-notes">
<?=e($r['notes'])?>
</p>
<?php if($r['preview_description']):?><p class="wish-preview-description"><?=e($r['preview_description'])?></p><?php endif;?>
<?php if($wishTags):?><div class="wish-tags"><?php foreach($wishTags as $tag):?><span><?=e($tag)?></span><?php endforeach;?></div><?php endif;?>
<?php if($r['url']):?>
<a class="wish-link" href="<?=e($r['url'])?>" target="_blank" rel="noopener"><?=e($r['preview_title']?:'View item')?> ↗</a>
<form method="post" class="preview-refresh"><?=csrf_field()?><input type="hidden" name="action" value="wish_refresh"><input type="hidden" name="id" value="<?=$r['id']?>"><button type="submit"><?=($r['preview_title']||$r['preview_image'])?'Refresh preview':'Load preview'?></button></form>
<?php endif;?>
<?php if((int)$r['owner_user_id']===(int)$user['id']||(int)$user['is_admin']):?>
<details class="wish-edit"><summary>Edit wish</summary><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="wish_update"><input type="hidden" name="id" value="<?=$r['id']?>"><label>Item<input name="title" value="<?=e($r['title'])?>" required></label><label>Link<input name="url" value="<?=e($r['url'])?>" placeholder="https://"></label><label>Price (£)<input name="price" type="number" step="0.01" value="<?=e($r['price'])?>"></label><label class="wide">Notes<textarea name="notes" rows="3"><?=e($r['notes'])?></textarea></label><label class="wide">Tags<input name="tags" value="<?=e($r['tags'])?>" placeholder="Home improvement, Christmas"></label><button class="primary" type="submit">Save changes</button></form></details>
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="wish_delete">
<input type="hidden" name="id" value="<?=$r['id']?>">
<button class="delete">Remove</button>
</form>
<?php endif;?>
<?php if((int)$r['owner_user_id']!==(int)$user['id']):?>
<form method="post" class="gift-reservation">
<?=csrf_field()?>
<input type="hidden" name="action" value="wish_claim">
<input type="hidden" name="id" value="<?=$r['id']?>">
<label><input type="checkbox" onchange="this.form.submit()" <?=(int)$r['claimed_by_user_id']===(int)$user['id']?'checked':''?>><span>Bought as a gift</span></label>
<?php if((int)$r['claimed_by_user_id']===(int)$user['id']):?><small>Hidden from everyone else. The recipient will not be told.</small><?php endif;?>
</form>
<?php endif;?>
</div>
</article>
<?php endforeach;?>
</div>
</section>
<?php endforeach;?>
<p class="wishlist-empty" id="wishlistEmpty" hidden>No wishes match these filters.</p>
<script>
(()=>{const owner=document.querySelector('#wishOwnerFilter'),tag=document.querySelector('#wishTagFilter'),status=document.querySelector('#wishStatusFilter'),sort=document.querySelector('#wishSort'),panels=[...document.querySelectorAll('[data-wish-owner]')],empty=document.querySelector('#wishlistEmpty');if(!owner)return;const apply=()=>{let visibleTotal=0;panels.forEach(panel=>{const grid=panel.querySelector('.card-grid'),cards=[...panel.querySelectorAll('[data-wish-card]')];cards.sort((a,b)=>{if(sort.value==='name')return a.dataset.wishName.localeCompare(b.dataset.wishName);if(sort.value==='price-asc'||sort.value==='price-desc'){const missing=Number.MAX_SAFE_INTEGER,ap=a.dataset.wishPrice===''?missing:Number(a.dataset.wishPrice),bp=b.dataset.wishPrice===''?missing:Number(b.dataset.wishPrice);return sort.value==='price-asc'?ap-bp:(ap===missing||bp===missing?ap-bp:bp-ap);}return b.dataset.wishDate.localeCompare(a.dataset.wishDate);}).forEach(card=>grid.appendChild(card));let panelVisible=0;cards.forEach(card=>{const tags=(card.dataset.wishTags||'').split('|'),show=(owner.value==='all'||panel.dataset.wishOwner===owner.value)&&(tag.value==='all'||tags.includes(tag.value))&&(status.value==='all'||card.dataset.wishStatus===status.value);card.hidden=!show;if(show)panelVisible++;});panel.hidden=panelVisible===0;visibleTotal+=panelVisible;});empty.hidden=visibleTotal!==0;};[owner,tag,status,sort].forEach(control=>control.addEventListener('change',apply));apply();})();
</script>
<?php
} elseif($page==='admin'){
  require_admin();$users=db()->query('SELECT id,name,email,is_admin FROM users ORDER BY name')->fetchAll();$members=db()->query('SELECT * FROM family_members ORDER BY sort_order')->fetchAll();page_title('Dad controls','Admin','Manage family accounts and Outlook calendar feeds.');?>
<div class="two-col admin-columns">
<section class="panel">
<h2>Add family account</h2>
<form method="post" class="form-grid admin-account-form">
<?=csrf_field()?>
<input type="hidden" name="action" value="admin_user">
<label>Name<input name="name" required>
</label>
<label>Email<input type="email" name="email" required>
</label>
<label>Temporary password<input type="password" name="password" minlength="12" autocomplete="new-password" required>
</label>
<label class="inline">
<input type="checkbox" name="is_admin"> Also an admin</label>
<button class="primary admin-create">Create account</button>
</form>
<h3>Existing accounts</h3>
<?php foreach($users as $u):?>
<div class="admin-row">
<div>
<strong>
<?=e($u['name'])?>
</strong>
<small>
<?=e($u['email'])?>
<?=$u['is_admin']?' · Admin':''?>
</small>
</div>
<form method="post">
<?=csrf_field()?>
<input type="hidden" name="action" value="admin_password">
<input type="hidden" name="id" value="<?=$u['id']?>">
<input type="password" name="password" minlength="12" placeholder="New password" autocomplete="new-password" required>
<button class="button secondary">Reset</button>
</form>
</div>
<?php endforeach;?>
</section>
<section class="panel">
<h2>Add calendar member</h2>
<form method="post" class="member-feed admin-add-member">
<?=csrf_field()?>
<input type="hidden" name="action" value="admin_member_add">
<label>Name<input name="name" required>
</label>
<label>Colour<input type="color" name="colour" value="#4f7ddd">
</label>
<label>Private ICS feed<input type="url" name="ics_url" autocomplete="off" spellcheck="false">
</label>
<label>Order<input type="number" name="sort_order" value="10">
</label>
<button class="primary">Add member</button>
</form>
<h2>Calendar feeds</h2>
<?php foreach($members as $m):?>
<div class="member-feed-wrap">
<form method="post" class="member-feed">
<?=csrf_field()?>
<input type="hidden" name="action" value="admin_member">
<input type="hidden" name="id" value="<?=$m['id']?>">
<label>Name<input name="name" value="<?=e($m['name'])?>" required>
</label>
<label>Colour<input type="color" name="colour" value="<?=e($m['colour'])?>">
</label>
<label>Private ICS feed<input type="url" name="ics_url" placeholder="Paste a new link to replace" autocomplete="off" spellcheck="false">
</label>
<input type="hidden" name="sort_order" value="<?=$m['sort_order']?>">
<button class="button secondary">Save</button>
</form>
<form method="post" onsubmit="return confirm('Remove this member and their cached events?')">
<?=csrf_field()?>
<input type="hidden" name="action" value="admin_member_delete">
<input type="hidden" name="id" value="<?=$m['id']?>">
<button class="button danger-button">Remove member</button>
</form>
</div>
<?php endforeach;?>
</section>
</div>
<?php
} else { http_response_code(404);page_title('Not found','Page not found'); }
page_footer();
