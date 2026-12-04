<?php
require_once 'config.php';require_login();$pdo=db();$user=current_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$action=$_POST['action']??'';
 if($user['role']==='Student'&&$action==='request'){
  $bid=$_POST['BookingID']??'';
  $st=$pdo->prepare("SELECT b.BookingID FROM BOOKING b JOIN EVENT e ON e.EventID=b.EventID WHERE b.BookingID=? AND b.StudentID=? AND b.Status='Approved' AND e.SoftskillID IS NOT NULL");$st->execute([$bid,$user['id']]);
  if(!$st->fetch()){flash('error','Only approved bookings linked to a soft skill can be submitted.');redirect('softskill_requests.php');}
  try{$pdo->prepare("INSERT INTO STUDENT_SOFTSKILL (Student_SoftskillID,BookingID,AdminID,RequestDate,ApproveStatus,ReviewDate) VALUES (?,?,NULL,?,'Pending',NULL)")->execute([next_id('STUDENT_SOFTSKILL','Student_SoftskillID','SK'),$bid,date('Y-m-d')]);flash('success','Soft skill request submitted.');}
  catch(PDOException $e){flash('error','A soft skill request may already exist for this booking.');}
  redirect('softskill_requests.php');
 }
 if($user['role']==='Admin'&&$action==='review'){
  $id=$_POST['Student_SoftskillID']??'';$status=$_POST['ApproveStatus']??'';
  if(!in_array($status,['Approved','Rejected'],true)){flash('error','Invalid review status.');redirect('softskill_requests.php');}
  $st=$pdo->prepare("UPDATE STUDENT_SOFTSKILL SET AdminID=?,ApproveStatus=?,ReviewDate=? WHERE Student_SoftskillID=? AND ApproveStatus='Pending'");$st->execute([$user['id'],$status,date('Y-m-d'),$id]);flash('success','Request reviewed.');redirect('softskill_requests.php');
 }
}
if($user['role']==='Student'){
 $st=$pdo->prepare("SELECT b.BookingID,e.EventName,e.StartDate,ss.SoftskillName,r.Student_SoftskillID,r.RequestDate,r.ApproveStatus,r.ReviewDate FROM BOOKING b JOIN EVENT e ON e.EventID=b.EventID LEFT JOIN SOFTSKILL ss ON ss.SoftskillID=e.SoftskillID LEFT JOIN STUDENT_SOFTSKILL r ON r.BookingID=b.BookingID WHERE b.StudentID=? AND b.Status='Approved' ORDER BY b.BookingDate DESC");$st->execute([$user['id']]);$rows=$st->fetchAll();
}else{
 $rows=$pdo->query('SELECT r.*,b.StudentID,s.StudentName,e.EventName,e.StartDate,ss.SoftskillName,a.AdminName FROM STUDENT_SOFTSKILL r JOIN BOOKING b ON b.BookingID=r.BookingID JOIN STUDENT s ON s.StudentID=b.StudentID JOIN EVENT e ON e.EventID=b.EventID LEFT JOIN SOFTSKILL ss ON ss.SoftskillID=e.SoftskillID LEFT JOIN ADMIN a ON a.AdminID=r.AdminID ORDER BY r.RequestDate DESC')->fetchAll();
}
layout_start($user['role']==='Admin'?'Review Soft Skill Requests':'Soft Skill Requests');
?>
<div class="table-wrap"><table><thead><tr><th>Request / Booking</th><th>Student / Event</th><th>Soft Skill</th><th>Request Date</th><th>Status</th><th>Review / Action</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><?=h($r['Student_SoftskillID']??$r['BookingID'])?><div class="muted">Booking: <?=h($r['BookingID'])?></div></td><td><?php if($user['role']==='Admin'):?><?=h($r['StudentName'])?> (<?=h($r['StudentID'])?>)<?php else:?><?=h($r['EventName'])?><?php endif;?><div class="muted"><?=h($r['EventName'])?> · <?=fmt_date($r['StartDate'])?></div></td><td><?=h($r['SoftskillName']??'No soft skill assigned')?></td><td><?=fmt_date($r['RequestDate']??null)?></td><td><span class="badge"><?=h($r['ApproveStatus']??'Not requested')?></span></td><td>
<?php if($user['role']==='Student'&&!$r['Student_SoftskillID']&&!empty($r['SoftskillName'])):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="request"><input type="hidden" name="BookingID" value="<?=h($r['BookingID'])?>"><button class="small">Submit request</button></form>
<?php elseif($user['role']==='Admin'&&$r['ApproveStatus']==='Pending'):?><form method="post" class="actions"><?=csrf_field()?><input type="hidden" name="action" value="review"><input type="hidden" name="Student_SoftskillID" value="<?=h($r['Student_SoftskillID'])?>"><button name="ApproveStatus" value="Approved" class="btn success small">Approve</button><button name="ApproveStatus" value="Rejected" class="btn danger small">Reject</button></form>
<?php else:?><span class="muted"><?=fmt_date($r['ReviewDate']??null)?></span><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="6">No soft skill records found.</td></tr><?php endif;?>
</tbody></table></div>
<?php layout_end(); ?>
