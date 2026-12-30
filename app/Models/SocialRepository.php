<?php
declare(strict_types=1);
namespace Yaniel\Models;
use PDO;
use Yaniel\Core\Database;
use Yaniel\Services\ProfileAvatarCatalog;
use Yaniel\Services\SocialRank;
final class SocialRepository {
 private PDO $pdo; private AccountRepository $accounts; private AccountProfileRepository $profiles;
 public function __construct(){$this->pdo=Database::connection('shop');$this->accounts=new AccountRepository();$this->profiles=new AccountProfileRepository();}
 public function friendsFor(int $id):array{$q=$this->pdo->prepare("SELECT CASE WHEN requester_account_id=? THEN recipient_account_id ELSE requester_account_id END FROM web_account_friendships WHERE status='accepted' AND (requester_account_id=? OR recipient_account_id=?) ORDER BY updated_at DESC");$q->execute([$id,$id,$id]);return $this->hydrate($q->fetchAll(PDO::FETCH_COLUMN));}
 public function incomingFor(int $id):array{$q=$this->pdo->prepare("SELECT requester_account_id FROM web_account_friendships WHERE recipient_account_id=? AND status='pending' ORDER BY created_at DESC");$q->execute([$id]);return $this->hydrate($q->fetchAll(PDO::FETCH_COLUMN));}
 public function search(string $term,int $id):array{$out=[];foreach($this->accounts->listUsers($term,15,0) as $row){$other=(int)$row['id'];if($other!==$id)$out[]=$this->hydrateOne($other,$row);}return $out;}
 public function send(int $from,int $to):void{
  if($to<1||$from===$to)throw new \RuntimeException('No puedes enviarte una solicitud a ti mismo.');
  $account=$this->accounts->findById($to);if(!$account)throw new \RuntimeException('No se encontró esa cuenta.');
  $q=$this->pdo->prepare('SELECT status,requester_account_id,recipient_account_id FROM web_account_friendships WHERE (requester_account_id=? AND recipient_account_id=?) OR (requester_account_id=? AND recipient_account_id=?) LIMIT 1');$q->execute([$from,$to,$to,$from]);$old=$q->fetch(PDO::FETCH_ASSOC);
  if($old){if($old['status']==='pending'&&(int)$old['requester_account_id']===$to){$this->accept($from,$to);return;}throw new \RuntimeException('Ya existe una solicitud o amistad con esa cuenta.');}
  $q=$this->pdo->prepare("INSERT INTO web_account_friendships(requester_account_id,recipient_account_id,status) VALUES(?,?,'pending')");$q->execute([$from,$to]);
 }
 public function accept(int $recipient,int $requester):void{$q=$this->pdo->prepare("UPDATE web_account_friendships SET status='accepted' WHERE requester_account_id=? AND recipient_account_id=? AND status='pending'");$q->execute([$requester,$recipient]);if($q->rowCount()!==1)throw new \RuntimeException('La solicitud ya no está disponible.');}
 public function reject(int $recipient,int $requester):void{$q=$this->pdo->prepare("DELETE FROM web_account_friendships WHERE requester_account_id=? AND recipient_account_id=? AND status='pending'");$q->execute([$requester,$recipient]);}
 public function remove(int $id,int $other):void{$q=$this->pdo->prepare("DELETE FROM web_account_friendships WHERE status='accepted' AND ((requester_account_id=? AND recipient_account_id=?) OR (requester_account_id=? AND recipient_account_id=?))");$q->execute([$id,$other,$other,$id]);}
 private function hydrate(array $ids):array{$out=[];foreach($ids as $id){$id=(int)$id;$a=$this->accounts->findById($id);if($a)$out[]=$this->hydrateOne($id,$a);}return $out;}
 private function hydrateOne(int $id,array $account):array{$stored=$this->profiles->avatarFor($id);$preset=ProfileAvatarCatalog::filenameFromStored($stored);$avatar=$preset!==null&&is_file(YANIEL_ROOT.'/assets/images/profiles/'.$preset)?'/assets/images/profiles/'.rawurlencode($preset):'/assets/images/profiles/'.ProfileAvatarCatalog::DEFAULT_FILENAME;return ['id'=>$id,'name'=>$this->profiles->displayNameFor($id)??(string)($account['username']??'Jugador'),'avatar_url'=>$avatar,'rank'=>SocialRank::forAccount($id)];}
}