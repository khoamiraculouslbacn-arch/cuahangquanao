//-----------Menu-item-------------
const toP = document.querySelector(".top")
window.addEventListener("scroll", function(){
    const X= this.pageYOffset;
    if(X>1){top.classList.add("active")}
    else {
        toP.classList.remove("active")
}
})
//-----------------Menu-SLIDEBAR-CARTEGORY-
const itemsliderbar = document.querySelectorAll(".category-left-li")
itemsliderbar.forEach(function(menu, index) {
menu.addEventListener("click",function(){ 
    menu.classList.toggle("block")
 })
})
//-------------------Product----------------
const bigImg = document.querySelector(".product-content-left-big-img img")
const smallImg = document.querySelectorAll(".product-content-left-small-img img")
smallImg.forEach(function(imgItem,X){
    imgItem.addEventListener("click",function(){
        bigImg.src = imgItem.src
    })
})
const butTon = document.querySelector(".product-content-right-bottom-top")
if(butTon){
    butTon.addEventListener("click", function(){
        document.querySelector(".product-content-right-bottom-content-big").classList.toggle("activeB")
    })
}