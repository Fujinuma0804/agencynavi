<?php

$dp_options = get_design_plus_option();
$active_sidebar = get_active_sidebar();
get_header();
?>
<?php
get_template_part( 'template-parts/page-header' );
get_template_part( 'template-parts/breadcrumb' );
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width">
    <title><?php bloginfo('name'); ?> - Application Form</title>
    <script src="https://www.google.com/recaptcha/api.js?hl=en" async defer></script>
    <script>
        // Fallback for reCAPTCHA loading issues
        window.onload = function() {
            if (typeof grecaptcha === 'undefined') {
                console.log('reCAPTCHA failed to load, trying alternative method');
                // Try alternative loading method
                var script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?hl=en&onload=onRecaptchaLoad&render=explicit';
                script.async = true;
                script.defer = true;
                document.head.appendChild(script);
            }
        };
        
        function onRecaptchaLoad() {
            if (typeof grecaptcha !== 'undefined') {
                grecaptcha.render('recaptcha-container', {
                    'sitekey': '6Ldq1J4rAAAAAPjzyVHxSqbQZHPEkUwLZb1PZPG8'
                });
            }
        }
    </script>
    <style>
        #application-form { 
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .application-container {
            max-width: 600px;
            background: #fff;
            padding: 40px 30px 30px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.08);
            position: relative;
            width: 100%;
            overflow-y: auto;
        }
        .lang-switch {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
        }
        .lang-switch button {
            padding: 8px 16px;
            border: 1px solid #ff6b6b; /* warm */
            background: #fff;
            color: #ff6b6b;
            cursor: pointer;
            font-size: 14px;
        }
        .lang-switch button:first-child {
            border-right: 0;
        }
        .lang-switch button:hover,
        .lang-switch button.active {
            background: #ff6b6b;
            color: #fff;
        }
        .application-title {
            text-align: center;
            margin-block: 30px;
            font-size: 28px;
            color: #fff;
            font-weight: bold;
            background: #ff6b6b; /* warm background */
            padding: 14px 10px;
            border-radius: 6px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .required {
            color: #dc3545;
        }
        .asterisk { color: #dc3545; }
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #ff6b6b; /* warm */
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            cursor: pointer;
            margin-top: 20px;
        }
        .submit-btn:hover {
            background: #e65a5a;
        }
        .billing-address-section {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #ff6b6b; /* warm */
        }
        .billing-address-section.show {
            display: block;
        }
        .note {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        .error {
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<section id="application-form">
    <div class="application-container">
        <!-- Language Toggle Buttons -->
        <div class="lang-switch">
            <button onclick="setLang('en')" class="active" id="lang-en">EN</button>
            <button onclick="setLang('jp')" id="lang-jp">JP</button>
        </div>

        <!-- Application Title -->
        <div class="application-title" data-en="Application Form" data-jp="申込フォーム">Application Form</div>

        <!-- Application Form -->
        <form id="applicationForm" method="post" action="javascript:void(0);">
            <?php wp_nonce_field('application_form', 'application_nonce'); ?>
            
            <!-- Organization Name -->
            <div class="form-group">
                <label for="organization_name" data-en="Organization Name *" data-jp="組織名 *">Organization Name *</label>
                <input type="text" id="organization_name" name="organization_name" required>
            </div>

            <!-- Department/Affiliation -->
            <div class="form-group">
                <label for="department" data-en="Department/Affiliation" data-jp="所属・部署">Department/Affiliation</label>
                <input type="text" id="department" name="department">
            </div>

            <!-- Name -->
            <div class="form-group">
                <label for="full_name" data-en="Name *" data-jp="氏名 *">Name *</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" data-en="Email *" data-jp="メール *">Email *</label>
                <input type="email" id="email" name="email" required>
            </div>

            <!-- Login Username -->
            <div class="form-group">
                <label for="username" data-en="Login Username *" data-jp="ログイン用ユーザー名 *">Login Username *</label>
                <input type="text" id="username" name="username"  required >
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password" data-en="Password *" data-jp="パスワード *">Password *</label>
                <input type="password" id="password" name="password" required>
                <div class="note" data-en="Password must be at least 6 characters long" data-jp="パスワードは6文字以上で入力してください">Password must be at least 6 characters long</div>
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
                <label for="confirm_password" data-en="Confirm Password *" data-jp="パスワード確認 *">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <div class="error" id="confirm_password-error"></div>
            </div>

            <!-- Payment Method -->
            <div class="form-group">
                <label for="payment_method" data-en="Payment Method *" data-jp="支払方法 *">Payment Method *</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="" data-en="Please select" data-jp="選択してください">Please select</option>
                    <option value="credit_card" data-en="Credit Card" data-jp="クレジットカード">Credit Card</option>
                    <option value="paypal" data-en="PayPal" data-jp="PayPal">PayPal</option>
                    <option value="bank_transfer" data-en="Bank Transfer" data-jp="銀行振り込み">Bank Transfer</option>
                </select>
            </div>

            <!-- Billing Address (Conditional) -->
            <div id="billing_address_section" class="billing-address-section">
                <div class="form-group">
                    <label for="billing_address" data-en="Billing Address *" data-jp="請求先住所 *">Billing Address *</label>
                    <textarea id="billing_address" name="billing_address" placeholder="Please enter your billing address for bank transfer" data-en-placeholder="Please enter your billing address for bank transfer" data-jp-placeholder="銀行振込の場合の請求先住所をご入力ください"></textarea>
                    <div class="note" data-en="Required for bank transfer payments" data-jp="銀行振り込みの場合に必要">Required for bank transfer payments</div>
                </div>
            </div>

            <!-- reCAPTCHA -->
            <div class="form-group">
                <div id="recaptcha-container" class="g-recaptcha" data-sitekey="6Ldq1J4rAAAAAPjzyVHxSqbQZHPEkUwLZb1PZPG8"></div>
                <div id="recaptcha-error" class="error" style="color: #dc3545; font-size: 12px; margin-top: 5px;"></div>
                <div id="recaptcha-loading" style="color: #666; font-size: 12px; margin-top: 5px; display: none;">
                    Loading reCAPTCHA... If this takes too long, please refresh the page.
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-btn" data-en="Submit Application" data-jp="申込を送信">Submit Application</button>

            <!-- Notice Section -->
            <div class="notice-section" style="margin-top: 24px; font-size: 14px; color: #555;">
                <div id="notice-text">
                    By submitting this form, you acknowledge that you have read and agree to the contents of the <a href="<?php echo esc_url( home_url('/compliance-sources') ); ?>" target="_blank" style="color: #0073e6; text-decoration: underline;">service page</a>.
                </div>
            </div>
            <!-- Privacy Policy Link -->
            <div class="privacy-link" style="margin-top: 12px;">
                <a href="<?php echo esc_url( home_url('/privacy-policy') ); ?>" target="_blank" style="color: #0073e6; text-decoration: underline;" data-en="Privacy Policy" data-jp="プライバシーポリシー">Privacy Policy</a>
            </div>
        </form>
    </div>

    <script>
        const serviceUrl = '<?php echo esc_url( home_url('/compliance-sources') ); ?>';
        const noticeText = document.getElementById('notice-text');

        function updateNoticeText(lang) {
            if (lang === 'en') {
                noticeText.innerHTML = `By submitting this form, you acknowledge that you have read and agree to the contents of the <a href="${serviceUrl}" target="_blank" style="color: #0073e6; text-decoration: underline;">service page</a>.`;
            } else {
                noticeText.innerHTML = `本フォームからの申込みの送信は、あなたが<a href="${serviceUrl}" target="_blank" style="color: #0073e6; text-decoration: underline;">サービス案内ページ</a>の内容を読み、同意したとみなされるものとします。`;
            }
        }

        let currentLang = 'en';

        function setLang(lang) {
            currentLang = lang;
            
            // Update button styles
            document.getElementById('lang-en').classList.toggle('active', lang === 'en');
            document.getElementById('lang-jp').classList.toggle('active', lang === 'jp');
            
            // Update all text content with data attributes
            document.querySelectorAll('[data-en]').forEach(el => {
                el.textContent = el.getAttribute('data-' + lang);
            });
            updateNoticeText(lang);

            // Update Billing Address placeholder by language
            const ba = document.getElementById('billing_address');
            if (ba) {
                const ph = ba.getAttribute(lang === 'jp' ? 'data-jp-placeholder' : 'data-en-placeholder');
                if (ph) ba.placeholder = ph;
            }

            // Ensure required asterisks are red after text switches
            styleRequiredAsterisks();
        }

        // Handle payment method change
        document.getElementById('payment_method').addEventListener('change', function() {
            const billingSection = document.getElementById('billing_address_section');
            const billingAddress = document.getElementById('billing_address');
            
            if (this.value === 'bank_transfer') {
                billingSection.classList.add('show');
                billingAddress.required = true;
            } else {
                billingSection.classList.remove('show');
                billingAddress.required = false;
                billingAddress.value = '';
            }
        });

        // Handle form submission
        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            console.log('Form submission started');
            e.preventDefault();
            
            // Clear previous messages
            const successMessage = document.getElementById('success-message');
            const errorMessage = document.getElementById('error-message');
            if (successMessage) successMessage.textContent = '';
            if (errorMessage) errorMessage.textContent = '';
            document.querySelectorAll('.error').forEach(el => el.textContent = '');
            
            // Get form data
            const formData = new FormData(this);
            formData.append('action', 'submit_application');
            formData.append('lang', currentLang);
            
            // Basic validation
            const organizationName = formData.get('organization_name');
            const fullName = formData.get('full_name');
            const email = formData.get('email');
            const username = formData.get('username');
            const password = formData.get('password');
            const confirmPassword = formData.get('confirm_password');
            const paymentMethod = formData.get('payment_method');
            
            let hasError = false;
            
            if (!organizationName || organizationName.trim() === '') {
                showError(currentLang === 'jp' ? '組織名を入力してください' : 'Please enter organization name');
                hasError = true;
            }
            
            if (!fullName || fullName.trim() === '') {
                showError(currentLang === 'jp' ? '氏名を入力してください' : 'Please enter your full name');
                hasError = true;
            }
            
            if (!email || email.trim() === '') {
                showError(currentLang === 'jp' ? 'メールアドレスを入力してください' : 'Please enter your email address');
                hasError = true;
            }
            
            if (!username || username.trim() === '') {
                showError(currentLang === 'jp' ? 'ユーザー名を入力してください' : 'Please enter username');
                hasError = true;
            } else if (username.length < 3) {
                showError(currentLang === 'jp' ? 'ユーザー名は3文字以上で入力してください' : 'Username must be at least 3 characters long');
                hasError = true;
            }
            
            if (!password || password.trim() === '') {
                showError(currentLang === 'jp' ? 'パスワードを入力してください' : 'Please enter password');
                hasError = true;
            } else if (password.length < 6) {
                showError(currentLang === 'jp' ? 'パスワードは6文字以上で入力してください' : 'Password must be at least 6 characters long');
                hasError = true;
            }
            
            if (!confirmPassword || confirmPassword.trim() === '') {
                document.getElementById('confirm_password-error').textContent = currentLang === 'jp' ? 'パスワード確認を入力してください' : 'Please confirm your password';
                hasError = true;
            } else if (password !== confirmPassword) {
                document.getElementById('confirm_password-error').textContent = currentLang === 'jp' ? 'パスワードが一致しません' : 'Passwords do not match';
                hasError = true;
            }
            
            if (!paymentMethod || paymentMethod === '') {
                showError(currentLang === 'jp' ? '支払方法を選択してください' : 'Please select a payment method');
                hasError = true;
            }
            
            // reCAPTCHA validation
            let recaptchaResponse = '';
            try {
                if (typeof grecaptcha !== 'undefined') {
                    recaptchaResponse = grecaptcha.getResponse();
                } else {
                    document.getElementById('recaptcha-error').textContent = currentLang === 'jp' ? 'reCAPTCHAが読み込まれていません。ページを更新してください。' : 'reCAPTCHA not loaded. Please refresh the page.';
                    hasError = true;
                }
            } catch (error) {
                console.error('reCAPTCHA error:', error);
                document.getElementById('recaptcha-error').textContent = currentLang === 'jp' ? 'reCAPTCHAエラーが発生しました。ページを更新してください。' : 'reCAPTCHA error occurred. Please refresh the page.';
                hasError = true;
            }
            
            if (!recaptchaResponse) {
                document.getElementById('recaptcha-error').textContent = currentLang === 'jp' ? 'reCAPTCHAを確認してください' : 'Please complete the reCAPTCHA';
                hasError = true;
            }
            
            if (hasError) {
                console.log('Validation errors found, stopping submission');
                return;
            }
            
            // Disable submit button
            const submitBtn = document.querySelector('.submit-btn');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = currentLang === 'jp' ? '送信中...' : 'Submitting...';
            
            // Add reCAPTCHA response to form data
            formData.append('g-recaptcha-response', recaptchaResponse);
            
            // If reCAPTCHA is not working, add a fallback flag
            if (!recaptchaResponse && typeof grecaptcha === 'undefined') {
                formData.append('recaptcha_fallback', 'true');
            }
            
            // Submit via AJAX
            console.log('Submitting via AJAX to:', '<?php echo admin_url('admin-ajax.php'); ?>');
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.includes('success:')) {
                    showSuccess(data.replace('success:', '').trim());
                    // Reset form after successful submission
                    setTimeout(() => {
                        this.reset();
                        document.getElementById('billing_address_section').classList.remove('show');
                        // Reset reCAPTCHA
                        <?php if (is_user_logged_in()): ?>
                            // User is logged in, redirect to home page
                            setTimeout(() => {
                                window.location.href = '<?php echo home_url('/'); ?>';
                            }, 3000);
                        <?php else: ?>
                            // User is not logged in, redirect to login page
                            setTimeout(() => {
                                window.location.href = '<?php echo home_url('/login'); ?>';
                            }, 3000);
                        <?php endif; ?>
                    }, 2000);
                } else {
                    showError(data);
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showError(currentLang === 'jp' ? 'エラーが発生しました。もう一度お試しください。' : 'An error occurred. Please try again.');
            })
            .finally(() => {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
        
        function showSuccess(message) {
            // Create success message element if it doesn't exist
            let successElement = document.getElementById('success-message');
            if (!successElement) {
                successElement = document.createElement('div');
                successElement.id = 'success-message';
                successElement.style.cssText = 'color: #28a745; font-size: 14px; margin-top: 10px; text-align: center; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;';
                document.querySelector('.submit-btn').parentNode.insertBefore(successElement, document.querySelector('.submit-btn').nextSibling);
            }
            successElement.textContent = message;
        }
        
        function showError(message) {
            // Create error message element if it doesn't exist
            let errorElement = document.getElementById('error-message');
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.id = 'error-message';
                errorElement.style.cssText = 'color: #dc3545; font-size: 14px; margin-top: 10px; text-align: center; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px;';
                document.querySelector('.submit-btn').parentNode.insertBefore(errorElement, document.querySelector('.submit-btn').nextSibling);
            }
            errorElement.textContent = message;
        }

        // Set default language on page load
        document.addEventListener('DOMContentLoaded', function() {
            setLang('en');
            styleRequiredAsterisks();
            
            // Check reCAPTCHA loading status
            setTimeout(function() {
                if (typeof grecaptcha === 'undefined') {
                    document.getElementById('recaptcha-loading').style.display = 'block';
                    document.getElementById('recaptcha-loading').textContent = currentLang === 'jp' ? 
                        'reCAPTCHAの読み込みに時間がかかっています。ページを更新してください。' : 
                        'reCAPTCHA is taking time to load. Please refresh the page.';
                }
            }, 5000); // Show loading message after 5 seconds
            
            document.querySelectorAll('.register-btn').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Redirect to application page
                    window.location.href = '<?php echo home_url('/application'); ?>';
                });
            });
        });

        // Wrap asterisks in labels to color them red
        function styleRequiredAsterisks() {
            document.querySelectorAll('.form-group label').forEach(function(label){
                const txt = label.textContent;
                if (txt.indexOf('*') !== -1) {
                    label.innerHTML = txt.replace(/\*/g, '<span class="asterisk">*</span>');
                }
            });
        }
    </script>

    </section>
<?php get_footer(); ?>
</html> 

