<?php require_once __DIR__.'/../config.php';$u=customer();$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$code=strtoupper(trim($_POST['product_code']??''));if($code==='')$error='Enter the code printed inside your product box.';else{
 try{$pdo->beginTransaction();$hash=hmac_code($code);$s=$pdo->prepare('SELECT pc.*,p.product_name,p.points_per_box,b.status AS batch_status FROM product_codes pc JOIN products p ON p.product_id=pc.product_id JOIN product_batches b ON b.batch_id=pc.batch_id WHERE pc.code_hash=? FOR UPDATE');$s->execute([$hash]);$pc=$s->fetch();
 if(!$pc){$pdo->rollBack();$error='Code not recognized. Check the code and try again.';audit('invalid_product_code','Unknown code submitted',(int)$u['user_id'],null,'suspicious');}
 elseif($pc['code_status']!=='available'||$pc['batch_status']!=='active'){$pdo->rollBack();$error='This code has already been used or is no longer valid.';audit('reused_product_code','Previously used or inactive code',(int)$u['user_id'],null,'suspicious');}
 else{$points=(int)$pc['points_per_box'];$campaign=$pdo->prepare("SELECT COALESCE(MAX(c.bonus_points),0) FROM campaigns c JOIN campaign_products cp ON cp.campaign_id=c.campaign_id WHERE cp.product_id=? AND c.status='active' AND NOW() BETWEEN c.start_date AND c.end_date");$campaign->execute([$pc['product_id']]);$points+=(int)$campaign->fetchColumn();
 $up=$pdo->prepare("UPDATE product_codes SET code_status='redeemed',redeemed_by=?,redeemed_at=NOW() WHERE code_id=? AND code_status='available'");$up->execute([$u['user_id'],$pc['code_id']]);if($up->rowCount()!==1)throw new RuntimeException('Code already redeemed.');
 $ins=$pdo->prepare("INSERT INTO reward_transactions(user_id,product_code_id,transaction_type,points,description) VALUES(?,?,'earn',?,?)");$ins->execute([$u['user_id'],$pc['code_id'],$points,$pc['product_name'].' verified']);audit('product_code_redeemed',$pc['product_name'].' verified; '.$points.' points',(int)$u['user_id']);$pdo->commit();$message="Success! {$pc['product_name']} verified. {$points} points added.";
 }
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error='Could not verify this code. Please contact support.';}
}}
page_start('Scan product','customer','scan');?>
<div class="heading"><div><div class="eyebrow">Purchase verification</div><h2>Scan your product code</h2><p>Enter the unique code printed inside your product box. Each code can be used once.</p></div></div>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="dark-card p-4" style="max-width:650px"><form method="post"><?=csrf_field()?><label class="form-label">Product code</label><input class="form-control form-control-lg mb-3" name="product_code" placeholder="Enter code from inside the box" required maxlength="100" autocomplete="off"><button class="btn btn-primary">Verify code and earn points</button></form><p class="muted mt-3 mb-0">QR camera scanning can be added later; manual code entry is active.</p></div>
<?php page_end();?>
