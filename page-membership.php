
<?php
$dp_options = get_design_plus_option();
$active_sidebar = get_active_sidebar();
get_header();
?>
<?php
get_template_part( 'template-parts/page-header' );
get_template_part( 'template-parts/breadcrumb' );
?>

<section id="membership">

  <div class="lang-switch" >
    <button onclick="setLang('en')">EN</button>
    <button onclick="setLang('jp')">JP</button>
  </div>

  <div class="register-box">
    <div class="h-text">
        <h2 data-en="Register to view the full text!"
        data-jp="全文閲覧のために登録しましょう！" style="text-align:center font-size: 32px; font-weight:bold;">
        Register to view the full text!
        </h2>
    </div>

    <ul class="features">
      <li data-en="Organized list of public law databases and official gazettes from countries around the world!"
          data-jp="世界各国の法令データベースと官報、行政当局一覧サイトを整理したリストが閲覧可能です。">
        Organized list of public law databases and official gazettes from countries around the world!
      </li>
      <li data-en="Information is checked and updated every six months!"
          data-jp="情報は半年ごとにチェックされ、更新されます。">
        Information is checked and updated every six months!
      </li>
      <li data-en="If you belong to a corporation, multiple people within the same organization can log in with a single account."
          data-jp="もしあなたが法人に所属する場合、1つのアカウントで同一組織内の複数の人間がログイン可能です。">
        If you belong to a corporation, multiple people within the same organization can log in with a single account.
      </li>
    </ul>

    <h3 style="text-align:center" data-en="Membership fee" data-jp="会員料金" >Membership fee</h3>
    <div class="fee-box">
      <div class="fee-item">$ 300 USD</div>
      <div class="fee-item" data-en="Yearly" data-jp="年間">Yearly</div>
    </div>

    <button  class="register-btn" id="registernow"
       data-en="Register Now"
       data-jp="登録はこちらから">
       Register Now
</button>

    <h3 data-en="Payment" data-jp="お支払い">Payment</h3>
    <ul>
      <li data-en="Credit card / Paypal / Bank transfer"
          data-jp="クレジットカード ／ Paypal ／ 銀行振込">
        Credit card / Paypal / Bank transfer
      </li>
      <li data-en="After applying for membership registration, please make payment according to the instructions in the automatic reply email."
          data-jp="会員登録申請後、自動返信メールの案内に従ってお支払いが必要となります。">
        After applying for membership registration, please make payment according to the instructions in the automatic reply email.
      </li>
    </ul>

    <h3 data-en="Activation" data-jp="有効化">Activation</h3>
    <ul>
      <li data-en="Your account will be activated once payment has been confirmed."
          data-jp="お支払いが確認され次第、アカウントの有効化処理が行われます。">
        Your account will be activated once payment has been confirmed.
      </li>
      <li data-en="Activation will take 1-2 business days."
          data-jp="有効化には通常1-2営業日要します。">
        Activation will take 1-2 business days.
      </li>
    </ul>

    <h3 data-en="Account update" data-jp="アカウントの更新">Account update</h3>
    <ul>
      <li data-en="If you do not notify us of your cancellation in advance by the expiration date, your account will be automatically renewed."
          data-jp="有効期限までに事前に解約の連絡がない場合、アカウントは自動的に更新されます。">
        If you do not notify us of your cancellation in advance by the expiration date, your account will be automatically renewed.
      </li>
      <li data-en="However, if we are unable to confirm your payment, your account will not be activated."
          data-jp="ただし、お支払いが確認できない場合、アカウントは有効化されません。">
        However, if we are unable to confirm your payment, your account will not be activated.
      </li>
      <li data-en="If you pay by credit card, payment will be automatically processed every year."
          data-jp="クレジットカードでお支払いの場合、お支払いは毎年自動的に処理されます。">
        If you pay by credit card, payment will be automatically processed every year.
      </li>
      <li data-en="If you pay by PayPal or bank transfer, you will need to process your payment every year for renewal."
          data-jp="PayPalまたは銀行振込でお支払いの場合は、1年ごとに更新手続き（お支払対応）を行う必要があります。">
        If you pay by PayPal or bank transfer, you will need to process your payment every year for renewal.
      </li>
    </ul>

    <button  class="register-btn"
        id="registernow"
        data-en="Register Now"
        data-jp="登録はこちらから">
        Register Now
    </button>
  </div>

