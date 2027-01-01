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
 public function areFriends(int $first,int $second):bool{
  if($first<1||$second<1||$first===$second)return false;
  $q=$this->pdo->prepare("SELECT 1 FROM web_account_friendships WHERE status='accepted' AND ((requester_account_id=? AND recipient_account_id=?) OR (requester_account_id=? AND recipient_account_id=?)) LIMIT 1");
  $q->execute([$first,$second,$second,$first]);
  return (bool)$q->fetchColumn();
 }
 public function relationshipStatus(int $viewer,int $profile):string{
  if($viewer<1)return 'guest';
  if($viewer===$profile)return 'self';
  $q=$this->pdo->prepare('SELECT status,requester_account_id FROM web_account_friendships WHERE (requester_account_id=? AND recipient_account_id=?) OR (requester_account_id=? AND recipient_account_id=?) LIMIT 1');
  $q->execute([$viewer,$profile,$profile,$viewer]);
  $row=$q->fetch(PDO::FETCH_ASSOC);
  if(!$row)return 'none';
  if(($row['status']??'')==='accepted')return 'friends';
  return (int)$row['requester_account_id']===$viewer?'request_sent':'request_received';
 }
 public function accept(int $recipient,int $requester):void{$q=$this->pdo->prepare("UPDATE web_account_friendships SET status='accepted' WHERE requester_account_id=? AND recipient_account_id=? AND status='pending'");$q->execute([$requester,$recipient]);if($q->rowCount()!==1)throw new \RuntimeException('La solicitud ya no está disponible.');}
 public function reject(int $recipient,int $requester):void{$q=$this->pdo->prepare("DELETE FROM web_account_friendships WHERE requester_account_id=? AND recipient_account_id=? AND status='pending'");$q->execute([$requester,$recipient]);}
 public function remove(int $id,int $other):void{$q=$this->pdo->prepare("DELETE FROM web_account_friendships WHERE status='accepted' AND ((requester_account_id=? AND recipient_account_id=?) OR (requester_account_id=? AND recipient_account_id=?))");$q->execute([$id,$other,$other,$id]);}
 private function hydrate(array $ids):array{
  $out=[];
  foreach($ids as $id){
   $id=(int)$id;
   if($id<=0)continue;
   try{
    $account=$this->accounts->findById($id)??[];
   }catch(\\Throwable $error){
    // Friendship rows live in the CMS database. An auth-database outage should
    // not hide existing friends or prevent their private conversations.
    error_log('[social:account-fallback] account=' . $id . ' ' . $error->getMessage());
    $account=[];
   }
   $out[]=$this->hydrateOne($id,$account);
  }
  return $out;
 }
 private function hydrateOne(int $id,array $account):array{
  $name = trim((string)($account['username'] ?? 'Jugador'));
  if ($name === '') $name = 'Jugador #' . $id;
  $avatarUrl = '/assets/images/profiles/default.png';
  $avatarFrame = 'marco-legendario';

  // Public profile decoration is optional for the messaging/friendship system.
  // A missing profile migration must not prevent accepted friends from chatting.
  try {
   $stored = $this->profiles->avatarFor($id);
   $displayName = $this->profiles->displayNameFor($id);
   if (is_string($displayName) && trim($displayName) !== '') $name = trim($displayName);
   $avatarUrl = $this->profiles->avatarUrlFor($id, $stored);
   $avatarFrame = $this->profiles->frameFor($id);
  } catch (\\Throwable $error) {
   error_log('[social:profile-fallback] account=' . $id . ' ' . $error->getMessage());
  }

  $badges=SocialRank::allForAccount($id);
  return [
   'id'=>$id,
   'name'=>$name,
   'avatar_url'=>$avatarUrl,
   'avatar_frame'=>$avatarFrame,
   'rank'=>$badges[0]??null,
   'ranks'=>$badges
  ];
 }
}