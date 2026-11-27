<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/sync-lib.php';
try { $result=sync_all_calendars_detailed(); echo date('c')." synced {$result['total']} calendar events\n";if($result['error'])fwrite(STDERR,$result['error']."\n");foreach($result['reports'] as $report)echo $report['name'].': '.($report['error']??($report['count'].' events loaded'))."\n"; }
catch(Throwable $e){fwrite(STDERR,date('c').' '.$e->getMessage()."\n");exit(1);}
