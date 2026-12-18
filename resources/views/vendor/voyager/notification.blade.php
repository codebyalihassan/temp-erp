<style>
    .notificationDiv {
        position: fixed;
        top: 60px;
        right: 0;
        width: 400px;
        border: 1px solid;
        box-shadow: rgba(0, 0, 0, 0.05) 0px 0px 0px 1px;
        border-radius: 5px;
        z-index: 99999;
        background-color: #f2f2f2;
        display: none;
        transition: all 1s ease-in-out;
    }

    .closeIcon {
        cursor: pointer;
        color: red;
        font-size: 17px;
        font-weight: bold;
    }

    .mainNotification {
        width: 100%;
        display: flex;
        flex-direction: column;
    }

    .notificationHeader, .notificationBody, .notificationFooter {
        width: 100%;
    }

    .header_div {
        padding: 0 15px;
        display: flex;
        width: 100%;
        justify-content: space-between;
        align-items: center;
    }

    .header_div .heading {
        font-weight: bold;
        font-size: 17px;
    }

    .allNotifications {
        width: 100%;
        border-top: 1px solid;
        border-bottom: 1px solid;
        max-height: 75vh;
        overflow-y: auto; /* Enables vertical scrolling if the content overflows */

    }

    .allNotifications ul {
        width: 100%;
        display: flex;
        flex-direction: column;
        margin-bottom: 0;
        padding-left: 0;
    }

    .allNotifications ul li {
        cursor: pointer;
        padding: 8px 5px;
        width: 100%;
        list-style: none;
        /*border-top: 1px solid black;*/
        box-shadow: rgba(0, 0, 0, 0.05) 0px 0px 0px 1px;
    }

    .allNotifications ul li:first-child {
        border-top: none;
    }

    .allNotifications ul li a {
        text-decoration: none;
    }

    .notificationFooter {
        padding: 0 15px;
    }

    /* Customize scrollbar track */
    .allNotifications::-webkit-scrollbar {
        width: 3px; /* Width of vertical scrollbar */
    }

    .allNotifications::-webkit-scrollbar-track {
        background: #f0f0f0; /* Background of the track */
        border-radius: 10px; /* Rounded corners */
    }

    /* Customize scrollbar thumb */
    .allNotifications::-webkit-scrollbar-thumb {
        background: #888; /* Color of the scrollbar thumb */
        border-radius: 10px; /* Rounded corners */
    }

    .allNotifications::-webkit-scrollbar-thumb:hover {
        background: #555; /* Change color on hover */
    }

    .notification_List {
        display: flex;
        align-items: center;
    }

    .notification_Image {
        width: 16%;
        text-align: center;
    }

    .notification_Image img {
        width: 50px;
        height: 50px;
    }
    .notification_Title{
        font-weight: bold;
    }
    .notification_Description{
        font-size: 12px;
    }

    .notification_Data {
        width: 84%;
        display: flex;
        flex-direction: column;
    }

    .notification_Description_And_Time {
        display: flex;
        justify-content: space-between;
        align-items: end;
    }
    .notification_Description{
        width: 70%;
    }
    .notification_Time{
        width: 30%;
        text-align: end;
    }

</style>
<div id="notificationSpecificDiv" class="notificationDiv">
    <div class="mainNotification">

        <div class="notificationHeader">
            <div class="header_div">
                <div class="heading">
                    Notification
                </div>
                <div class="closeIcon" id="closeNotification">
                    &times;
                </div>
            </div>
        </div>
        <div class="notificationBody">
            <div class="allNotifications">
                <ul id="notificationsUL">
                </ul>
            </div>
        </div>
        <div class="notificationFooter"></div>
    </div>

</div>
