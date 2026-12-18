<?php
declare(strict_types=1);
namespace Yaniel\Services;

use RuntimeException;
use Yaniel\Core\Database;

final class TeleportAdminService
{
    public function all(): array
    {
        return Database::connection('shop')->query('SELECT * FROM web_teleport_destinations ORDER BY sort_order ASC,name_es ASC')->fetchAll();
    }

    public function save(array $input): void
    {
        $id=(int)($input['id']??0);
        $name=trim((string)($input['name_es']??''));
        $nameEn=trim((string)($input['name_en']??''));
        $slug=strtolower(trim((string)($input['slug']??'')));
        $map=(int)($input['map_id']??-1);
        $x=filter_var($input['position_x']??null,FILTER_VALIDATE_FLOAT);
        $y=filter_var($input['position_y']??null,FILTER_VALIDATE_FLOAT);
        $z=filter_var($input['position_z']??null,FILTER_VALIDATE_FLOAT);
        $o=filter_var($input['orientation']??'0',FILTER_VALIDATE_FLOAT);
        $gold=(int)($input['price_gold']??0);
        $faction=(int)($input['faction']??0);
        $sort=(int)($input['sort_order']??0);
        if($name==='' || mb_strlen($name)>80 || mb_strlen($nameEn)>80) throw new RuntimeException('Escribe un nombre válido para el destino.');
        if(!preg_match('/^[a-z0-9-]{2,80}$/',$slug)) throw new RuntimeException('El identificador debe usar minúsculas, números y guiones.');
        if($map<0 || $map>65535 || $x===false || $y===false || $z===false || $o===false) throw new RuntimeException('El mapa o las coordenadas no son válidos.');
        if(!is_finite((float)$x)||!is_finite((float)$y)||!is_finite((float)$z)||!is_finite((float)$o)) throw new RuntimeException('Las coordenadas deben ser números finitos.');
        if($gold<1 || $gold>429496 || !in_array($faction,[0,1,2],true)) throw new RuntimeException('El precio o la facción no son válidos.');
        $pdo=Database::connection('shop');
        $values=[$name,$nameEn!==''?$nameEn:null,$slug,$map,(float)$x,(float)$y,(float)$z,(float)$o,$gold*10000,$faction,$sort,!empty($input['active'])?1:0];
        if($id>0) {
            $stmt=$pdo->prepare('UPDATE web_teleport_destinations SET name_es=?,name_en=?,slug=?,map_id=?,position_x=?,position_y=?,position_z=?,orientation=?,price_copper=?,faction=?,sort_order=?,active=? WHERE id=?');
            $stmt->execute([...$values,$id]);
            if($stmt->rowCount()===0) {
                $check=$pdo->prepare('SELECT id FROM web_teleport_destinations WHERE id=?');$check->execute([$id]);
                if(!$check->fetchColumn()) throw new RuntimeException('No se encontró el destino que intentas editar.');
            }
        } else {
            $stmt=$pdo->prepare('INSERT INTO web_teleport_destinations (name_es,name_en,slug,map_id,position_x,position_y,position_z,orientation,price_copper,faction,sort_order,active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute($values);
        }
    }

    public function toggle(int $id): void
    {
        if($id<=0) throw new RuntimeException('ID de destino no válido.');
        $stmt=Database::connection('shop')->prepare('UPDATE web_teleport_destinations SET active=1-active WHERE id=?');
        $stmt->execute([$id]);
        if($stmt->rowCount()!==1) throw new RuntimeException('No se encontró el destino.');
    }

    public function delete(int $id): void
    {
        if($id<=0) throw new RuntimeException('ID de destino no válido.');
        $stmt=Database::connection('shop')->prepare('DELETE FROM web_teleport_destinations WHERE id=?');
        $stmt->execute([$id]);
        if($stmt->rowCount()!==1) throw new RuntimeException('No se encontró el destino.');
    }
}
