<?php
/*
Template Name: Email Manager
*/

// Check if user is logged in and is administrator
if (!is_user_logged_in() || !current_user_can('administrator')) {
    wp_redirect(home_url('/login'));
    exit;
}

// Handle form submission
if (isset($_POST['save_emails']) && wp_verify_nonce($_POST['email_manager_nonce'], 'email_manager')) {
    $email_types = array(
        'application_submission_en',
        'application_submission_jp',
        'account_activation_en',
        'account_activation_jp',
        'expiration_warning_en',
        'expiration_warning_jp',
        'expiration_notice_en',
        'expiration_notice_jp'
    );
    
    foreach ($email_types as $type) {
        if (isset($_POST[$type])) {
            update_option('email_manager_' . $type, wp_kses_post($_POST[$type]));
        }
    }
    
    $success_message = 'Email templates saved successfully!';
}

get_header();
?>

<div class="email-manager-container" style="max-width:1200px;margin:40px auto;padding:30px;">
    <h1 style="text-align: center; font-size: 32px; margin-bottom: 30px; font-weight: 600;">Email Manager</h1>
    
    <?php if (!empty($success_message)): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <?php echo esc_html($success_message); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <?php wp_nonce_field('email_manager', 'email_manager_nonce'); ?>
        
        <div class="email-sections">
            <!-- Application Submission Email -->
            <div class="email-section">
                <h2 style="color: #42210b; border-bottom: 2px solid #42210b; padding-bottom: 10px; margin-bottom: 20px;">
                    Application Submission Email
                </h2>
                
                <div class="email-tabs">
                    <button type="button" class="tab-button active" onclick="showTab('application_en')">English</button>
                    <button type="button" class="tab-button" onclick="showTab('application_jp')">Japanese</button>
                </div>
                
                <div id="application_en" class="tab-content active">
                    <h3>English Version</h3>
                    <textarea name="application_submission_en" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_application_submission_en', 'Dear {full_name}

Thank you for registering for the Compliance Source (C Source) service.

To activate your account, please follow the instructions below to complete the payment process.

＜For credit card payments＞
Please make your payment via this link.
https://buy.stripe.com/fZueVddwU54a8CVbEz5gd3I

＜For PayPal payments＞
Please make your payment via this link.
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜For bank transfer payments＞
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------

Once payment is confirmed, we will proceed with account activation.
This process typically takes 1–2 business days.
Once activated, you will receive an automatic notification, after which you will be able to log in.

Please let us know if you have any questions or concerns.

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {organization_name}, {email}, {username}, {payment_method}</p>
                </div>
                
                <div id="application_jp" class="tab-content">
                    <h3>Japanese Version</h3>
                    <textarea name="application_submission_jp" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_application_submission_jp', '{full_name} 様

Compliance Source(C Source)サービスの会員登録のお申込ありがとうございます。

アカウントの有効化のために、以下の案内にしたがって、お支払い手続きをお願い致します。

＜クレジットカード払いの方へ＞
こちらのリンクからお支払いをお願い致します。
https://buy.stripe.com/5kQ14n9gE9kqf1j3835gd3J

＜Paypal支払の方へ＞
こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜銀行振込でのお支払いの方へ＞
以下の口座へお支払いをお願い致します。
お支払いに要する各種手数料はあなたの負担となります。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------

お支払いを確認後、アカウントの有効化処理を行います。
通常、この処理には1～2営業日が必要です。
有効化されると、あなたへ自動通知が送られますので、その後、ログインが可能になります。

不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {organization_name}, {email}, {username}, {payment_method}</p>
                </div>
            </div>

            <!-- Account Activation Email -->
            <div class="email-section">
                <h2 style="color: #42210b; border-bottom: 2px solid #42210b; padding-bottom: 10px; margin-bottom: 20px;">
                    Account Activation Email
                </h2>
                
                <div class="email-tabs">
                    <button type="button" class="tab-button active" onclick="showTab('activation_en')">English</button>
                    <button type="button" class="tab-button" onclick="showTab('activation_jp')">Japanese</button>
                </div>
                
                <div id="activation_en" class="tab-content active">
                    <h3>English Version</h3>
                    <textarea name="account_activation_en" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_account_activation_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has been activated.
Compliance Source(C Source)サービスのアカウントの有効化を行いました。

You can now log in to the website and view the content.
以降、ウェブサイトにログインしてコンテンツの確認が可能です。
Please log in using the login button on the website to enjoy the content.
ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。

Website: https://www.agencynavi.com/

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}</p>
                </div>
                
                <div id="activation_jp" class="tab-content">
                    <h3>Japanese Version</h3>
                    <textarea name="account_activation_jp" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_account_activation_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has been activated.
Compliance Source(C Source)サービスのアカウントの有効化を行いました。

You can now log in to the website and view the content.
以降、ウェブサイトにログインしてコンテンツの確認が可能です。
Please log in using the login button on the website to enjoy the content.
ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。

Website: https://www.agencynavi.com/

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}</p>
                </div>
            </div>

            <!-- Expiration Warning Email -->
            <div class="email-section">
                <h2 style="color: #42210b; border-bottom: 2px solid #42210b; padding-bottom: 10px; margin-bottom: 20px;">
                    Expiration Warning Email (5 days before)
                </h2>
                
                <div class="email-tabs">
                    <button type="button" class="tab-button active" onclick="showTab('warning_en')">English</button>
                    <button type="button" class="tab-button" onclick="showTab('warning_jp')">Japanese</button>
                </div>
                
                <div id="warning_en" class="tab-content active">
                    <h3>English Version</h3>
                    <textarea name="expiration_warning_en" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_warning_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account will expire soon.
