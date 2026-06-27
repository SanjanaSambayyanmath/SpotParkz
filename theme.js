window.onload = function(){
    let mode = localStorage.getItem("mode") || "dark";
    document.body.classList.add(mode);
}

function toggleMode(){
    let body = document.body;

    if(body.classList.contains("dark")){
        body.classList.replace("dark","light");
        localStorage.setItem("mode","light");
    }else{
        body.classList.replace("light","dark");
        localStorage.setItem("mode","dark");
    }
}
<script src="theme.js"></script>