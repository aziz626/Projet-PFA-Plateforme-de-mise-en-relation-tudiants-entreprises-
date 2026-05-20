// Auto-scroll to bottom of chat
(function(){
    var msgs = document.getElementById('chatMessages');
    if(msgs) msgs.scrollTop = msgs.scrollHeight;
})();
