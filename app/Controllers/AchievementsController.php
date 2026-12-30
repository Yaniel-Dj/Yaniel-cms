<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\View;
use Yaniel\Models\AchievementsRepository;
use Yaniel\Support\ArmoryPresenter;
final class AchievementsController
{
 private const PER_PAGE=25;
 public function index():void {
  $search=trim((string)($_GET['search']??''));$search=function_exists('mb_substr')?mb_substr($search,0,60,'UTF-8'):substr($search,0,60);
  $class=max(0,(int)($_GET['class']??0));if(!in_array($class,[0,1,2,3,4,5,6,7,8,9,11],true))$class=0;
  $faction=(string)($_GET['faction']??'');if(!in_array($faction,['','alliance','horde'],true))$faction='';
  $page=max(1,(int)($_GET['page']??1));$repo=new AchievementsRepository();$source=$repo->sourceInfo();
  $summary=['characters'=>0,'points'=>0,'completions'=>0];$rows=[];$top=[];$total=0;$pages=1;$error='';
  if(!empty($source['available']))try{
   $summary=$repo->summary();$total=$repo->countLeaderboard($search,$class,$faction);$pages=max(1,(int)ceil($total/self::PER_PAGE));$page=min($page,$pages);
   $rows=$repo->leaderboard($search,$class,$faction,self::PER_PAGE,($page-1)*self::PER_PAGE);$top=$repo->leaderboard('',0,'',3,0);
  }catch(Throwable $e){error_log('[achievements] '.$e->getMessage());$error='No se pudo consultar el ranking. Revisa los permisos de lectura de characters y world y la estructura de las tablas de logros.';$summary=['characters'=>0,'points'=>0,'completions'=>0];$rows=[];$top=[];$total=0;$pages=1;$page=1;}
  else $error=(string)($source['message']??'No se encontró una fuente de puntos de logros.');
  $query=[];if($search!=='')$query['search']=$search;if($class>0)$query['class']=$class;if($faction!=='')$query['faction']=$faction;
  $classes=[];foreach([1,2,3,4,5,6,7,8,9,11] as $id)$classes[$id]=ArmoryPresenter::className($id);
  View::render('achievements/index',['pageTitle'=>'Logros del reino','pageStylesheets'=>['/assets/css/achievements.css'],'summary'=>$summary,'characters'=>$rows,'topCharacters'=>$top,'search'=>$search,'classFilter'=>$class,'factionFilter'=>$faction,'currentPage'=>$page,'totalPages'=>$pages,'totalCharacters'=>$total,'query'=>$query,'sourceInfo'=>$source,'error'=>$error,'classes'=>$classes]);
 }
}
