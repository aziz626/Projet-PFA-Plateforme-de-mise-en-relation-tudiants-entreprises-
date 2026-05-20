
function toggleCover(id){
    var s=document.getElementById('cs-'+id),f=document.getElementById('cf-'+id);
    if(!f)return;
    var btn=s.nextElementSibling?.tagName==='SPAN'?s.nextElementSibling.nextElementSibling:s.nextElementSibling;
    if(f.style.display==='none'){s.style.display='none';f.style.display='inline';if(btn)btn.textContent='Réduire';}
    else{s.style.display='inline';f.style.display='none';if(btn)btn.textContent='Lire tout';}
}

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('appSearchInput');
    const cards = document.querySelectorAll('.app-card');
    
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase().trim();
            cards.forEach(card => {
                const student = card.getAttribute('data-student') || '';
                const job = card.getAttribute('data-job') || '';
                if (student.includes(query) || job.includes(query)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
});
