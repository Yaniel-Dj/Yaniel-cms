<?php
declare(strict_types=1);
namespace Yaniel\Services;
use RuntimeException;
use Yaniel\Models\MountCatalog;
final class MountAdminService
{
    private function root(): string { return defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2); }
    public function save(array $post, array $file): void
    {
        $key=trim((string)($post['mount_key']??'')); $mount=null;
        foreach(MountCatalog::all() as $row) if($row['key']===$key){$mount=$row;break;}
        if($mount===null) throw new RuntimeException('La montura seleccionada no existe en el catálogo.');
        $name=trim((string)($post['name_es']??''));
        if($name==='' || mb_strlen($name)>120) throw new RuntimeException('Escribe un nombre en español de hasta 120 caracteres.');
        $root=$this->root(); $dataDir=$root.'/storage/data';
        if(!is_dir($dataDir)&&!mkdir($dataDir,0770,true)&&!is_dir($dataDir)) throw new RuntimeException('No se pudo crear storage/data.');
        $filePath=$dataDir.'/mounts_overrides.json'; $overrides=[];
        if(is_file($filePath)){ $decoded=json_decode((string)file_get_contents($filePath),true); if(!is_array($decoded)) throw new RuntimeException('El archivo de personalización de monturas no contiene JSON válido.'); $overrides=$decoded; }
        $current=is_array($overrides[$key]??null)?$overrides[$key]:[]; $newImage=null;
        $error=(int)($file['error']??UPLOAD_ERR_NO_FILE);
        if($error!==UPLOAD_ERR_NO_FILE){
            if($error!==UPLOAD_ERR_OK) throw new RuntimeException('No se pudo recibir la imagen. Comprueba el límite de subida de PHP.');
            if((int)($file['size']??0)<1||(int)$file['size']>8*1024*1024||empty($file['tmp_name'])||!is_uploaded_file((string)$file['tmp_name'])) throw new RuntimeException('La imagen debe pesar entre 1 byte y 8 MB.');
            if(!extension_loaded('fileinfo')||!function_exists('getimagesize')) throw new RuntimeException('Faltan Fileinfo o GD para validar la imagen.');
            $tmp=(string)$file['tmp_name']; $mime=(new \\finfo(FILEINFO_MIME_TYPE))->file($tmp); $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']; $info=@getimagesize($tmp);
            if(!isset($extensions[$mime])||$info===false||(int)$info[0]>8192||(int)$info[1]>8192) throw new RuntimeException('Formato no válido. Usa JPG, PNG o WEBP de hasta 8192 × 8192.');
            $directory=$root.'/uploads/monturas'; if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory)) throw new RuntimeException('No se pudo crear uploads/monturas.');
            if(!is_writable($directory)) throw new RuntimeException('La carpeta uploads/monturas no tiene permisos de escritura.');
            $filename='mount_'.bin2hex(random_bytes(16)).'.'.$extensions[$mime];
            if(!move_uploaded_file($tmp,$directory.'/'.$filename)) throw new RuntimeException('No se pudo guardar la imagen de la montura.'); $newImage=$filename;
        }
        $remove=!empty($post['remove_image']); $finalImage=$newImage??($remove?'':(string)($current['image']??''));
        $overrides[$key]=['name_es'=>$name,'image'=>$finalImage];
        $json=json_encode($overrides,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if($json===false||file_put_contents($filePath.'.tmp',$json.PHP_EOL,LOCK_EX)===false||!rename($filePath.'.tmp',$filePath)){if($newImage!==null)@unlink($root.'/uploads/monturas/'.$newImage);throw new RuntimeException('No se pudieron guardar los cambios en storage/data.');}
        $old=(string)($current['image']??'');
        if(($newImage!==null||$remove)&&$old!==''&&basename($old)===$old&&preg_match('/^mount_[a-f0-9]{32}\.(?:jpg|png|webp)$/',$old)){ $oldPath=$root.'/uploads/monturas/'.$old; if(is_file($oldPath))@unlink($oldPath); }
    }
}