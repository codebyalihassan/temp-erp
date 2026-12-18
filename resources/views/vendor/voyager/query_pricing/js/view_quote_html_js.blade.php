<script>
async function showDetails(button, linkType = null) {
const url = button.getAttribute("data-action")
if (url) {
let html;
if (linkType === "pdf") {
html = makePdfViewHTML(url)
} else {
html = await getHTMLOfDetail(url)
}
const container = button.closest(".container-main")
const detailContent = container.querySelector('.detail-content');
container.classList.add('container-expanded');
detailContent.innerHTML = html;
updateSelectBoxes(detailContent)
}

}
function hideDetails(button) {
const container = button.closest(".container-main")
container.classList.remove('container-expanded');
}
async function getHTMLOfDetail(url) {
try {
return await $.get(url);
} catch (error) {
console.error("Error fetching data:", error);
return null;
}
}
function updateSelectBoxes(container) {
const selectBoxes = container.querySelectorAll("select")
selectBoxes.forEach((select) => {
$(select).select2()
})
}
function makePdfViewHTML(url) {
return `<div style="width: 100%"><object data="${url}" type="application/pdf"><p>Unable to display PDF file. <a href="${url}">Download</a> instead.</p></object></div>`
}
</script>
<script>
    $('#dieline').on('shown.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var file_A = button.data('file');
        var job_name = button.data('job_name');
        var area = button.data('area');
        let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
        img = img + '<a  href="' + file_A + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + file_A + '" ><div class="carousel-caption" > <h3 style="color: black">' + job_name + '</h3> <h3 style="color: black">Area: ' + area + '</h3> </a></div> </div>';
        img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
        $("#asslide").html(img);
        var modal = $(this);
        modal.find('.modal-title').text('Dieline Images');
        modal.find('.modal-body #cid').val(id);
        modal.find('.modal-body #ref_no').val(ref_no);
        modal.find('.modal-body #ref_no').val(ref_no);
    });
</script>
