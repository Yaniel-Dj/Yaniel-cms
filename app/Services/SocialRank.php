<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\AccountRepository;
final class SocialRank {
 public static function forAccount(int $id): array {
  $gm=0; try{$gm=(new AccountRepository())->gmLevel($id);}catch(Throwable $e){error_log('[social-rank:gm] '.$e->getMessage());}
  if($gm>=4)return self::make('administrator','ADMINISTRADOR');
  if($gm===3)return self::make('gm-3','GM NIVEL 3');
  if($gm===2)return self::make('gm-2','GM NIVEL 2');
  if($gm===1)return self::make('gm-1','GM NIVEL 1');
  try{$q=Database::connection('shop')->prepare('SELECT rank_key FROM web_account_social_profiles WHERE account_id=? LIMIT 1');$q->execute([$id]);$key=(string)($q->fetchColumn()?:'player');if($key==='vip')return self::make('vip','VIP');if($key==='ultravip')return self::make('ultravip','ULTRAVIP');}catch(Throwable $e){error_log('[social-rank:profile] '.$e->getMessage());}
  return self::make('player','JUGADOR');
 }
 private static function make(string $key,string $label):array {\n  $images = [\n   'administrator' => '/assets/images/social-ranks/administrador-brillos.gif',\n   'gm-1' => '/assets/images/social-ranks/gm-nivel-1-brillos.gif',\n   'gm-2' => '/assets/images/social-ranks/gm-nivel-2-brillos.gif',\n   'gm-3' => '/assets/images/social-ranks/gm-nivel-3-brillos.gif',\n   'vip' => '/assets/images/social-ranks/vip-brillos.gif',\n  ];\n  return ['key'=>$key,'label'=>$label,'class'=>'yaniel-rank yaniel-rank--'.$key,'image'=>$images[$key] ?? null];\n }
}