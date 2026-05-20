const themeBtn = document.getElementById('themeToggleBtn');
if(themeBtn){
    themeBtn.addEventListener('click',function(){
        const themes=['original','dark','matrix'];
        const current=document.documentElement.getAttribute('data-theme')||'original';
        const next=themes[(themes.indexOf(current)+1)%themes.length];
        document.documentElement.setAttribute('data-theme',next);
        localStorage.setItem('nextgen_theme',next);
    });
}

// Mobile menu toggle
const mobileBtn = document.getElementById('mobileMenuToggle');
const navbarNav = document.querySelector('.navbar-nav');
if(mobileBtn && navbarNav){
    mobileBtn.addEventListener('click', function(){
        navbarNav.classList.toggle('show');
    });
}
