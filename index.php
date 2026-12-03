<?php
/**
 * Default template for PRMS.
 *
 * @package PRMS
 */

defined('ABSPATH') || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<main>
    <h1>PRMS - GitHub Deployment Successful</h1>
</main>

<?php wp_footer(); ?>
</body>
</html>