const emailListingTab = $('#email-listing-tab');
const emailViewTab = $('#email-view-tab');
const dropdownContent = $('.dropdown-content');
const composeModal = $("#composeModal")
const sideMenuSingleTab = document.querySelectorAll(".side-menu-single-tab");
const refreshBtn = document.getElementById("refresh");
const voyagerLoader = document.getElementById('voyager-loader')
const composeForm = document.getElementById('composeForm')
const deleteBtn = document.getElementById("delete");
const restoreBtn = document.getElementById("restore");
const checkAllCheckbox = document.getElementById("check-all");
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const userId = document.getElementById("user_id");
const formSubmitButton = document.getElementById("form-submit-btn");


Pusher.logToConsole = true;

const pusher = new Pusher('04e30344151bdafa93a7', {
    cluster: 'mt1'
});

const channel = pusher.subscribe(`inbox-${userId.value}`);
channel.bind('receive-email', async function(data) {
    let openedFolder = openedFolderName()
    if(openedFolder === 'inbox') {
        const html = await $.get("/admin/append-new-email", data.message);
        const element = document.getElementById("main-listings")
        if (element) {
            element.innerHTML = html + element.innerHTML;
        }
    }
    updateCount('inbox', 'add', 1);

});



composeForm.addEventListener('submit', async function (e) {
    e.preventDefault();

    formSubmitButton.setAttribute('disabled','true')

    // showLoader();

    let textarea = document.getElementById('summary');
    let tempDiv = document.createElement('div');
    tempDiv.innerHTML = textarea.value;

    textarea.textContent = await processImages(tempDiv);

    const formData = new FormData(this);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', '/admin/emails/', true);

    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            const response = JSON.parse(xhr.responseText);
            if (response.status) {

                const folderName = openedFolderName();

                if (folderName === 'sent') {
                    refreshListing();
                }

                updateCount('sent', 'add', 1);
                // hideLoader();

                composeModal.modal('hide');
                composeForm.reset();
                toastr.success(response.message);
            } else {
                toastr.error(response.message);

            }
        } else {
            console.error('Error:', xhr.statusText);
        }

        formSubmitButton.removeAttribute('disabled');
    };

    xhr.onerror = function () {
        console.error('Network error');
    };

    xhr.send(formData);
});

document.addEventListener('click', function (event) {
    if (event.target.classList.length > 0) {
        const className = event.target.classList[0];
        if (className !== "voyager-dot-3") {
            let dropdowns = document.getElementsByClassName("dropdown-content");
            for (let i = 0; i < dropdowns.length; i++) {
                let openDropdown = dropdowns[i];
                if (openDropdown.classList.contains('show')) {
                    openDropdown.classList.remove('show');
                }
            }
        }
    }

    if (event.target === checkAllCheckbox) {
        let checkVar = checkAllCheckbox.checked;
        let checkboxes = document.getElementsByClassName("input-check");
        checkboxes.forEach(function (element) {
            element.checked = checkVar;
        });
    }

    if (event.target.classList.contains('input-check')) {
        const allCheckBoxes = document.querySelectorAll('.input-check');
        let checkAll = true;

        allCheckBoxes.forEach(function (element) {
            if (!element.checked) {
                checkAll = false;
                return;
            }
        });

        if (checkAll) {
            document.getElementById('check-all').checked = true;
        } else {
            document.getElementById('check-all').checked = false;
        }
    }

    if (event.target === deleteBtn || event.target === restoreBtn) {
        let action = event.target.id;
        let ids = getCheckedIds();
        if (ids.length === 0) {
            toastr.error('You have to select at least one item')
            return
        }
        deleteOrRestoreMails(action,ids);
    }

    if (event.target === refreshBtn) {
        refreshListing(1)
    }

    if (event.target.classList.contains('side-menu-single-tab') || event.target.classList.contains('folder')) {
        let name;
        sideMenuSingleTab.forEach(function (element) {
            element.classList.remove("active");
        });
        if (event.target.classList.contains('side-menu-single-tab')) {
            event.target.classList.add("active");
            name = event.target.querySelector('.folder').getAttribute("data-name");
        } else {
            event.target.parentElement.classList.add("active");
            name = event.target.getAttribute("data-name");
        }

        let deleteBtnText = 'Delete';
        restoreBtn.classList.add('hide')
        if (name === 'trash') {
            restoreBtn.classList.remove('hide')
            deleteBtnText += ' Permanently'
        }
        deleteBtn.textContent = deleteBtnText;
        appendEmailsList(name, 1)
    }

    if (event.target.classList.contains('page')) {
        if (!event.target.classList.contains('active')) {
            const pageId = event.target.id;
            const page = pageId.replace(/^page-/i, '');
            if (page !== currentPage()) {
                const lastPage = document.getElementById("lastPage").value
                if (0 < page && page < parseInt(lastPage) + 1) {
                    appendEmailsList(openedFolderName(), page)
                }
            }
        }
    }
})

