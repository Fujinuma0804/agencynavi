<?php
/*
Template Name: Custom Login Page (No Header/Footer)
*/
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <link rel="stylesheet" href="<?php echo get_stylesheet_directory_uri(); ?>/login.css">
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width">
    <title><?php bloginfo('name'); ?> - Login</title>
    <?php wp_head(); ?>
    <style>
        .wpmem_msg {
            margin: 20px auto;
            padding: 15px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.5;
            text-align: center;
            border: none;
            position: relative;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Language Toggle Buttons -->
        <div class="lang-switch">
            <button onclick="setLang('en')" class="active" id="lang-en">EN</button>
            <button onclick="setLang('jp')" id="lang-jp">JP</button>
        </div>
        
        <!-- WP-Members Login Form -->
        <?php echo do_shortcode('[wpmem_form login]'); ?>

    </div>

    <script>
        let currentLang = 'en';

        function setLang(lang) {
            currentLang = lang;
            
            // Persist selection across reloads
            try { localStorage.setItem('login_lang', lang); } catch (e) {}
            
            // Update button styles
            document.getElementById('lang-en').classList.toggle('active', lang === 'en');
            document.getElementById('lang-jp').classList.toggle('active', lang === 'jp');
            
            // Update all text content with data attributes
            document.querySelectorAll('[data-en]').forEach(el => {
                el.textContent = el.getAttribute('data-' + lang);
            });
            
            // Update WP-Members form text
            if (typeof window.updateWpmemFormText === 'function') {
                window.updateWpmemFormText(lang);
            }
            
            // Update any visible login error
            if (typeof updateLoginErrorLanguage === 'function') {
                updateLoginErrorLanguage(lang);
            }
        }

        function updateLoginErrorLanguage(lang) {
            const containers = document.querySelectorAll('#login_error, .wpmem_msg, .message');
            containers.forEach(el => {
                // If already prepared with data-en/data-jp, just switch
                const dataNodes = el.querySelectorAll('[data-en]');
                if (dataNodes.length) {
                    dataNodes.forEach(n => {
                        const txt = n.getAttribute('data-' + lang);
                        if (txt) n.textContent = txt;
                    });
                    return;
                }

                // Otherwise, try to detect the WP/WP-Members error pattern and wrap it
                const link = el.querySelector('a[href]');
                const plain = el.textContent.trim();
                const m = plain.match(/The password you entered for the username\s+([^\s]+)\s+is incorrect\./i);
                const mUserNotReg = plain.match(/The username\s+([^\s]+)\s+is not registered on this site\. If you are unsure of your username, try your email address instead\./i);
                const mUnknown = plain.match(/Unknown username\. Check again or try your email address\./i);

                // Prepare link text
                if (link) {
                    if (!link.querySelector('[data-en]')) {
                        link.innerHTML = (lang === 'jp')
                            ? '<span data-en="Lost your password?" data-jp="パスワードをお忘れですか？" style="color:red; text-decoration: underline;">パスワードをお忘れですか？</span>'
                            : '<span data-en="Lost your password?" data-jp="パスワードをお忘れですか？" style="color:red; text-decoration: underline;">Lost your password?</span>';
                    } else {
                        const s = link.querySelector('[data-en]');
                        const txt = s.getAttribute('data-' + lang);
                        if (txt) s.textContent = txt;
                    }
                }

                if (m) {
                    const username = m[1];
                    const en = 'Error: The password you entered for the username ' + username + ' is incorrect.';
                    const jp = 'エラー：ユーザー名 ' + username + ' のパスワードが正しくありません。';
                    const current = (lang === 'jp') ? jp : en;
                    const linkHtml = link ? ' ' + link.outerHTML : '';
                    el.innerHTML = '<span data-en="' + en.replace(/"/g,'&quot;') + '" data-jp="' + jp.replace(/"/g,'&quot;') + '">' + current + '</span>' + linkHtml;
                } else if (mUserNotReg) {
                    const username = mUserNotReg[1];
                    const en = 'Error: The username ' + username + ' is not registered on this site. If you are unsure of your username, try your email address instead.';
                    const jp = 'エラー：ユーザー名 ' + username + ' はこのサイトに登録されていません。ユーザー名が不明な場合は、メールアドレスでお試しください。';
                    const current = (lang === 'jp') ? jp : en;
                    const linkHtml = link ? ' ' + link.outerHTML : '';
                    el.innerHTML = '<span data-en="' + en.replace(/"/g,'&quot;') + '" data-jp="' + jp.replace(/"/g,'&quot;') + '">' + current + '</span>' + linkHtml;
                } else if (mUnknown) {
                    const en = 'Error: Unknown username. Check again or try your email address.';
                    const jp = 'エラー：ユーザー名が見つかりません。もう一度お確かめいただくか、メールアドレスでお試しください。';
                    const current = (lang === 'jp') ? jp : en;
                    const linkHtml = link ? ' ' + link.outerHTML : '';
                    el.innerHTML = '<span data-en="' + en.replace(/"/g,'&quot;') + '" data-jp="' + jp.replace(/"/g,'&quot;') + '">' + current + '</span>' + linkHtml;
                }
            });
        }

        // Restore language on page load
        document.addEventListener('DOMContentLoaded', function() {
            let saved = 'en';
            try { saved = localStorage.getItem('login_lang') || 'en'; } catch (e) {}
            setLang(saved);
        });
    </script>

    <?php wp_footer(); ?>
</body>
</html>