Compliance Source(C Source)サービスのアカウントについて、あなたのアカウントはまもなく有効期限切れとなります。

To keep using the service, if you pay by PayPal or bank transfer, please make a payment for the next period.
継続的なご利用のために、Paypal支払い、または銀行振込でのお支払いの場合は、次の期間のためのお支払いをお願い致します。
If you pay by credit card, it\'ll be automatically charged, so you don\'t need to do anything else.
クレジットカード払いの方は自動決済となりますので追加の手続きは不要です。

＜For PayPal payments／Paypal支払の方へ＞
Please make your payment via this link. こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜For bank transfer payments／銀行振込でのお支払いの方へ＞
For overseas businesses
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------

日本国内事業者向け
以下の口座へお支払いをお願い致します。
お支払いに要する各種手数料はあなたの負担となります。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------

Once payment is confirmed, we will proceed with account activation.
お支払いを確認後、アカウントの有効化処理を行います。
No notification will be sent when updates are enabled.
更新の場合は有効化通知の連絡はありません。

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                </div>
                
                <div id="warning_jp" class="tab-content">
                    <h3>Japanese Version</h3>
                    <textarea name="expiration_warning_jp" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_warning_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account will expire soon.
Compliance Source(C Source)サービスのアカウントについて、あなたのアカウントはまもなく有効期限切れとなります。

To keep using the service, if you pay by PayPal or bank transfer, please make a payment for the next period.
継続的なご利用のために、Paypal支払い、または銀行振込でのお支払いの場合は、次の期間のためのお支払いをお願い致します。
If you pay by credit card, it\'ll be automatically charged, so you don\'t need to do anything else.
クレジットカード払いの方は自動決済となりますので追加の手続きは不要です。

＜For PayPal payments／Paypal支払の方へ＞
Please make your payment via this link. こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜For bank transfer payments／銀行振込でのお支払いの方へ＞
For overseas businesses
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------

日本国内事業者向け
以下の口座へお支払いをお願い致します。
お支払いに要する各種手数料はあなたの負担となります。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------

Once payment is confirmed, we will proceed with account activation.
お支払いを確認後、アカウントの有効化処理を行います。
No notification will be sent when updates are enabled.
更新の場合は有効化通知の連絡はありません。

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                </div>
            </div>

            <!-- Expiration Notice Email -->
            <div class="email-section">
                <h2 style="color: #42210b; border-bottom: 2px solid #42210b; padding-bottom: 10px; margin-bottom: 20px;">
                    Expiration Notice Email (On/After Expiration)
                </h2>
                
                <div class="email-tabs">
                    <button type="button" class="tab-button active" onclick="showTab('notice_en')">English</button>
                    <button type="button" class="tab-button" onclick="showTab('notice_jp')">Japanese</button>
                </div>
                
                <div id="notice_en" class="tab-content active">
                    <h3>English Version</h3>
                    <textarea name="expiration_notice_en" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_notice_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has expired.
Compliance Source(C Source)サービスのアカウントの有効期限が切れました。

To continue using the service, please renew your subscription by making a payment.
サービスの継続利用のため、お支払いによりサブスクリプションを更新してください。

Please contact us if you have any questions.
ご不明な点がございましたら、お気軽にお問い合わせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                </div>
                
                <div id="notice_jp" class="tab-content">
                    <h3>Japanese Version</h3>
                    <textarea name="expiration_notice_jp" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_notice_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has expired.
Compliance Source(C Source)サービスのアカウントの有効期限が切れました。

To continue using the service, please renew your subscription by making a payment.
サービスの継続利用のため、お支払いによりサブスクリプションを更新してください。

Please contact us if you have any questions.
ご不明な点がございましたら、お気軽にお問い合わせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                    <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <button type="submit" name="save_emails" style="background: #42210b; color: white; padding: 15px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">
                Save All Email Templates
            </button>
        </div>
    </form>
</div>

<style>
.email-manager-container {
    font-family: Arial, sans-serif;
}

.email-section {
    margin-bottom: 40px;
    background: #f9f9f9;
    padding: 25px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.email-tabs {
    margin-bottom: 20px;
}

.tab-button {
    background: #ddd;
    border: none;
    padding: 10px 20px;
    margin-right: 5px;
    cursor: pointer;
    border-radius: 5px 5px 0 0;
}

.tab-button.active {
    background: #42210b;
    color: white;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.help-text {
    font-size: 12px;
    color: #666;
    margin-top: 10px;
    font-style: italic;
}

textarea {
    resize: vertical;
    min-height: 300px;
}

h3 {
    color: #42210b;
    margin-bottom: 15px;
}
</style>

<script>
function showTab(tabId) {
    // Hide all tab contents
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
        content.classList.remove('active');
    });
    
    // Remove active class from all tab buttons
    const tabButtons = document.querySelectorAll('.tab-button');
    tabButtons.forEach(button => {
        button.classList.remove('active');
    });
    
    // Show selected tab content
    document.getElementById(tabId).classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
}
</script>

<?php get_footer(); ?> 