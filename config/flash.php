<?php
/**
 * flash.php — Output flash messages stored in $_SESSION['flash']
 * Include this file anywhere inside <body> to display flash feedback.
 */
if (!empty($_SESSION['flash'])):
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = $flash['type'] ?? 'info';   // success | error | warning | info
    $msg  = htmlspecialchars($flash['msg'] ?? '');

    $colors = [
        'success' => 'linear-gradient(135deg,#10b981,#059669)',
        'error'   => 'linear-gradient(135deg,#ef4444,#dc2626)',
        'warning' => 'linear-gradient(135deg,#f59e0b,#d97706)',
        'info'    => 'linear-gradient(135deg,#3b82f6,#2563eb)',
    ];
    $icons = [
        'success' => '✓',
        'error'   => '✕',
        'warning' => '<i class="bi bi-exclamation-triangle-fill"></i>',
        'info'    => 'ℹ',
    ];
    $bg   = $colors[$type]  ?? $colors['info'];
    $icon = $icons[$type]   ?? 'ℹ';
?>
<div id="flashMessage" style="
    position:fixed; bottom:24px; right:24px; z-index:9999;
    display:flex; align-items:center; gap:10px;
    padding:14px 22px;
    background:<?= $bg ?>;
    color:#fff; border-radius:16px;
    font-size:14px; font-weight:600; min-width:240px;
    box-shadow:0 8px 30px rgba(0,0,0,.25);
    animation:flashIn .35s ease both;
">
    <span style="font-size:18px"><?= $icon ?></span>
    <span><?= $msg ?></span>
</div>
<style>
@keyframes flashIn  { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
@keyframes flashOut { from{opacity:1;transform:translateY(0)} to{opacity:0;transform:translateY(20px)} }
</style>
<script>
(function(){
    var el = document.getElementById('flashMessage');
    if (!el) return;
    setTimeout(function(){
        el.style.animation = 'flashOut .3s ease both';
        el.addEventListener('animationend', function(){ el.remove(); }, { once:true });
    }, 3800);
})();
</script>
<?php endif; ?>
