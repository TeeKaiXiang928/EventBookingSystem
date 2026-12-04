<?php
require_once 'config.php'; require_admin();$pdo=db();$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$action=$_POST['action']??'';
 if($action==='save'){
  $id=trim($_POST['SoftskillID']??'');$name=trim($_POST['SoftskillName']??'');$point=(int)($_POST['SoftSkillPoint']??0);$desc=trim($_POST['Description']??'');
  if($name===''||strlen($name)>100)$errors[]='Soft skill name is required (maximum 100 characters).';
  if($point<0)$errors[]='Soft skill point cannot be negative.';
  if(!$errors){try{if($id===''){$id=next_id('SOFTSKILL','SoftskillID','SS');$pdo->prepare('INSERT INTO SOFTSKILL (SoftskillID,SoftskillName,SoftSkillPoint,Description) VALUES (?,?,?,?)')->execute([$id,$name,$point,$desc?:null]);}else{$pdo->prepare('UPDATE SOFTSKILL SET SoftskillName=?,SoftSkillPoint=?,Description=? WHERE SoftskillID=?')->execute([$name,$point,$desc?:null,$id]);}flash('success','Soft skill saved.');redirect('softskills.php');}catch(PDOException $e){$errors[]='Could not save the soft skill.';}}
 }
 if($action==='delete'){try{$pdo->prepare('DELETE FROM SOFTSKILL WHERE SoftskillID=?')->execute([$_POST['SoftskillID']??'']);flash('success','Soft skill deleted.');redirect('softskills.php');}catch(PDOException $e){$errors[]='Could not delete this soft skill.';}}
}
$edit=null;if(!empty($_GET['edit'])){$st=$pdo->prepare('SELECT * FROM SOFTSKILL WHERE SoftskillID=?');$st->execute([$_GET['edit']]);$edit=$st->fetch();}
$rows=$pdo->query('SELECT * FROM SOFTSKILL ORDER BY SoftskillName')->fetchAll();
layout_start('Manage Soft Skills');foreach($errors as $er)echo '<div class="alert error">'.h($er).'</div>';
?>
<div class="panel"><h2><?=$edit?'Edit':'Add'?> Soft Skill</h2><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="SoftskillID" value="<?=h($edit['SoftskillID']??'')?>"><div class="field"><label>Soft Skill Name</label><input name="SoftskillName" maxlength="100" required value="<?=h($edit['SoftskillName']??'')?>"></div><div class="field"><label>Soft Skill Point</label><input type="number" name="SoftSkillPoint" min="0" value="<?=h((string)($edit['SoftSkillPoint']??0))?>"></div><div class="field"><label>Description</label><input name="Description" maxlength="200" value="<?=h($edit['Description']??'')?>"></div><button>Save Soft Skill</button></form></div>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Points</th><th>Description</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['SoftskillID'])?></td><td><?=h($r['SoftskillName'])?></td><td><?=h((string)$r['SoftSkillPoint'])?></td><td><?=h($r['Description']??'')?></td><td><div class="actions"><a class="btn secondary small" href="?edit=<?=urlencode($r['SoftskillID'])?>">Edit</a><form method="post" onsubmit="return confirm('Delete this soft skill?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="SoftskillID" value="<?=h($r['SoftskillID'])?>"><button class="btn danger small">Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div>
<?php layout_end(); ?>
