<?php /* Goes in <head> before the stylesheet: the theme is known before anything is drawn, so there is no white flash. */ ?>
<script>
(function () {
    var saved = null;
    try { saved = localStorage.getItem('bloodline-theme'); } catch (error) { /* Storage is blocked: follow the device. */ }
    var dark = saved === 'dark' || (saved !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
}());
</script>
