<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Two-factor authentication code - GameStuff</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #1a9fff 0%, #007bff 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .logo {
            display: block;
            text-align: center;
            margin-bottom: 15px;
        }
        
        .logo-text {
            font-size: 28px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }
        
        .header h1 {
            margin: 15px 0 0 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .content {
            padding: 30px;
            background: #ffffff;
        }
        
        .content h2 {
            color: #333333;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .content p {
            color: #666666;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .code-container {
            background: #f8f9fa;
            border: 2px solid #1a9fff;
            border-radius: 8px;
            padding: 25px 20px;
            text-align: center;
            margin: 25px 0;
        }
        
        .verification-code {
            font-size: 36px;
            font-weight: bold;
            color: #1a9fff;
            letter-spacing: 8px;
            font-family: 'Courier New', monospace;
            margin: 10px 0;
            display: block;
        }
        
        .code-label {
            color: #666666;
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            display: block;
        }
        
        .device-info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .device-info strong {
            color: #333333;
            font-size: 16px;
            display: block;
            margin-bottom: 10px;
        }
        
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .warning strong {
            color: #856404;
            font-size: 16px;
            display: block;
            margin-bottom: 8px;
        }
        
        .footer {
            background: #f8f9fa;
            padding: 25px;
            text-align: center;
            color: #666666;
            font-size: 14px;
            border-top: 1px solid #e9ecef;
        }
        
        .footer p {
            margin: 8px 0;
            color: #666666;
        }
        
        .security-badge {
            display: inline-block;
            background: #d4edda;
            color: #155724;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin: 10px 0;
        }
        
        /* Mobile responsiveness */
        @media only screen and (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .container {
                border-radius: 6px;
            }
            
            .header {
                padding: 25px 20px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .header h1 {
                font-size: 20px;
            }
            
            .content {
                padding: 25px 20px;
            }
            
            .verification-code {
                font-size: 28px;
                letter-spacing: 6px;
            }
            
            .footer {
                padding: 20px;
            }
        }
        
        /* Outlook specific fixes */
        .header {
            mso-style-priority: 100;
        }
        
        .verification-code {
            mso-style-priority: 100;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <span class="logo-text">🎮 GameStuff</span>
            </div>
            <h1>Two-factor authentication setup</h1>
        </div>
        
        <div class="content">
            <h2>Security verification required</h2>
            <p>Hello,</p>
            <p>You are setting up two-factor authentication for your GameStuff account. Use the verification code below to complete the setup:</p>
            
            <div class="code-container">
                <span class="code-label">Verification code</span>
                <span class="verification-code">{{ $code }}</span>
                <span class="code-label">Expires in 10 minutes</span>
            </div>
            
            <div class="device-info">
                <strong>Setup details</strong>
                <div>Time: {{ now()->format('F j, Y \a\t g:i A') }}</div>
                <div>IP address: {{ request()->ip() }}</div>
                <div>Session: Two-factor authentication setup</div>
            </div>
            
            <div class="warning">
                <strong>Security alert</strong>
                <p>This code will expire in 10 minutes. Do not share this code with anyone. If you didn't request two-factor authentication setup, please secure your account immediately by changing your password.</p>
            </div>
            
            <div style="text-align: center; margin-top: 25px;">
                <span class="security-badge">Secure authentication</span>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} GameStuff. All rights reserved.</p>
            <p>This is an automated security message - please do not reply</p>
            <p>Protecting your gaming experience</p>
        </div>
    </div>
</body>
</html>