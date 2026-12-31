<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\{Auth,Flash,Guard,Http,View};
use Yaniel\Models\SocialRepository;
final class FriendsController {
 public function index():void{Guard::login();$r=new SocialRepository();$id=(int)Auth::id();$term=trim((string)($_GET['buscar']??''));View::render('social/friends',['pageTitle'=>'Amigos','pageStylesheets'=>['/assets/css/social-friends.css'],'friends'=>$r->friendsFor($id),'incoming'=>$r->incomingFor($id),'results'=>$term!==''?$r->search($term,$id):[],'search'=>$term,'flash'=>Flash::take()]);}
 public function action():void{Guard::login();Guard::post();$r=new SocialRepository();$id=(int)Auth::id();$target=max(0,(int)($_POST['friend_id']??0));$action=(string)($_POST['social_action']??'');try{if($action==='add'){$r->send($id,$target);$m='Solicitud de amistad enviada.';}elseif($action==='accept'){$r->accept($id,$target);$m='Ahora son amigos.';}elseif($action==='reject'){$r->reject($id,$target);$m='Solicitud rechazada.';}elseif($action==='remove'){$r->remove($id,$target);$m='Amistad eliminada.';}else throw new \RuntimeException('Acción no válida.');Flash::set('success',$m);}catch(Throwable $e){error_log('[friends:action] '.$e->getMessage());Flash::set('error',$e instanceof \RuntimeException && !$e instanceof \PDOException?$e->getMessage():'No se pudo completar la acción.');}Http::redirect('/amigos');}
}