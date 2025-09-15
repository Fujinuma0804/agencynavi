<?php
/*
Template Name: My Account (User Page)
*/

// Redirect guests to login
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url('/login') );
    exit;
}

get_header();
$current_user = wp_get_current_user();
$registered_raw = $current_user->user_registered;
$registered = $registered_raw ? date_i18n( 'Y-m-d', strtotime( $registered_raw ) ) : '';
$activation = get_user_meta( $current_user->ID, 'account_activation_date', true );
$expiration = get_user_meta( $current_user->ID, 'account_expiration', true );
$organization = get_user_meta( $current_user->ID, 'organization_name', true );
$department = get_user_meta( $current_user->ID, 'department', true );
$payment_method = get_user_meta( $current_user->ID, 'payment_method', true );
$billing_address = get_user_meta( $current_user->ID, 'billing_address', true );

$now_ts = current_time('timestamp');
$exp_ts = $expiration ? strtotime( $expiration ) : null;
$status = 'unknown';
$days = '';
// Determine status by role first
$roles = (array) $current_user->roles;
if ( array_intersect( array( 'administrator', 'contributor' ), $roles ) ) {
	$status = 'active';
	if ( $exp_ts && $exp_ts >= $now_ts ) {
		$days = floor( ( $exp_ts - $now_ts ) / DAY_IN_SECONDS );
	}
	} elseif ( in_array( 'subscriber', $roles, true ) ) {
		$status = 'approved';
		$days = '';
	} else {
	// Fallback to expiration-based status if role is neither of the above
	if ( $exp_ts ) {
		if ( $exp_ts >= $now_ts ) {
			$status = 'active';
			$days = floor( ( $exp_ts - $now_ts ) / DAY_IN_SECONDS );
		} else {
			$status = 'expired';
			$days = floor( ( $now_ts - $exp_ts ) / DAY_IN_SECONDS );
		}
	}
}
?>

<main id="account-page">
  <div class="account-container">
    <div class="lang-switch">
      <button onclick="setLang('en')" id="lang-en" class="active">EN</button>
      <button onclick="setLang('jp')" id="lang-jp">JP</button>
    </div>

    <h1 class="title" data-en="My Account" data-jp="マイページ">My Account</h1>

    <section class="card">
      <h2 data-en="Account Status" data-jp="アカウント状況">Account Status</h2>
      <p>
        <span data-en="Status" data-jp="ステータス">Status</span>:
        <?php if ( $status === 'active' ) : ?>
          <span class="badge badge--active" data-en="Active" data-jp="有効">Active</span>
          <?php if ( $days !== '' ) : ?>
            <span class="meta" data-en="(days remaining)" data-jp="（残り日数）">(days remaining)</span> <strong><?php echo esc_html( $days ); ?></strong>
          <?php endif; ?>
        <?php elseif ( $status === 'expired' ) : ?>
          <span class="badge badge--expired" data-en="Expired" data-jp="期限切れ">Expired</span>
          <?php if ( $days !== '' ) : ?>
            <span class="meta" data-en="(days overdue)" data-jp="（超過日数）">(days overdue)</span> <strong><?php echo esc_html( $days ); ?></strong>
          <?php endif; ?>
        		<?php elseif ( $status === 'approved' ) : ?>
		  <span class="badge badge--nonactive" data-en="Approved" data-jp="承認済み">Approved</span>
		<?php elseif ( $status === 'nonactive' ) : ?>
		  <span class="badge badge--nonactive" data-en="Nonactive" data-jp="未有効">Nonactive</span>
        <?php else : ?>
          <span class="badge" data-en="Unknown" data-jp="不明">Unknown</span>
        <?php endif; ?>
      </p>
      <ul class="list">
        <li><span data-en="Registration Date" data-jp="登録日">Registration Date</span>: <strong><?php echo esc_html( $registered ); ?></strong></li>
        <li><span data-en="Activation Date" data-jp="有効化日">Activation Date</span>: <strong><?php echo esc_html( $activation ?: '—' ); ?></strong></li>
        <li><span data-en="Expiration Date" data-jp="有効期限">Expiration Date</span>: <strong><?php echo esc_html( $expiration ?: '—' ); ?></strong></li>
      </ul>
    </section>

    <section class="card">
      <h2 data-en="Profile" data-jp="登録情報">Profile</h2>
      <ul class="list">
        <li><span data-en="Name" data-jp="氏名">Name</span>: <strong><?php echo esc_html( $current_user->display_name ); ?></strong></li>
        <li><span data-en="Username" data-jp="ユーザー名">Username</span>: <strong><?php echo esc_html( $current_user->user_login ); ?></strong></li>
        <li><span data-en="Email" data-jp="メール">Email</span>: <strong><?php echo esc_html( $current_user->user_email ); ?></strong></li>
        <li><span data-en="Organization" data-jp="組織名">Organization</span>: <strong><?php echo esc_html( $organization ?: '—' ); ?></strong></li>
        <li><span data-en="Department" data-jp="所属・部署">Department</span>: <strong><?php echo esc_html( $department ?: '—' ); ?></strong></li>
        <li><span data-en="Payment Method" data-jp="支払方法">Payment Method</span>: <strong><?php echo esc_html( $payment_method ?: '—' ); ?></strong></li>
        <?php if ( $billing_address ) : ?>
        <li><span data-en="Billing Address" data-jp="請求先住所">Billing Address</span>: <strong><?php echo nl2br( esc_html( $billing_address ) ); ?></strong></li>
        <?php endif; ?>
      </ul>
    </section>

    <div class="actions">
      <a href="<?php echo esc_url( wp_logout_url( home_url('/') ) ); ?>" class="btn" data-en="Log out" data-jp="ログアウト">Log out</a>
      <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="link" data-en="Change/Reset Password" data-jp="パスワード変更/再発行">Change/Reset Password</a>
    </div>
  </div>
