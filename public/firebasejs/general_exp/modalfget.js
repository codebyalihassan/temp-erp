// function cancel(){
//     x=0;
// }
function modalfget(element, mycall){


    const monthNames = ["January", "February", "March", "April", "May", "June",
        "July", "August", "September", "October", "November", "December"
    ];

    const d = new Date();
    const month= monthNames[d.getMonth()];
    const year=d.getFullYear();
    // console.log(month);

    element.value='';
    $(element).closest('.fire').find('.progress0').css({ 'background': 'LightBlue' });
    $(element).closest('.fire').find('.upic0').val('');
    $(element).closest('.fire').find('.progress0').width(`0%`);
    $('#save').prop('disabled', false);
    $(element).closest('.fire').find('.pic0').val('');

    const  upicid=$(element).closest('.fire').find('.upic0').attr('id');
    const    fileid=element.id;

    // $(element).closest('#fire').find('#uploading0').html('');
    // const   uploadingid=$(element).closest('#fire').find('#uploading0').attr('id');
    //   const   progressid=$(element).closest('.fire').find('.progress0').attr('id');
    console.log(upicid)
//    console.log(fileid)
    // console.log(uploadingid)
    //  console.log(progressid)

    element.addEventListener("change", function(e) {


        let files=[];
        files = e.target.files;
        // for (let i = 0; i < files.length; i++) {

        //     console.log(files[i]);
        // }

        //checks if files are selected
        if (files.length != 0) {

            let  ufiles=new Array;
            //Loops through all the selected files
            for (let i = 0; i < files.length; i++) {



                var storage = firebase.storage().ref(`bfp_exp/${month}_${year}/`+files[i].name+d);   var upload = storage.put(files[i]);

                //
                // if (document.getElementById(`${uploadingid}`).innerHTML!=`${files[i].name}<br>`){
                //     document.getElementById(
                //         `${uploadingid}`
                //     ).innerHTML += `${files[i].name}<br>`;
                //
                // }

                upload.on(
                    "state_changed",
                    function progress(snapshot) {
                        var percentage =
                            (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                        $(element).closest('.fire').find('.progress0').width(`${percentage}%`);
                        $('#save').prop('disabled', true);

                        console.log(percentage);

                    },
                    function error() {
                        alert("error uploading file");
                    },

                    function complete() {

                        var storage = firebase.storage().ref(`bfp_exp/${month}_${year}/`+files[i].name+d);

                        //get file url
                        // if(x==0){
                        //     storage.pause();
                        // }
                        storage
                            .getDownloadURL()
                            .then(function(url) {
                                console.log(url);

                                // document.getElementById(`${upicid}`).value += url + " ";
                                // var newurl=  document.getElementById(`${upicid}`).value;
                                //
                                //
                                // const searchTerm = 'http';
                                // const indexOfFirst = newurl.indexOf(searchTerm);
                                //
                                // const p=newurl.indexOf(searchTerm, (indexOfFirst +1 ));


                                // if (newurl!='' &&p!=-1){
                                //     document.getElementById(`${upicid}`).value=newurl.substr(0,p);
                                //
                                // }

                                // if ($('.upic').val()!=''){
                                //
                                //     $('#save').prop('disabled', false);
                                // }
                                $(element).closest('.fire').find('.upic0').val(url);
                                $(element).closest('.fire').find('#target1').attr("src", url);
                                ufiles.push(url);
                                console.log(files.length);

                                console.log(ufiles.length);
                                if(files.length==ufiles.length){

                                    //  console.log(ufiles);
                                    $(element).closest('.fire').find('.progress0').css({ 'background': 'Green' });
                                    mycall();

                                    //  return ufiles;
                                }
                            })
                            .catch(function(error) {
                                    // console.log("error encountered");
                                }
                            );
                    }
                );
            }
        } else {
            alert("No file chosen");
            // if ( document.getElementById(`${progressid}`).style.width=="0%" && element.previousSibling.previousSibling.value==''){
            //     alert("Try with different file")
            // }
        }




    });
}
function ok(){
    //console.log(ufiles);
    // alert('done');


    // $('#progress0').css('border-radius', '25px');
   // toastr.success("Image is uploaded successfuly");
    $('#save').prop('disabled', false);

}
