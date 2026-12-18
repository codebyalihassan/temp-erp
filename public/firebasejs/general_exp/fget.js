var id=0;

function fget(element){

    const monthNames = ["January", "February", "March", "April", "May", "June",
        "July", "August", "September", "October", "November", "December"
    ];

    const d = new Date();
    const month= monthNames[d.getMonth()];
    const year=d.getFullYear();


    $(element).closest('tr').find('.upload_text').text(" Upload Image");
    //  console.log(element.previousSibling.previousSibling.innerText)

    //console.log($(element).closest('tr').find('.upic').val());
    $(element).closest('tr').find('.upic').val('');





    $(element).closest('tr').find('.upload').css("background-color", "red");
    element.value='';




    const  upicid=$(element).closest('tr').find('.upic').attr('id');
    const    fileid=element.id;




    // const   progressid=element.nextSibling.nextSibling.nextSibling.nextSibling.nextSibling.nextSibling.id;
    //  console.log(upicid)
    // console.log(fileid)



    element.addEventListener("change", function(e) {
        //   console.log(element.value)

        if(element.value!=''){
            $(element).closest('tr').find('.upload_text').text(" Uploading...");
            // element.previousSibling.previousSibling.innerHTML=" Uploading...";
        }


        let files=[];
        files = e.target.files;
        // for (let i = 0; i < files.length; i++) {

        //     console.log(files[i]);
        // }

        //checks if files are selected
        if (files.length != 0) {

            ufiles=new Array;
            //Loops through all the selected files
            for (let i = 0; i < files.length; i++) {



                var storage = firebase.storage().ref(`bfp_exp/${month}_${year}/`+files[i].name+d);   var upload = storage.put(files[i]);




                upload.on(
                    "state_changed",
                    function progress(snapshot) {
                        var percentage =
                            (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                        percentage=Math.round(percentage);



                        console.log(percentage)
                        $('#submits').prop('disabled', true);
                        $(element).closest('tr').find('.upload').css("background-color", "red");
                        $(element).closest('tr').find('.upload_text').text(" Uploading...");

                        if(element.value=='' && percentage>0){
                            upload.cancel()
                            console.log('cancelled');
                            $('#submits').prop('disabled', false);
                            // element.previousSibling.previousSibling.innerText=" Upload Image";
                            $(element).closest('tr').find('.upload_text').text(" Upload Image");

                        }



                    },
                    function error() {
                        // alert("error uploading file");
                    },

                    function complete() {





                        var storage = firebase.storage().ref(`bfp_exp/${month}_${year}/`+files[i].name+d);

                        //get file url
                        if(x==0){
                            storage.pause();
                        }
                        storage
                            .getDownloadURL()
                            .then(function(url) {
                                //  console.log(url);
                                //
                                // document.getElementById(`${upicid}`).value += url + " ";
                                // var newurl=  document.getElementById(`${upicid}`).value;
                                //
                                //
                                // const searchTerm = 'http';
                                // const indexOfFirst = newurl.indexOf(searchTerm);
                                //
                                // const p=newurl.indexOf(searchTerm, (indexOfFirst +1 ))
                                //
                                //
                                // if (newurl!='' &&p!=-1){
                                //     document.getElementById(`${upicid}`).value=newurl.substr(0,p);
                                //
                                // }

                                $(element).closest('tr').find('.upic').val(url);

                                if ($(element).closest('tr').find('.upic').val()!=''){

                                    $('#submits').prop('disabled', false);
                                    $(element).closest('tr').find('.upload').css("background-color", "green");
                                    //  element.previousSibling.previousSibling.innerHTML=" Uploaded";
                                    $(element).closest('tr').find('.upload_text').text(" Uploaded");





                                }

                                ufiles.push(url);

                                if(files.length==ufiles.length){

                                    // console.log(ufiles);

                                    return ufiles;

                                }


                            })
                            .catch(function(error) {
                                console.log("error encountered");
                            });
                    }
                );
            }
        } else {
            alert("No file chosen");
            if ( element.previousSibling.previousSibling.value==''){
                //  alert("Try with different file")
            }
        }




    });
}
