<?php
$active_sidebar = get_active_sidebar();
get_header();
?>
<main class="l-main">
<?php
get_template_part( 'template-parts/page-header' );
get_template_part( 'template-parts/breadcrumb' );

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();

		if ( $active_sidebar ) :
?>
	<div class="l-inner l-2columns">
<?php
		endif;
?>
		<article class="p-entry p-entry-page <?php echo $active_sidebar ? 'l-primary' : 'l-inner'; ?>">
<?php
		if ( has_post_thumbnail() ) :
			echo "\t\t\t<div class=\"p-entry__thumbnail\">";
			the_post_thumbnail( 'size5' );
			echo "</div>\n";
		endif;
?>
            <div class="p-entry__body p-entry-page__body">
<?php
        the_content();

        if ( ! post_password_required() ) :
            wp_link_pages( array(
                'before' => '<div class="p-page-links">',
                'after' => '</div>',
                'link_before' => '<span>',
                'link_after' => '</span>'
            ) );
        endif;
?>
            </div>
		</article>
<?php
	endwhile;

	if ( $active_sidebar ) :
		get_sidebar();
?>
	</div>
<?php
	endif;
endif;
?>



<style>
/* Animation */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(30px);}
  to { opacity: 1; transform: translateY(0);}
}

.wpmem_login,
form {
  animation: fadeIn 0.8s ease;
}
.p-footer-search__submit{
	top: 20px;
}

/* Auth & Login Form Styles */
 #wpmem_login {
  width: 50%;
  padding: 30px;
  margin: 50px auto 0;
  background: #fff;
}

form {
  max-width: 700px;
  margin-inline: auto;
  padding: 20px;
}

legend {
  font-size: 30px;
}

.form-group {
  margin-bottom: 15px;
}

input[type="text"],
input[type="email"],
input[type="password"] {
  width: 100%;
  padding: 10px;
  font-size: 18px;
  box-sizing: border-box;
}

.buttons {
  padding: 10px 20px;
  background: rgb(63, 143, 248);
  color: white;
  border: none;
  cursor: pointer;
  font-size: 18px;
  border-radius: 7px;
  width: 50%;
  transition: background 0.3s;
}

input[type="submit"]:hover {
  background: #005d8f;
  animation: buttonPulse 0.5s;
}

@keyframes buttonPulse {
  0% { box-shadow: 0 0 0 0 rgba(63,143,248, 0.7);}
  70% { box-shadow: 0 0 10px 10px rgba(63,143,248, 0);}
  100% { box-shadow: 0 0 0 0 rgba(63,143,248, 0);}
}

.text {
  font-size: 18px;
}
.text span {
  color: red;
}

.button_div {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-top: 30px;
}
.button_div label {
  display: flex;
  align-items: center;
}

#wpmem_reg{
	margin-inline: auto;
}
#wpmem_register_form{
	margin-inline: auto !important;
}
/* Responsive Styles */
@media (max-width: 768px) {
  .auth, #wpmem_login {
    width: 95%;
    padding: 20px;
    margin-top: 30px;
  }
  legend { font-size: 24px; }
  input[type="submit"] { font-size: 16px; }
  .text { font-size: 16px; }
}
@media (max-width: 480px) {
  .auth, #wpmem_login { padding: 15px; }
  legend { font-size: 22px; text-align: center; }
  input[type="submit"] { font-size: 14px; padding: 10px; }
  .text { font-size: 14px; text-align: center; }
  .button_div { flex-direction: column; align-items: center; }
}

@media (max-width: 378px) {
  .auth, #wpmem_login { padding: 15px; }
  legend { font-size: 22px; text-align: center; }
  input[type="submit"] { font-size: 14px; padding: 10px; }
  .text { font-size: 14px; text-align: center; }
  .button_div { flex-direction: column; align-items: center; }
}

</style>

</main>
<?php get_footer(); ?>


