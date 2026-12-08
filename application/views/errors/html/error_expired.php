<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $heading; ?></title>
    <style>
        :root {
            --error-red: #dc3545;
            --error-dark: #842029;
            --error-soft: #fff5f5;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, #f5f7fb 0%, #eef1f7 100%);
            color: #343a40;
            font: 15px/1.6 Arial, Helvetica, sans-serif;
        }

        .error-card {
            width: 100%;
            max-width: 680px;
            overflow: hidden;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 16px 48px rgba(31, 45, 61, .16);
        }

        .error-card-header {
            padding: 36px 28px 30px;
            color: #fff;
            background: linear-gradient(135deg, #c82333 0%, var(--error-red) 100%);
            text-align: center;
        }

        .error-icon {
            width: 74px;
            height: 74px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 4px solid rgba(255, 255, 255, .4);
            border-radius: 50%;
            font-size: 38px;
            font-weight: bold;
        }

        h1 {
            margin: 0;
            font-size: 25px;
            line-height: 1.25;
        }

        .error-subtitle {
            margin: 10px 0 0;
            opacity: .9;
        }

        .error-card-body {
            padding: 30px 28px 34px;
            text-align: center;
        }

        .error-message {
            margin: 0;
            padding: 16px 18px;
            border-left: 4px solid var(--error-red);
            border-radius: 5px;
            color: var(--error-dark);
            background: var(--error-soft);
            font-size: 16px;
        }

        .error-help {
            margin: 22px 0 0;
            color: #6c757d;
        }

        @media (max-width: 575px) {
            body { padding: 14px; }
            .error-card-header, .error-card-body { padding-left: 20px; padding-right: 20px; }
        }
    </style>
</head>
<body>
    <main class="error-card" role="alert" aria-labelledby="error-title">
        <header class="error-card-header">
            <div class="error-icon" aria-hidden="true">!</div>
            <h1 id="error-title"><?php echo $heading; ?></h1>
            <p class="error-subtitle">Link akses dokumen SPT tidak dapat digunakan.</p>
        </header>
    <section class="error-card-body">
            <div class="error-message"><?php echo $message; ?></div>
            <p class="error-help">Silakan gunakan link terbaru atau download ulang excel untuk mendapatkan link dokumen terbaru.</p>
        </section>
    </main>
</body>
</html>
