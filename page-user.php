<?php
if ( ! is_user_logged_in() || !current_user_can('administrator') ) {
    wp_redirect( home_url('/login') );
    exit;
}

// Handle role change
if (isset($_POST['change_role'], $_POST['user_id'], $_POST['new_role'], $_POST['users_mgmt_nonce']) && wp_verify_nonce($_POST['users_mgmt_nonce'], 'users_mgmt')) {
    $user_id = intval($_POST['user_id']);
    $new_role = sanitize_text_field($_POST['new_role']);
    $user = get_userdata($user_id);
    if ($user && $user->ID != get_current_user_id()) {
        $user->set_role($new_role);
        $msg = "Role updated to: " . esc_html($new_role);
        // Send email if new role is contributor
        if ($new_role === 'contributor' && !in_array('contributor', $user->roles)) {
            $to = $user->user_email;
            $subject = '【AgencyNavi】Compliance Source サービスのアカウントが有効化されました';
            
            // Try to use custom email template first
            $email_variables = array(
                'full_name' => $user->display_name,
                'email' => $user->user_email,
                'username' => $user->user_login
            );
            
            $email_sent = send_custom_email($to, $subject, 'account_activation_jp', $email_variables);
            
            // If custom email fails, send fallback email
            if (!$email_sent) {
                $fallback_message = "Dear {$user->display_name} 様,\n\n";
                $fallback_message .= "Your Compliance Source (C Source) service account has been activated.\n";
                $fallback_message .= "Compliance Source(C Source)サービスのアカウントの有効化を行いました。\n\n";
                $fallback_message .= "You can now log in to the website and view the content.\n";
                $fallback_message .= "以降、ウェブサイトにログインしてコンテンツの確認が可能です。\n";
                $fallback_message .= "Please log in using the login button on the website to enjoy the content.\n";
                $fallback_message .= "ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。\n\n";
                $fallback_message .= "Website: https://www.agencynavi.com/\n\n";
                $fallback_message .= "Please let us know if you have any questions.\n";
                $fallback_message .= "不明点等がございましたらお知らせください。\n\n";
                $fallback_message .= "======================================\n";
                $fallback_message .= "AgencyNavi\n";
                $fallback_message .= "agencynavi@sakiyomi.co.jp\n";
                $fallback_message .= "https://www.agencynavi.com/\n";

                $headers = array('Content-Type: text/plain; charset=UTF-8');
                $email_sent = wp_mail($to, $subject, $fallback_message, $headers);
            }
            
            // Log email result
            error_log('Account activation email sent to: ' . $to . ' - Result: ' . ($email_sent ? 'Success' : 'Failed'));
            
            if (!$email_sent) {
                $msg = "Role updated, but email failed to send.";
            } else {
                $msg = "Role updated and activation email sent successfully.";
            }
        } else {
            $msg = "Role updated to: " . esc_html($new_role);
        }

    }
}

// Handle delete
if (isset($_POST['delete_user'], $_POST['user_id'], $_POST['users_mgmt_nonce']) && wp_verify_nonce($_POST['users_mgmt_nonce'], 'users_mgmt')) {
    $user_id = intval($_POST['user_id']);
    if ($user_id != get_current_user_id()) {
        $user = get_userdata($user_id);
        if ($user && !in_array('administrator', $user->roles)) {
            require_once(ABSPATH.'wp-admin/includes/user.php');
            wp_delete_user($user_id);
            $msg = "User deleted!";
        }
    }
}

get_header();

$admins = get_users(array(
	'role__in' => array('administrator')
));

$exp_users = get_users(array(
	'meta_key' => 'account_expiration',
	'meta_compare' => 'EXISTS'
));

// Merge and de-duplicate by ID
$seen = array();
$users = array();
foreach (array_merge($admins, $exp_users) as $u) {
	if (!isset($seen[$u->ID])) {
		$users[] = $u;
		$seen[$u->ID] = true;
	}
}

$roles = wp_roles()->roles;
?>

