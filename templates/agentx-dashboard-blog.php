<?php
/*
Template Name: AgentX Dashboard Blog (No Header)
*/

// Carica WordPress core
if (!defined('ABSPATH')) { exit; }

// Evita header/footer del tema
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('agentx-dashboard-blog'); ?> style="margin:0;">
<?php
// Stampa direttamente la dashboard blog
if (class_exists('AgentX')) {
    $plugin = new AgentX();
    echo $plugin->render_user_dashboard('Dashboard Mr. AutomaBlog', 'Il tuo agente AI per la creazione automatica di contenuti');
} else if (class_exists('BlogAIPro')) {
    $plugin = new BlogAIPro();
    echo $plugin->render_user_dashboard('Dashboard Mr. AutomaBlog', 'Il tuo agente AI per la creazione automatica di contenuti');
} else {
    echo '<div style="padding:20px;">Plugin Agent‑X non disponibile.</div>';
}
?>
<?php wp_footer(); ?>
</body>
</html> 