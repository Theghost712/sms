<meta name="theme-color" content="#4A90E2" id="theme-color-meta">
<script>
(function(){
    var t=localStorage.getItem('sms-theme');
    if(t==='dark'||t==='light'){
        document.documentElement.setAttribute('data-theme',t);
    }else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches){
        document.documentElement.setAttribute('data-theme','dark');
    }
    if(t==='dark'){
        document.getElementById('theme-color-meta').setAttribute('content','#1A1A2E');
    }
})();
</script>
<link rel="stylesheet" href="<?= asset('/assets/css/mobile-first.css') ?>">
<link rel="stylesheet" href="<?= asset('/assets/css/responsive-components.css') ?>">