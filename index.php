<?php
// Direct WordPress Frontend Status & Quick Admin Link
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body>
  <div style="max-width:560px;margin:80px auto;background:#111319;border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:32px;text-align:center;">
    <h1 style="margin-bottom:8px;">Praveen Thonnnakal — DI Backend</h1>
    <p style="color:#9aa1b2;margin-bottom:20px;">WordPress Admin Panel & Headless REST API are active.</p>
    <p style="margin-bottom:24px;">
      <a href="<?php echo esc_url(admin_url()); ?>" style="background:#e0b15e;color:#08090c;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Open WordPress Admin (/wp-admin)</a>
    </p>
    <p style="font-size:12px;color:#9aa1b2;">REST API Feed: <code><?php echo esc_html(rest_url('praveen-di/v1/portfolio')); ?></code></p>
  </div>
  <?php wp_footer(); ?>
</body>
</html>