</section>

<script>
function setLang(lang) {
  // Update all text content
  document.querySelectorAll('[data-en]').forEach(el => {
    el.textContent = el.getAttribute('data-' + lang);
  });
  // Set register_lang attribute on all Register Now buttons
  document.querySelectorAll('.register-btn').forEach(function(btn) {
    btn.setAttribute('register_lang', lang === 'jp' ? 'ja' : 'en');
  });
}

document.addEventListener('DOMContentLoaded', function() {
  setLang('en');
  document.querySelectorAll('.register-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      // Redirect to application page
      window.location.href = '<?php echo home_url('/application'); ?>';
    });
  });
});

</script>
<?php get_footer(); ?>

<style>

#membership {
    font-family: Arial, sans-serif;
    margin: 0;
    /* Reduce extra space at the very top */
    padding: 8px 20px 40px;
    font-size: 18px;            /* Larger base font */
    line-height: 1.8;           /* Easier reading */
}

/* Language toggle - align with content width and reduce spacing */
.lang-switch {
  text-align: right;
    max-width: 1200px;          /* match widened content */
    margin: 0 auto 14px;        /* tighter space above, small gap below */
    display: flex;
    width: 100%;
    justify-content: end;
    align-items: center;
}

.lang-switch button {
    padding: 8px 16px;
    border: 1px solid #ff6b6b;  /* warm color */
    background: #fff;
    color: #ff6b6b;
    cursor: pointer;
}

.lang-switch button:nth-child(1) {
    border-right: 0px;
}

.lang-switch button:hover {
    background: #ff6b6b;
    color: #fff;
}

/* Widen the main information area (about 2x previous width) */
.register-box {
    max-width: 1200px;          /* was 700px */
    width: 95%;
    margin: 0 auto;
    background: #fff;
    border: 1px solid #ddd;
    padding: 28px;
    box-sizing: border-box;
}

#membership h2 {
    text-align: center;
    font-size: 32px;            /* larger title */
    margin: 0;
}

#membership h3 {
    margin-top: 36px;
    font-size: 24px;
}

#membership ul {
    list-style: none;
    padding-left: 0;
    margin: 14px 0;
}

#membership ul li {
    font-size: 18px;
    margin: 8px 0;
    padding-left: 1em;
    text-indent: -0.7em;
}

#membership ul li::before {
    content: "■ ";
    color: #333;
}

.fee-box {
    display: flex;
    justify-content: center;
    border: 1px solid #aaa;
    margin: 22px 0;
}

.fee-item {
    flex: 1;
    text-align: center;
    padding: 12px;
    border-right: 1px solid #aaa;
    font-size: 18px;
}

.fee-item:last-child {
    border-right: none;
}

/* Warm color header band */
.h-text {
    background: #ff6b6b;      /* warm (red-pink) */
    color: #fff;
    padding: 36px;
    font-size: 26px;          /* larger for catch copy */
}

/* Warm color button */
.register-btn {
    border:none;
    cursor: pointer;
    display: inline-block;
    margin: 18px auto;
    background: #ff6b6b;      /* warm */
    color: #fff;
    text-align: center;
    text-decoration: none;
    font-size: 20px;          /* bigger button text */
    padding: 14px 28px;
    border-radius: 50px;
    display: block;
    width: fit-content;
    transition: background 0.2s ease;
}

.register-btn:hover {
    background: #e65a5a;      /* darker on hover */
}

/* Responsive */
@media (max-width: 900px) {
    #membership { font-size: 17px; }
    #membership h2 { font-size: 28px; }
    #membership h3 { font-size: 22px; }
    .register-box { padding: 22px; }
}

@media (max-width: 600px) {
    .fee-box { flex-direction: column; }
    .fee-item { border-right: none; border-bottom: 1px solid #aaa; }
    .fee-item:last-child { border-bottom: none; }
}

</style>