function deleteOrRestoreMails(action,ids)
{
    let folderName = openedFolderName()
    let data = {folder: folderName, ids: ids, _token: csrfToken};
    fetch('/admin/emails-to-move/' + action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(function (responseText) {
            let folders = JSON.parse(responseText)?.folders
            let message = JSON.parse(responseText)?.message
            toastr.success(message)
            updateFolderCount(folderName, ids.length, folders)
            refreshListing(1)
        })
        .catch(function (error) {
            console.error(error);
        });
}
function appendEmailsList(folderName, page) {
    $.ajax({
        url: `/admin/email-listing/${folderName}/${page}?user_id=${userId.value}`,
        method: 'GET',
        success: function (response) {
            emailListingTab.empty()
            emailViewTab.empty()
            updateCountOfFolder(folderName,response.count)
            emailListingTab.append(response.html)
        },
        error: function (xhr, status, error) {
            console.error(error);
        }
    });
}

function showDropdown(btn) {
    dropdownContent.removeClass('show')
    let id = btn.getAttribute('data-id');
    btn.closest(".menu").querySelector(".dropdown-content").classList.toggle("show");
}

function refreshListing(page = null) {
    if (!page) {
        page = currentPage()
    }
    appendEmailsList(openedFolderName(), page)
}

function openedFolderName() {
    const element = document.getElementById('folder-name');
    return element.textContent.toLowerCase();
}

function capitalizeFirstLetter(string) {
    return string.charAt(0).toUpperCase() + string.slice(1);
}

function capitalizeAllWords(string) {
    return string
        .split(' ')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

function updateFolderCount(folderName, length, folders) {
    updateCount(folderName, 'subtract', length)
    if (folderName === 'trash') {
        if (folders) {
            const keys = Object.keys(folders);
            keys.forEach(key => {
                const value = folders[key];
                if (value !== 0) {
                    updateCount(key, 'add', value)
                }
            });
        }
    } else {
        updateCount('trash', 'add', length)
    }
}

function getCheckedIds() {
    let checkboxes = document.getElementsByClassName("input-check");
    let ids = [];
    checkboxes.forEach(function (element) {
        if (element.checked) {
            let id = element.getAttribute('data-id');
            ids.push(parseInt(id));
        }
    });
    return ids;
}

async function processImages(tempDiv) {

    const imgElements = tempDiv.querySelectorAll("img");
    for (let element of imgElements) {
        let base64 = element.getAttribute('src');
        let fileName = element.getAttribute('data-filename');
        if (base64.includes(";base64,")) {
            try {
                const url = await getFirebaseURLFromBase64(base64, fileName);
                if (!url) {
                    toastr.error('An error occurred while uploading attachments');
                    return;
                }
                element.setAttribute('src', url);
            } catch (error) {
                toastr.error('An error occurred while uploading attachments');
                console.error(error);
            }
        }
    }
    return tempDiv.innerHTML;
}

function showLoader() {
    voyagerLoader.style.display = 'block'
    voyagerLoader.style.zIndex = 222222222;
    voyagerLoader.style.backgroundColor = 'rgba(255, 255, 255, 0.5)';
}

function hideLoader() {
    voyagerLoader.style.display = 'none'
    voyagerLoader.style.zIndex = 99;
    voyagerLoader.style.backgroundColor = 'white';
}

function updateCount(folderName, operator, length) {
    let folder = document.getElementById(`folder-${folderName}`)
    let count = folder.getAttribute('data-count');
    if (operator === 'add') {
        count = parseInt(count) + length;
    } else {
        count = parseInt(count) - length;
    }
    updateCountOfFolder(folderName,count,folder)
}


function updateCountOfFolder(folderName, count ,folder = null) {
    if(!folder){
        folder = document.getElementById(`folder-${folderName}`)
    }
    folder.setAttribute('data-count', count.toString());
    folder.textContent = `${capitalizeFirstLetter(folderName)} (${count})`;
}

function currentPage() {
    const pageId = document.querySelector(".page.active").id;
    return pageId.replace(/^page-/i, '');
}

function dateFormatForListings(simpleDate)
{
    const date = new Date(simpleDate);
    const year = date.getFullYear().toString().slice(-2);
    const month = ('0' + (date.getMonth() + 1)).slice(-2);
    const day = ('0' + date.getDate()).slice(-2);

    return `${day}/${month}/${year}`;
}
