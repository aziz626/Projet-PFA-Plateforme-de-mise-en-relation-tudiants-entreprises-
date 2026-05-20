function previewImg(input,id){
    var p=document.getElementById(id);
    if(input.files&&input.files[0]){
        var r=new FileReader();
        r.onload=function(e){p.src=e.target.result;p.style.display='block';};
        r.readAsDataURL(input.files[0]);
    }
}