<div class="user-management-container" style="max-width:1600px;margin:40px auto;padding:30px;">
    <h2 style="text-align: center; font-size: 30px; margin-bottom: 20px; font-weight: 600;">User Management</h2>
    <?php if (!empty($msg)): ?>
        <script>alert('<?php echo esc_js($msg); ?>');</script>
    <?php endif; ?>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#42210b; color: white; font-size: 18px;">
                    <th style="padding:14px;border-bottom:1px solid #eee;">Username</th>
                    <th style="padding:14px;border-bottom:1px solid #eee;">Email</th>
                    <th style="padding:14px;border-bottom:1px solid #eee;">Role</th>
                    <th style="padding:14px;border-bottom:1px solid #eee;">Registered</th>
                    <th style="padding:14px;border-bottom:1px solid #eee;">Expires</th>
                    <th colspan="2" style="padding:14px; border-bottom:1px solid #eee;">Actions</th>
                </tr>
            </thead>
            <tbody style="text-align: center;">
            <?php foreach ($users as $user): ?>
                <tr>
                    <td style="padding:18px;"><?php echo esc_html($user->user_login); ?></td>
                    <td style="padding:18px;"><?php echo esc_html($user->user_email); ?></td>
                    <td style="padding:18px;">
                        <?php if ($user->ID != get_current_user_id() && !in_array('administrator', $user->roles)): ?>
                            <div class="role-select-container">
                                <select name="new_role" class="role-select" data-user-id="<?php echo esc_attr($user->ID); ?>">
                                    <?php 
                                    $allowed_roles = array(
                                        'administrator' => 'Administrator',
                                        'contributor' => 'Contributor', 
                                        'subscriber' => 'Subscriber'
                                    );
                                    
                                    foreach ($allowed_roles as $role_key => $role_name): ?>
                                        <option value="<?php echo esc_attr($role_key); ?>" <?php selected($role_key, $user->roles[0]); ?>>
                                            <?php echo esc_html($role_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <?php echo esc_html(ucfirst($user->roles[0])); ?>
                        <?php endif; ?>
                    </td>
                    					<td style="padding:18px;">
						<?php 
							$reg = get_user_meta($user->ID, 'account_registration_date', true);
							if ( empty($reg) ) {
								$reg = ! empty($user->user_registered) ? date('Y-m-d', strtotime($user->user_registered)) : '—';
							}
							echo esc_html( $reg );
						?>
					</td>
                    <td style="padding:18px;">
                        <input type="date" class="exp-date" data-user-id="<?php echo esc_attr($user->ID); ?>" value="<?php echo esc_attr( get_user_meta($user->ID, 'account_expiration', true) ); ?>" style="padding:6px 8px;border:1px solid #ccc;border-radius:4px;" />
                        <button type="button" class="save-exp" data-user-id="<?php echo esc_attr($user->ID); ?>" style="margin-top:6px;padding:6px 10px;background:#42210b;color:#fff;border:none;border-radius:4px;">Save</button>
                    </td>
                    <td style="padding:8px;">
                        <?php if ($user->ID != get_current_user_id() && !in_array('administrator', $user->roles)): ?>
                            <button name="change_role" type="button" 
                                    class="change-role-btn" 
                                    data-user-id="<?php echo esc_attr($user->ID); ?>"
                                    style="margin-left:5px;">
                                Change
                            </button>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td style="padding:8px;">
                        <?php if ($user->ID != get_current_user_id() && !in_array('administrator', $user->roles)): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                <?php wp_nonce_field('users_mgmt', 'users_mgmt_nonce'); ?>
                                <input type="hidden" name="user_id" value="<?php echo esc_attr($user->ID); ?>">
                                <button type="submit" name="delete_user">Delete</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php get_footer(); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle role change via AJAX
    document.querySelectorAll('.change-role-btn').forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const user_id = this.getAttribute('data-user-id');
            const role_select = document.querySelector(`.role-select[data-user-id="${user_id}"]`);
            const new_role = role_select.value;
            const nonce = document.querySelector('#users_mgmt_nonce').value;

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'change_user_role',
                    user_id: user_id,
                    new_role: new_role,
                    nonce: nonce
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.data);
                } else {
                    alert('Error: ' + data.data);
                }
            })
            .catch(error => {
                alert('Request failed: ' + error);
            });
        });
    });

    // Save expiration date
    document.querySelectorAll('.save-exp').forEach(function(btn){
        btn.addEventListener('click', function(){
            const userId = this.getAttribute('data-user-id');
            const input = document.querySelector(`.exp-date[data-user-id="${userId}"]`);
            const date = input.value;
            const nonceField = document.querySelector('#users_mgmt_nonce');
            const nonce = nonceField ? nonceField.value : '';
            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'update_user_expiration',
                    user_id: userId,
                    expiration: date,
                    nonce: nonce
                })
            }).then(r=>r.json()).then(data=>{
                alert(data.success ? 'Saved' : ('Error: ' + data.data));
            }).catch(err=>alert('Request failed: ' + err));
        });
    });
});
</script>
<style>
    .user-management-container table tbody tr:nth-child(odd) {
        background-color: #f8f8f8;
        padding: 18px;
    }

    .user-management-container table tbody tr:nth-child(even) {
        background-color: #fff;
        padding: 18px;
    }

    .user-management-container form[method="post"] {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .user-management-container select[name="new_role"] {
        padding: 6px 12px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 15px;
        background: #fafafa;
        color: #333;
        transition: border 0.2s;
    }

    .user-management-container select[name="new_role"]:focus {
        border: 1.5px solid #42210b;
        outline: none;
        background: #fff;
    }

    .user-management-container button[name="change_role"] {
        padding: 6px 16px;
        background: #42210b;
        color: #fff;
        border: none;
        border-radius: 4px;
        font-size: 15px;
        cursor: pointer;
        transition: background 0.2s;
    }

    .user-management-container button[name="change_role"]:hover {
        background: #6d3b1a;
    }
    .user-management-container button[name="delete_user"] {
        padding: 6px 16px;
        background: #dc3545;
        color: #fff;
        border: none;
        border-radius: 4px;
        font-size: 15px;
        cursor: pointer;
        transition: background 0.2s, box-shadow 0.2s;
        box-shadow: 0 1px 2px rgba(220,53,69,0.08);
        margin-left: 4px;
    }

    .user-management-container button[name="delete_user"]:hover,
    .user-management-container button[name="delete_user"]:focus {
        background: #a71d2a;
        box-shadow: 0 2px 8px rgba(220,53,69,0.15);
        outline: none;
    }
</style>