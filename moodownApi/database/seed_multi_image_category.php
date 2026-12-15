<?php
$env = parse_ini_file(dirname(__DIR__) . '/.env', false, INI_SCANNER_RAW) ?: [];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $env['DB_NAME'] ?? ''),
    $env['DB_USER'] ?? '', $env['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$now = date('Y-m-d H:i:s');
$publicDir = dirname(__DIR__) . '/public/uploads/demo-gallery';
$assets = [
    'future-city.png' => ['未来城市蓝调', '未来城市与空中轨道的蓝调夜景'],
    'alpine-lake.png' => ['晨光雪山湖泊', '雪山、松林与晨雾湖面的自然风景'],
    'glass-rings.png' => ['流光玻璃艺术', '玻璃圆环与柔软织物构成的抽象艺术'],
];
$resources = [
    ['gallery-future-city', '未来城市视觉组图', '蓝调城市、轨道交通与建筑灯光组成的未来感视觉合集。', 'future-city.png'],
    ['gallery-alpine-morning', '雪山晨光自然组图', '湖泊倒影、松林晨雾与雪峰日出的治愈系自然影像。', 'alpine-lake.png'],
    ['gallery-glass-art', '流光玻璃抽象组图', '透明玻璃、金属球与柔软织物组合的现代抽象视觉。', 'glass-rings.png'],
];

$pdo->beginTransaction();
try {
    $categoryQuery = $pdo->prepare("SELECT id FROM mo_categories WHERE slug='multi-gallery' LIMIT 1");
    $categoryQuery->execute();
    $categoryId = (int)$categoryQuery->fetchColumn();
    if (!$categoryId) {
        $pdo->prepare("INSERT INTO mo_categories (parent_id,name,slug,description,theme_color,content_type,status,is_navigation,is_featured,sort,resource_count,seo_title,seo_keywords,seo_description,created_at,updated_at) VALUES (NULL,'多图展示','multi-gallery','多图作品、摄影与视觉设计展示','#8b5cf6','gallery',1,1,1,4,0,'多图展示','多图,摄影,视觉设计','精选多图作品与视觉素材',:now,:now)")->execute(['now'=>$now]);
        $categoryId = (int)$pdo->lastInsertId();
    } else {
        $pdo->prepare("UPDATE mo_categories SET name='多图展示',description='多图作品、摄影与视觉设计展示',content_type='gallery',status=1,is_navigation=1,theme_color='#8b5cf6',updated_at=:now,deleted_at=NULL WHERE id=:id")->execute(['now'=>$now,'id'=>$categoryId]);
    }
    $listConfig = json_encode(['menu_icon'=>'PhImages','show_count'=>1,'allow_submit'=>0,'list_template'=>'multi_image'], JSON_UNESCAPED_UNICODE);
    $detailConfig = json_encode(['detail_template'=>'gallery'], JSON_UNESCAPED_UNICODE);
    $exists = $pdo->prepare('SELECT id FROM mo_category_display_configs WHERE category_id=:id LIMIT 1');
    $exists->execute(['id'=>$categoryId]);
    if ($exists->fetchColumn()) {
        $pdo->prepare("UPDATE mo_category_display_configs SET load_mode='pagination',page_size=12,default_sort_field='published_at',default_sort_direction='desc',list_config=:list,detail_config=:detail,inherit_global_list=0,inherit_global_detail=0,updated_at=:now WHERE category_id=:id")
            ->execute(['list'=>$listConfig,'detail'=>$detailConfig,'now'=>$now,'id'=>$categoryId]);
    } else {
        $pdo->prepare("INSERT INTO mo_category_display_configs (category_id,load_mode,page_size,default_sort_field,default_sort_direction,list_config,detail_config,inherit_global_list,inherit_global_detail,inherit_global_reader,created_at,updated_at) VALUES (:id,'pagination',12,'published_at','desc',:list,:detail,0,0,1,:now,:now)")
            ->execute(['id'=>$categoryId,'list'=>$listConfig,'detail'=>$detailConfig,'now'=>$now]);
    }

    $adminId = $pdo->query('SELECT admin_id FROM mo_resources WHERE admin_id IS NOT NULL ORDER BY id LIMIT 1')->fetchColumn() ?: null;
    $fileIds = [];
    foreach ($assets as $fileName => [$title, $alt]) {
        $path = 'uploads/demo-gallery/' . $fileName;
        $filePath = $publicDir . '/' . $fileName;
        $query = $pdo->prepare('SELECT id FROM mo_files WHERE path=:path AND deleted_at IS NULL LIMIT 1');
        $query->execute(['path'=>$path]);
        $fileId = (int)$query->fetchColumn();
        if (!$fileId) {
            [$width,$height] = getimagesize($filePath);
            $pdo->prepare("INSERT INTO mo_files (file_no,admin_id,disk,file_type,original_name,file_name,extension,mime_type,path,url,file_size,file_hash,hash_type,width,height,visibility,status,reference_count,metadata,created_at,updated_at) VALUES (:no,:admin,'local','image',:original,:name,'png','image/png',:path,:url,:size,:hash,'sha256',:width,:height,'public',1,0,:metadata,:now,:now)")
                ->execute(['no'=>'IMG'.date('ymdHis').random_int(1000,9999),'admin'=>$adminId,'original'=>$fileName,'name'=>$fileName,'path'=>$path,'url'=>'https://mooapi.niusir.com/'.$path,'size'=>filesize($filePath),'hash'=>hash_file('sha256',$filePath),'width'=>$width,'height'=>$height,'metadata'=>json_encode(['demo'=>true,'title'=>$title,'alt'=>$alt],JSON_UNESCAPED_UNICODE),'now'=>$now]);
            $fileId = (int)$pdo->lastInsertId();
        }
        $fileIds[$fileName] = $fileId;
    }

    foreach ($resources as $index => [$slug,$title,$summary,$coverName]) {
        $query = $pdo->prepare('SELECT id FROM mo_resources WHERE slug=:slug LIMIT 1');
        $query->execute(['slug'=>$slug]);
        $resourceId = (int)$query->fetchColumn();
        $extra = json_encode(['detail_template'=>'gallery'], JSON_UNESCAPED_UNICODE);
        if (!$resourceId) {
            $pdo->prepare("INSERT INTO mo_resources (resource_no,admin_id,primary_category_id,content_type,title,slug,summary,cover_file_id,author_name,language,platform,access_type,price,points_price,allow_comment,allow_download,allow_preview,is_featured,is_top,is_original,status,sort,published_at,last_updated_at,extra_data,created_at,updated_at) VALUES (:no,:admin,:category,'gallery',:title,:slug,:summary,:cover,'Moodown 视觉编辑','zh-CN','all','free',0,0,1,0,1,:featured,0,1,2,:sort,:published,:now,:extra,:now,:now)")
                ->execute(['no'=>'GALLERY-DEMO-'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT),'admin'=>$adminId,'category'=>$categoryId,'title'=>$title,'slug'=>$slug,'summary'=>$summary,'cover'=>$fileIds[$coverName],'featured'=>$index===0?1:0,'sort'=>$index,'published'=>date('Y-m-d H:i:s',strtotime($now)-$index*60),'now'=>$now,'extra'=>$extra]);
            $resourceId = (int)$pdo->lastInsertId();
        } else {
            $pdo->prepare("UPDATE mo_resources SET primary_category_id=:category,content_type='gallery',title=:title,summary=:summary,cover_file_id=:cover,status=2,access_type='free',extra_data=:extra,updated_at=:now,deleted_at=NULL WHERE id=:id")
                ->execute(['category'=>$categoryId,'title'=>$title,'summary'=>$summary,'cover'=>$fileIds[$coverName],'extra'=>$extra,'now'=>$now,'id'=>$resourceId]);
        }
        $body = '<h2>作品说明</h2><p>'.htmlspecialchars($summary,ENT_QUOTES,'UTF-8').'</p><p>本组内容用于展示多图分类、图片预览和画廊详情效果。</p>';
        $contentExists = $pdo->prepare('SELECT id FROM mo_resource_contents WHERE resource_id=:id'); $contentExists->execute(['id'=>$resourceId]);
        if ($contentExists->fetchColumn()) $pdo->prepare("UPDATE mo_resource_contents SET introduction=:summary,content=:body,editor_type='html',updated_at=:now WHERE resource_id=:id")->execute(['summary'=>$summary,'body'=>$body,'now'=>$now,'id'=>$resourceId]);
        else $pdo->prepare("INSERT INTO mo_resource_contents (resource_id,introduction,content,editor_type,created_at,updated_at) VALUES (:id,:summary,:body,'html',:now,:now)")->execute(['id'=>$resourceId,'summary'=>$summary,'body'=>$body,'now'=>$now]);
        $pdo->prepare('DELETE FROM mo_resource_images WHERE resource_id=:id')->execute(['id'=>$resourceId]);
        $order = array_values(array_unique(array_merge([$coverName], array_keys($assets))));
        foreach ($order as $sort => $name) $pdo->prepare("INSERT INTO mo_resource_images (resource_id,file_id,image_type,title,alt_text,is_cover,sort,created_at,updated_at) VALUES (:resource,:file,'gallery',:title,:alt,:cover,:sort,:now,:now)")->execute(['resource'=>$resourceId,'file'=>$fileIds[$name],'title'=>$assets[$name][0],'alt'=>$assets[$name][1],'cover'=>$sort===0?1:0,'sort'=>$sort,'now'=>$now]);
        $relation = $pdo->prepare('SELECT id FROM mo_resource_categories WHERE resource_id=:resource AND category_id=:category'); $relation->execute(['resource'=>$resourceId,'category'=>$categoryId]);
        if (!$relation->fetchColumn()) $pdo->prepare('INSERT INTO mo_resource_categories (resource_id,category_id,is_primary,sort,created_at) VALUES (:resource,:category,1,0,:now)')->execute(['resource'=>$resourceId,'category'=>$categoryId,'now'=>$now]);
        $stat = $pdo->prepare('SELECT id FROM mo_resource_statistics WHERE resource_id=:id'); $stat->execute(['id'=>$resourceId]);
        if (!$stat->fetchColumn()) $pdo->prepare('INSERT INTO mo_resource_statistics (resource_id,view_count,unique_view_count,download_count,purchase_count,like_count,favorite_count,comment_count,share_count,rating_count,rating_total,rating_average,revenue_amount,created_at,updated_at) VALUES (:id,0,0,0,0,0,0,0,0,0,0,0,0,:now,:now)')->execute(['id'=>$resourceId,'now'=>$now]);
    }
    $pdo->prepare('UPDATE mo_categories SET resource_count=(SELECT COUNT(*) FROM mo_resources WHERE primary_category_id=:id AND status=2 AND deleted_at IS NULL),updated_at=:now WHERE id=:id')->execute(['id'=>$categoryId,'now'=>$now]);

    foreach ([['多图展示',$categoryId,'PhImages',4],['公告',5,'PhMegaphone',5]] as [$title,$targetId,$icon,$sort]) {
        $nav = $pdo->prepare("SELECT id FROM mo_navigation_items WHERE location='header' AND target_type='category' AND target_category_id=:id LIMIT 1"); $nav->execute(['id'=>$targetId]);
        if ($nav->fetchColumn()) $pdo->prepare("UPDATE mo_navigation_items SET title=:title,icon_name=:icon,status=1,sort=:sort,updated_at=:now WHERE location='header' AND target_type='category' AND target_category_id=:id")->execute(['title'=>$title,'icon'=>$icon,'sort'=>$sort,'now'=>$now,'id'=>$targetId]);
        else $pdo->prepare("INSERT INTO mo_navigation_items (parent_id,location,title,icon_name,icon_color,badge_text,badge_color,badge_text_color,text_effect,badge_effect,target_type,target_category_id,open_target,permission,status,sort,created_at,updated_at) VALUES (NULL,'header',:title,:icon,'','','#ff5b70','#ffffff','solid','solid','category',:id,'_self','public',1,:sort,:now,:now)")->execute(['title'=>$title,'icon'=>$icon,'id'=>$targetId,'sort'=>$sort,'now'=>$now]);
    }
    $pdo->commit();
    echo json_encode(['category_id'=>$categoryId,'slug'=>'multi-gallery','resources'=>count($resources),'files'=>$fileIds,'navigation'=>['多图展示','公告']], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1);
}
