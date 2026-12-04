<?php
require_once 'config.php'; require_admin();
$pdo=db(); $id=trim($_GET['id']??''); $errors=[];
$e=['EventName'=>'','StartDate'=>'','EndDate'=>'','StartTime'=>'08:00','EndTime'=>'17:00','Venue'=>'','Description'=>'','TotalSeats'=>100,'AvailableSeats'=>100,'RegFee'=>'0.00','EventStatus'=>'Upcoming','SoftskillID'=>''];
$reservedSeats=0;
if($id!=='') {
 $st=$pdo->prepare('SELECT * FROM EVENT WHERE EventID=?'); $st->execute([$id]); $found=$st->fetch();
 if(!$found){flash('error','Event not found.');redirect('events.php');}
 $e=$found;
 // Pending and approved bookings reserve seats; rejected bookings do not.
 $st=$pdo->prepare("SELECT COUNT(*) FROM BOOKING WHERE EventID=? AND Status IN ('Pending','Approved')");
 $st->execute([$id]); $reservedSeats=(int)$st->fetchColumn();
 $e['AvailableSeats']=max(0,(int)$e['TotalSeats']-$reservedSeats);
 }
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 foreach(['EventName','StartDate','EndDate','StartTime','EndTime','Venue','Description','TotalSeats','RegFee','EventStatus','SoftskillID'] as $f) $e[$f]=trim($_POST[$f]??'');
 $e['TotalSeats']=(int)$e['TotalSeats']; $e['RegFee']=(float)$e['RegFee'];
 if($e['EventName']===''||strlen($e['EventName'])>100)$errors[]='Event name is required (maximum 100 characters).';
 if(!$e['StartDate']||!$e['EndDate']||$e['EndDate']<$e['StartDate'])$errors[]='Please enter valid start and end dates.';
 if(!$e['StartTime']||!$e['EndTime']||($e['StartDate']===$e['EndDate']&&$e['EndTime']<=$e['StartTime']))$errors[]='Please enter valid start and end times.';
 if($e['Venue']===''||strlen($e['Venue'])>100)$errors[]='Venue is required (maximum 100 characters).';
 if($e['TotalSeats']<1)$errors[]='Total seats must be at least 1.';
 if($e['RegFee']<0)$errors[]='Registration fee cannot be negative.';
 if(!in_array($e['EventStatus'],['Upcoming','Ongoing','Completed','Cancelled'],true))$errors[]='Invalid event status.';
 if(!$errors){
  try{
   if($id===''){
    $id=next_id('EVENT','EventID','E');
    $st=$pdo->prepare('INSERT INTO EVENT (EventID,EventName,StartDate,EndDate,StartTime,EndTime,Venue,Description,TotalSeats,AvailableSeats,RegFee,EventStatus,SoftskillID) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([$id,$e['EventName'],$e['StartDate'],$e['EndDate'],$e['StartTime'],$e['EndTime'],$e['Venue'],$e['Description']?:null,$e['TotalSeats'],$e['TotalSeats'],$e['RegFee'],$e['EventStatus'],$e['SoftskillID']?:null]);
    flash('success',"Event $id created.");
   } else {
    $st=$pdo->prepare("SELECT COUNT(*) FROM BOOKING WHERE EventID=? AND Status IN ('Pending','Approved')");$st->execute([$id]);$bookings=(int)$st->fetchColumn();
    if($e['TotalSeats']<$bookings)$errors[]='Total seats cannot be less than the number of pending or approved bookings.';
    else{
     $available=max(0,$e['TotalSeats']-$bookings);
     $st=$pdo->prepare('UPDATE EVENT SET EventName=?,StartDate=?,EndDate=?,StartTime=?,EndTime=?,Venue=?,Description=?,TotalSeats=?,AvailableSeats=?,RegFee=?,EventStatus=?,SoftskillID=? WHERE EventID=?');
     $st->execute([$e['EventName'],$e['StartDate'],$e['EndDate'],$e['StartTime'],$e['EndTime'],$e['Venue'],$e['Description']?:null,$e['TotalSeats'],$available,$e['RegFee'],$e['EventStatus'],$e['SoftskillID']?:null,$id]);
     flash('success',"Event $id updated.");
    }
   }
   if(!$errors)redirect('events.php');
  }catch(PDOException $ex){$errors[]='Could not save the event. Check the details and selected soft skill.';}
 }
}
$skills=$pdo->query('SELECT SoftskillID,SoftskillName FROM SOFTSKILL ORDER BY SoftskillName')->fetchAll();
layout_start($id===''?'Create Event':'Edit Event');
foreach($errors as $er)echo '<div class="alert error">'.h($er).'</div>';
?>
<form method="post" class="panel stack"><?=csrf_field()?>
<h3 class="section-title">Event Details</h3>
<div class="field"><label for="EventName">Event Name</label><input id="EventName" name="EventName" maxlength="100" required value="<?=h((string)$e['EventName'])?>" placeholder="Enter event name"></div>
<div class="row2"><div class="field"><label for="StartDate">Start Date</label><input id="StartDate" type="date" name="StartDate" required value="<?=h((string)$e['StartDate'])?>"></div><div class="field"><label for="EndDate">End Date</label><input id="EndDate" type="date" name="EndDate" required value="<?=h((string)$e['EndDate'])?>"></div></div>
<div class="row2"><div class="field"><label for="StartTime">Start Time</label><input id="StartTime" type="time" name="StartTime" required value="<?=h(substr((string)$e['StartTime'],0,5))?>"></div><div class="field"><label for="EndTime">End Time</label><input id="EndTime" type="time" name="EndTime" required value="<?=h(substr((string)$e['EndTime'],0,5))?>"></div></div>
<div class="field"><label for="Venue">Venue</label><input id="Venue" name="Venue" maxlength="100" required value="<?=h((string)$e['Venue'])?>" placeholder="Enter venue"></div>
<div class="field"><label for="Description">Description</label><textarea id="Description" name="Description" placeholder="Describe the event"><?=h((string)($e['Description']??''))?></textarea></div>
<h3 class="section-title">Seats & Registration</h3>
<div class="row2"><div class="field"><label for="TotalSeats">Total Seats</label><input id="TotalSeats" type="number" name="TotalSeats" min="1" max="99999" required value="<?=h((string)$e['TotalSeats'])?>" data-reserved="<?=h((string)$reservedSeats)?>"></div><div class="field"><label for="AvailableSeats">Available Seats</label><input id="AvailableSeats" type="number" value="<?=h((string)$e['AvailableSeats'])?>" readonly aria-describedby="availableHelp"><small id="availableHelp" class="muted">Calculated automatically: total seats minus pending/approved bookings.</small></div></div>
<div class="field"><label for="RegFee">Registration Fee (RM)</label><input id="RegFee" type="number" name="RegFee" min="0" step="0.01" max="999999.99" required value="<?=h((string)$e['RegFee'])?>"></div>
<div class="row2"><div class="field"><label>Event Status</label><select name="EventStatus"><?php foreach(['Upcoming','Ongoing','Completed','Cancelled'] as $s):?><option value="<?=h($s)?>" <?=$e['EventStatus']===$s?'selected':''?>><?=h($s)?></option><?php endforeach;?></select></div><div class="field"><label>Associated Soft Skill</label><select name="SoftskillID"><option value="">None</option><?php foreach($skills as $s):?><option value="<?=h($s['SoftskillID'])?>" <?=$e['SoftskillID']===$s['SoftskillID']?'selected':''?>><?=h($s['SoftskillName'])?></option><?php endforeach;?></select></div></div>
<p class="muted">Available seats are calculated automatically from total seats minus existing bookings.</p><div class="actions"><button type="submit">Save Event</button><a class="btn secondary" href="events.php">Cancel</a></div>
</form>
<script>
(() => {
  const totalInput = document.getElementById('TotalSeats');
  const availableInput = document.getElementById('AvailableSeats');
  if (!totalInput || !availableInput) return;
  const reserved = Number(totalInput.dataset.reserved || 0);
  const updateAvailable = () => {
    const total = Math.max(0, Number.parseInt(totalInput.value || '0', 10));
    availableInput.value = String(Math.max(0, total - reserved));
  };
  totalInput.addEventListener('input', updateAvailable);
  updateAvailable();
})();
</script>
<?php layout_end(); ?>