</main>

<style>
#account-page { padding: 20px; font-family: Arial, sans-serif; }
.account-container { max-width: 900px; margin: 0 auto; }
.lang-switch { display:flex; flex-direction: row-reverse; text-align: right; margin-bottom: 12px; }
.lang-switch button { padding: 8px 14px; border: 1px solid #ff6b6b; background:#fff; color:#ff6b6b; cursor:pointer; }
.lang-switch button#lang-en { border-right:0; }
.lang-switch button.active, .lang-switch button:hover { background:#ff6b6b; color:#fff; }
.title { background:#ff6b6b; color:#fff; padding:14px 16px; border-radius:6px; text-align:center; font-size:26px; margin-bottom:18px; }
.card { border:1px solid #e7e7e7; padding:18px; border-radius:8px; margin-bottom:16px; background:#fff; }
.card h2 { margin:0 0 10px; font-size:20px; }
.list { list-style:none; padding:0; margin:8px 0 0; }
.list li { margin:8px 0; }
.badge { display:inline-block; padding:4px 10px; border-radius:14px; background:#ccc; color:#fff; font-size:13px; margin-left:6px; }
.badge--active { background:#28a745; }
.badge--expired { background:#dc3545; }
.badge--nonactive { background:#6c757d; }
.meta { color:#666; margin-left:6px; font-size:13px; }
.actions { display:flex; gap:12px; align-items:center; }
.btn { background:#ff6b6b; color:#fff; padding:10px 16px; border-radius:6px; text-decoration:none; }
.btn:hover { background:#e65a5a; }
.link { color:#0073e6; text-decoration:underline; }
</style>

<script>
function setLang(lang){
  document.getElementById('lang-en').classList.toggle('active', lang==='en');
  document.getElementById('lang-jp').classList.toggle('active', lang==='jp');
  document.querySelectorAll('[data-en]').forEach(el=>{
    const val = el.getAttribute('data-' + lang);
    if (val) el.textContent = val;
  });
}
document.addEventListener('DOMContentLoaded', function(){ setLang('en'); });
</script>

<?php get_footer(); ?>