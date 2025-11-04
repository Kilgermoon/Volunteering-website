<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted</title>
    <!-- Include Font Awesome for the blue tick icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .popup {
            background-color: white;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            width: 300px;
            height: 300px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .popup i {
            color: #1d4ed8;
            font-size: 5rem;
            margin-bottom: 1rem;
        }
        .popup p {
            font-size: 1.2rem;
            color: #1f2937;
            margin-bottom: 1.5rem;
        }
        .btn-primary {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body>
    <div class="overlay">
        <div class="popup">
            <i class="fas fa-check"></i>
            <p>Application successfully submitted. Please check your email in primary and spam for reply.</p>
            <a href="index.php" class="btn-primary">Back to Home</a>
        </div>
    </div>
</body>
</html>