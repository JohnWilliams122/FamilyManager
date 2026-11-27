<?php
require_once dirname(__DIR__).'/bootstrap.php';

function ics_unfold(string $text): string { return preg_replace("/\r?\n[ \t]/",'', $text) ?? $text; }
function ics_value(array $lines,string $name): ?string { foreach($lines as $line){$line=ltrim($line,"\r\n");if(preg_match('/^'.preg_quote($name,'/').'(?:;[^:]*)?:(.*)$/i',$line,$m))return $m[1];}return null; }
function ics_values(array $lines,string $name): array { $values=[];foreach($lines as $line){$line=ltrim($line,"\r\n");if(preg_match('/^'.preg_quote($name,'/').'(?:;[^:]*)?:(.*)$/i',$line,$m))foreach(explode(',',$m[1]) as $value)if(trim($value)!=='')$values[]=trim($value);}return $values; }
function ics_clean(?string $value): string { return str_replace(['\\n','\\,','\\;','\\\\'],[' · ',',',';','\\'],$value??''); }
function ics_date(?string $raw): ?DateTimeImmutable {
  if(!$raw)return null;$raw=trim($raw);$london=new DateTimeZone('Europe/London');
  if(preg_match('/^\d{8}$/',$raw))return DateTimeImmutable::createFromFormat('!Ymd',$raw,$london)?:null;
  foreach(['!Ymd\THis\Z','!Ymd\THi\Z'] as $format){$date=DateTimeImmutable::createFromFormat($format,$raw,new DateTimeZone('UTC'));if($date)return $date->setTimezone($london);}
  foreach(['!Ymd\THis','!Ymd\THi'] as $format){$date=DateTimeImmutable::createFromFormat($format,$raw,$london);if($date)return $date;}
  if(preg_match('/^\d{8}T\d{6}[+-]\d{4}$/',$raw)){$date=DateTimeImmutable::createFromFormat('!Ymd\THisO',$raw);return $date?$date->setTimezone($london):null;}
  return null;
}
function ics_rule(?string $raw): array { $rule=[];foreach(explode(';',$raw??'') as $part){if(!str_contains($part,'='))continue;[$key,$value]=array_map('trim',explode('=',$part,2));if($key!=='')$rule[strtoupper($key)]=$value;}return $rule; }
function ics_week_start(DateTimeImmutable $date,string $weekStart): DateTimeImmutable { $numbers=['MO'=>1,'TU'=>2,'WE'=>3,'TH'=>4,'FR'=>5,'SA'=>6,'SU'=>7];$wanted=$numbers[$weekStart]??1;$back=((int)$date->format('N')-$wanted+7)%7;return $date->modify("-{$back} days")->setTime(0,0); }
function ics_weekly_occurrences(array $event,array $lines,DateTimeImmutable $windowStart,DateTimeImmutable $windowEnd): array {
  $rule=ics_rule(ics_value($lines,'RRULE'));if(($rule['FREQ']??'')!=='WEEKLY')return [$event];
  $interval=max(1,(int)($rule['INTERVAL']??1));$count=isset($rule['COUNT'])?max(1,(int)$rule['COUNT']):null;$until=ics_date($rule['UNTIL']??null);$weekStart=strtoupper($rule['WKST']??'MO');
  $dayNumbers=['MO'=>1,'TU'=>2,'WE'=>3,'TH'=>4,'FR'=>5,'SA'=>6,'SU'=>7];$byDays=[];foreach(explode(',',$rule['BYDAY']??'') as $day){$day=preg_replace('/^[+-]?\d+/','',strtoupper(trim($day)));if(isset($dayNumbers[$day]))$byDays[]=$dayNumbers[$day];}if(!$byDays)$byDays=[(int)$event['start']->format('N')];
  $excluded=[];foreach(ics_values($lines,'EXDATE') as $raw){$date=ics_date($raw);if($date)$excluded[$date->format('Y-m-d H:i:s')]=true;}
  $base=$event['start'];$baseWeek=ics_week_start($base,$weekStart);$duration=max(0,$event['end']->getTimestamp()-$base->getTimestamp());$results=[];$seen=0;$iterations=0;
  for($day=$base->setTime(0,0);$day<=$windowEnd&&$iterations<10000;$day=$day->modify('+1 day'),$iterations++){
    if(!in_array((int)$day->format('N'),$byDays,true))continue;$candidate=$day->setTime((int)$base->format('H'),(int)$base->format('i'),(int)$base->format('s'));if($candidate<$base)continue;
    $weeks=intdiv((int)$baseWeek->diff(ics_week_start($candidate,$weekStart))->format('%a'),7);if($weeks%$interval!==0)continue;if($until&&$candidate>$until)break;$seen++;if($count!==null&&$seen>$count)break;if($candidate<$windowStart||isset($excluded[$candidate->format('Y-m-d H:i:s')]))continue;
    $occurrence=$event;$occurrence['uid']=$event['uid'].'#'.$candidate->format('Ymd\THis');$occurrence['start']=$candidate;$occurrence['end']=$candidate->setTimestamp($candidate->getTimestamp()+$duration);$results[]=$occurrence;
  }
  return $results;
}
function parse_ics(string $text): array {
  $events=[];$windowStart=(new DateTimeImmutable('now',new DateTimeZone('Europe/London')))->modify('-60 days');$windowEnd=$windowStart->modify('+18 months +60 days');$text=ics_unfold(preg_replace('/^\xEF\xBB\xBF/','',$text)??$text);preg_match_all('/BEGIN:VEVENT\s*(.*?)\s*END:VEVENT/is',$text,$blocks);
  foreach($blocks[1]??[] as $body){$lines=preg_split('/\r\n|\n|\r/',$body)?:[];if(strtoupper(ics_value($lines,'STATUS')??'')==='CANCELLED')continue;$rawStart=ics_value($lines,'DTSTART');$start=ics_date($rawStart);if(!$start)continue;$end=ics_date(ics_value($lines,'DTEND'))??$start;$location=ics_clean(ics_value($lines,'LOCATION'));if(preg_match('/teams\.microsoft\.com|microsoft teams meeting/i',$location))$location='';$event=['uid'=>ics_clean(ics_value($lines,'UID'))?:hash('sha256',$body),'title'=>ics_clean(ics_value($lines,'SUMMARY'))?:'Busy','location'=>$location,'start'=>$start,'end'=>$end,'all_day'=>!str_contains($rawStart??'','T')];foreach(ics_weekly_occurrences($event,$lines,$windowStart,$windowEnd) as $occurrence)$events[]=$occurrence;}return $events;
}
function download_ics(string $url): array {
  $url=trim((string)preg_replace('/^webcal:/i','https:',$url));
  if(!filter_var($url,FILTER_VALIDATE_URL)||!preg_match('/^https?:\/\//i',$url))return [null,'The saved feed is not a valid web address.'];
  if(function_exists('curl_init')){
    $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>5,CURLOPT_CONNECTTIMEOUT=>12,CURLOPT_TIMEOUT=>35,CURLOPT_HTTP_VERSION=>CURL_HTTP_VERSION_1_1,CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 FamilyManager/1.3',CURLOPT_HTTPHEADER=>['Accept: text/calendar, text/plain;q=0.9, */*;q=0.1','Expect:','Connection: close']]);
    $body=curl_exec($ch);$error=curl_error($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($status===417){
      $context=stream_context_create(['http'=>['method'=>'GET','timeout'=>35,'follow_location'=>1,'max_redirects'=>5,'ignore_errors'=>true,'protocol_version'=>1.0,'user_agent'=>'Mozilla/5.0 FamilyManager/1.4','header'=>"Accept: text/calendar\r\nConnection: close\r\n"]]);
      $fallback=@file_get_contents($url,false,$context);$headers=$http_response_header??[];$fallbackStatus=0;if(isset($headers[0])&&preg_match('/\s(\d{3})\s/',$headers[0],$m))$fallbackStatus=(int)$m[1];
      if($fallback!==false&&$fallbackStatus>=200&&$fallbackStatus<300){$body=$fallback;$status=$fallbackStatus;$error='';}
    }
    if($body===false)return [null,'Calendar download failed: '.($error?:'unknown connection error')];
    if($status<200||$status>=300)return [null,"Calendar provider returned HTTP {$status} after both download methods (v1.4)."];
  }else{
    $context=stream_context_create(['http'=>['timeout'=>35,'follow_location'=>1,'max_redirects'=>5,'ignore_errors'=>true,'user_agent'=>'Williams Family Manager/1.1','header'=>"Accept: text/calendar, text/plain;q=0.9, */*;q=0.1\r\n"]]);
    $body=@file_get_contents($url,false,$context);$headers=$http_response_header??[];$status=0;if(isset($headers[0])&&preg_match('/\s(\d{3})\s/',$headers[0],$m))$status=(int)$m[1];
    if($body===false)return [null,'Calendar download failed. Ask the host to enable PHP cURL or allow_url_fopen.'];
    if($status&&($status<200||$status>=300))return [null,"Calendar provider returned HTTP {$status}."];
  }
  $body=(string)$body;
  if(!str_contains($body,'BEGIN:VCALENDAR'))return [null,'The address did not return an ICS calendar. In Outlook, copy the ICS link—not the HTML link.'];
  return [$body,null];
}
function sync_all_calendars_detailed(): array {
  $pdo=db();$members=$pdo->query("SELECT id,name,ics_url FROM family_members WHERE active=1 AND ics_url IS NOT NULL AND ics_url<>''")->fetchAll();$total=0;$reports=[];
  if(!$members)return ['total'=>0,'reports'=>[],'error'=>'No calendar feeds are connected.'];
  foreach($members as $member){
    [$ics,$error]=download_ics((string)$member['ics_url']);
    if($error){$reports[]=['name'=>$member['name'],'count'=>0,'error'=>$error];continue;}
    $eventBlocks=preg_match_all('/BEGIN:VEVENT/i',(string)$ics);$events=parse_ics((string)$ics);if(!$events){$reports[]=['name'=>$member['name'],'count'=>0,'error'=>$eventBlocks===0?'The published calendar contains no events. Check that Outlook published the correct calendar with “Can view all details”.':"The feed contains {$eventBlocks} event(s), but their Outlook date format could not be read."];continue;}
    $pdo->beginTransaction();$count=0;
    try{$pdo->prepare('DELETE FROM calendar_events WHERE member_id=? AND starts_at>=DATE_SUB(NOW(),INTERVAL 60 DAY)')->execute([$member['id']]);$q=$pdo->prepare('INSERT IGNORE INTO calendar_events(member_id,external_uid,title,location,starts_at,ends_at,all_day) VALUES(?,?,?,?,?,?,?)');foreach($events as $e){if($e['end']<new DateTimeImmutable('-60 days')||$e['start']>new DateTimeImmutable('+18 months'))continue;$q->execute([$member['id'],$e['uid'],$e['title'],$e['location']?:null,$e['start']->format('Y-m-d H:i:s'),$e['end']->format('Y-m-d H:i:s'),$e['all_day']?1:0]);$count++;}$pdo->commit();}
    catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$reports[]=['name'=>$member['name'],'count'=>0,'error'=>'Database update failed: '.$e->getMessage()];continue;}
    $total+=$count;$reports[]=['name'=>$member['name'],'count'=>$count,'error'=>null];
  }
  return ['total'=>$total,'reports'=>$reports,'error'=>null];
}
function sync_all_calendars(): int {
  return (int)sync_all_calendars_detailed()['total'];
}
