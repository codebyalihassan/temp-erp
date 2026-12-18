<!DOCTYPE html>
<html>
<head>
    <style>
        /* Add your CSS styles here */
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 20px auto; /* Added top margin */
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        h1 {
            color: #333;
            text-align: center;
        }

        p {
            font-size: 16px;
            color: #555;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007BFF;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .footer {
            text-align: center;
            margin-top: 20px; /* Added margin to the footer */
            color: #888;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Design Changes Implemented</h1>
    <p>Hello valued customer,</p>
    <p>We are excited to inform you that our designer has successfully implemented the required changes to improve your experience. To view the updated design, please click the button below:</p>
    <a class="btn" href="{{$url}}">View Changes</a>
    <p>If you have any feedback or questions, please do not hesitate to reach out to us. We appreciate your continued support.</p>
</div>
<div class="footer">
    <p>Thank you for choosing our services!</p>
</div>
</body>
</html>
