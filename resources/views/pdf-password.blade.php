<!DOCTYPE html>
<html>
<head>
    <title>PDF Access Granted</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: #f5f5f5;
        }
        .success-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-message {
            color: #28a745;
            font-size: 18px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <h3>PDF Access Granted</h3>
        <div class="success-message">✓ Password verified successfully</div>
        @if(isset($message))
            <p>{{ $message }}</p>
        @endif
        <p>PDF Serial: <strong>{{ $serial }}</strong></p>
        <p style="color: #666; margin-top: 20px;">You can now access the PDF content here.</p>
    </div>
</body>
</html>
