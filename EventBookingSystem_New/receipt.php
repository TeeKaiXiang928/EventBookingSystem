<?php
require_once 'config.php'; require_student(); $pdo=db();$user=current_user();$bid=$_GET['booking']??'';
$st=$pdo->prepare("SELECT p.*,b.StudentID,b.BookingDate,e.EventName,e.StartDate,e.StartTime,e.Venue,s.StudentName FROM PAYMENT p JOIN BOOKING b ON b.BookingID=p.BookingID JOIN EVENT e ON e.EventID=b.EventID JOIN STUDENT s ON s.StudentID=b.StudentID WHERE b.BookingID=? AND b.StudentID=? AND p.PaymentStatus='Successful'");$st->execute([$bid,$user['id']]);$r=$st->fetch();
if(!$r){flash('error','Receipt not found.');redirect('payments.php');}
layout_start('Payment Receipt');
?>
<div class="panel" id="receipt"><h2>Payment Receipt</h2><p><b>Receipt / Payment ID:</b> <?=h($r['PaymentID'])?></p><p><b>Booking ID:</b> <?=h($r['BookingID'])?></p><p><b>Student:</b> <?=h($r['StudentName'])?> (<?=h($r['StudentID'])?>)</p><p><b>Event:</b> <?=h($r['EventName'])?></p><p><b>Event Date:</b> <?=fmt_date($r['StartDate'])?> at <?=h(substr($r['StartTime'],0,5))?></p><p><b>Venue:</b> <?=h($r['Venue'])?></p><p><b>Payment Date:</b> <?=fmt_date($r['PaymentDate'])?></p><p><b>Amount:</b> <?=money($r['Amount'])?></p><p><b>Status:</b> <span class="badge ok">Successful</span></p><button onclick="window.print()">Print receipt</button></div>
<?php layout_end(); ?>
