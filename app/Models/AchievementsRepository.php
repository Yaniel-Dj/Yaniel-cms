<?php
declare(strict_types=1);
namespace Yaniel\Models;
use PDO;
use RuntimeException;
use Yaniel\Core\Database;
use Yaniel\Core\Env;
use Yaniel\Core\GameCoreSchema;
final class AchievementsRepository
{
 private ?array $source=null;
 private ?string $rankedSql=null;
 public function sourceInfo():array {
  try{$s=$this->resolveSource();return ['available'=>true,'table'=>$s['table'],'complete'=>$s['complete'],'message'=>$s['complete']?'Puntos leídos desde world.achievement.':'Aviso: world.achievement_dbc puede contener solo logros añadidos o sobrescritos; el ranking podría no incluir todos los puntos del DBC oficial.'];}
  catch(RuntimeException $e){return ['available'=>false,'table'=>null,'complete'=>false,'message'=>$e->getMessage()];}
 }
 public function summary():array {
  $sql='SELECT COUNT(*) AS characters,COALESCE(SUM(total_points),0) AS points,COALESCE(SUM(achievement_count),0) AS completions FROM ('.$this->rankedSql().') ranked';
  $r=Database::connection('characters')->query($sql)->fetch()?:[];
  return ['characters'=>(int)($r['characters']??0),'points'=>(int)($r['points']??0),'completions'=>(int)($r['completions']??0)];
 }
 public function countLeaderboard(string $search='',int $class=0,string $faction=''):int {
  [$where,$params]=$this->filters($search,$class,$faction);
  $s=Database::connection('characters')->prepare('SELECT COUNT(*) FROM ('.$this->rankedSql().') ranked'.$where);
  $s->execute($params);return (int)$s->fetchColumn();
 }
 public function leaderboard(string $search='',int $class=0,string $faction='',int $limit=25,int $offset=0):array {
  [$where,$params]=$this->filters($search,$class,$faction);$limit=max(1,min(100,$limit));$offset=max(0,$offset);
  $sql='SELECT ranked.guid,ranked.name,ranked.race,ranked.class,ranked.gender,ranked.level,ranked.online,ranked.achievement_count,ranked.mapped_achievement_count,ranked.total_points FROM ('.$this->rankedSql().') ranked'.$where.' ORDER BY ranked.total_points DESC,ranked.achievement_count DESC,ranked.name ASC LIMIT ? OFFSET ?';
  $s=Database::connection('characters')->prepare($sql);$p=1;
  foreach($params as $v)$s->bindValue($p++,$v,is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
  $s->bindValue($p++,$limit,PDO::PARAM_INT);$s->bindValue($p,$offset,PDO::PARAM_INT);$s->execute();return $s->fetchAll();
 }
 private function rankedSql():string {
  if($this->rankedSql!==null)return $this->rankedSql;
  $source=$this->resolveSource();$db=Database::connection('characters');
  $cc=GameCoreSchema::tableColumns($db,'characters');$ec=GameCoreSchema::tableColumns($db,'character_achievement');
  foreach(['guid','name','race','class','level'] as $n)if(!isset($cc[$n]))throw new RuntimeException('La tabla characters no contiene las columnas necesarias para mostrar el ranking de logros.');
  foreach(['guid','achievement'] as $n)if(!isset($ec[$n]))throw new RuntimeException('La tabla character_achievement no coincide con el esquema WotLK esperado.');
  $world=Env::required('DB_WORLD_DATABASE');if(!preg_match('/^[A-Za-z0-9_]+$/',$world))throw new RuntimeException('El nombre de la base world no es válido en la configuración del CMS.');
  $q=chr(96);$c=static fn(string $x):string=>'c.'.$q.$x.$q;$ca=static fn(string $x):string=>'ca.'.$q.$x.$q;$ap=static fn(string $x):string=>'ap.'.$q.$x.$q;
  $gender=isset($cc['gender'])?$c($cc['gender']):'0';$online=isset($cc['online'])?$c($cc['online']):'0';$opt='';
  if(isset($cc['gender']))$opt.=', '.$c($cc['gender']);if(isset($cc['online']))$opt.=', '.$c($cc['online']);
  $id=$source['id_column'];$points=$source['points_column'];$table=$source['table'];
  $this->rankedSql='SELECT '.$c($cc['guid']).' AS guid,'.$c($cc['name']).' AS name,'.$c($cc['race']).' AS race,'.$c($cc['class']).' AS class,'.$gender.' AS gender,'.$c($cc['level']).' AS level,'.$online.' AS online,COUNT('.$ca($ec['achievement']).') AS achievement_count,COUNT('.$ap($id).') AS mapped_achievement_count,COALESCE(SUM('.$ap($points).'),0) AS total_points FROM characters c INNER JOIN character_achievement ca ON '.$ca($ec['guid']).'='.$c($cc['guid']).' LEFT JOIN '.$q.$world.$q.'.'.$q.$table.$q.' ap ON '.$ap($id).'='.$ca($ec['achievement']).' GROUP BY '.$c($cc['guid']).','.$c($cc['name']).','.$c($cc['race']).','.$c($cc['class']).','.$c($cc['level']).$opt.' HAVING COALESCE(SUM('.$ap($points).'),0)>0';
  return $this->rankedSql;
 }
 private function resolveSource():array {
  if($this->source!==null)return $this->source;
  $ch=Database::connection('characters');
  if(!GameCoreSchema::hasTable($ch,'character_achievement'))throw new RuntimeException('No se encontró characters.character_achievement. Comprueba que el reino tenga habilitado el sistema de logros WotLK.');
  $world=Database::connection('world');
  foreach(['achievement','achievement_dbc'] as $table){
   if(!GameCoreSchema::hasTable($world,$table))continue;
   $cols=GameCoreSchema::tableColumns($world,$table);$id=$cols['id']??null;$points=$cols['points']??null;
   if($id===null||$points===null)continue;
   $this->source=['table'=>$table,'id_column'=>$id,'points_column'=>$points,'complete'=>$table==='achievement'];return $this->source;
  }
  throw new RuntimeException('No se encontró una tabla de puntos compatible en world. El módulo original utiliza world.achievement con las columnas id y points. Para calcular el ranking completo también se puede preparar un catálogo local a partir de Achievement.dbc; no se modificarán las bases del emulador.');
 }
 private function filters(string $search,int $class,string $faction):array {
  $w=[];$p=[];$search=trim($search);
  if($search!==''){$w[]='ranked.name LIKE ?';$p[]='%'.$search.'%';}
  if(in_array($class,[1,2,3,4,5,6,7,8,9,11],true)){$w[]='ranked.class = ?';$p[]=$class;}
  if($faction==='alliance')$w[]='ranked.race IN (1,3,4,7,11)';elseif($faction==='horde')$w[]='ranked.race IN (2,5,6,8,10)';
  return [$w?' WHERE '.implode(' AND ',$w):'',$p];
 }
}
