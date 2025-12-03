<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Photo Collage Creator - Smart Layout & Print Tool</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-x: hidden;
            width: 100%;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'SF Pro Text', 'Helvetica Neue', sans-serif;
            background: #fbfbfd;
            color: #1d1d1f;
            min-height: 100vh;
            line-height: 1.47059;
            font-size: 17px;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: #000000;
                color: #f5f5f7;
            }
        }

        .container {
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
            padding: 40px 20px;
            overflow-x: hidden;
        }

        @media (min-width: 1600px) {
            .container {
                max-width: 1600px;
                padding: 60px 40px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px 12px;
            }
        }

        .header {
            text-align: center;
            margin-bottom: 48px;
            animation: fadeIn 0.8s cubic-bezier(0.28, 0.11, 0.32, 1);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            font-size: clamp(40px, 5vw, 56px);
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 12px;
            letter-spacing: -0.009em;
            line-height: 1.0834933333;
        }

        @media (prefers-color-scheme: dark) {
            .logo {
                color: #f5f5f7;
            }
        }

        .subtitle {
            font-size: 19px;
            font-weight: 400;
            color: #6e6e73;
            letter-spacing: 0.011em;
        }

        @media (prefers-color-scheme: dark) {
            .subtitle {
                color: #a1a1a6;
            }
        }

        .main-content {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 32px;
            animation: fadeIn 0.8s cubic-bezier(0.28, 0.11, 0.32, 1) 0.2s backwards;
            width: 100%;
            max-width: 100%;
        }

        @media (max-width: 1200px) {
            .main-content {
                grid-template-columns: 300px 1fr;
                gap: 24px;
            }
        }

        @media (max-width: 968px) {
            .main-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        .sidebar {
            background: #fff;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 2px 4px 24px rgba(0, 0, 0, 0.08);
            height: fit-content;
            position: sticky;
            top: 20px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        @media (prefers-color-scheme: dark) {
            .sidebar {
                background: #1d1d1f;
                box-shadow: 2px 4px 24px rgba(0, 0, 0, 0.5);
            }
        }

        @media (max-width: 1200px) {
            .sidebar {
                padding: 24px;
            }
        }

        @media (max-width: 968px) {
            .sidebar {
                position: static;
                padding: 24px;
            }
        }

        .canvas-area {
            background: #fff;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 2px 4px 24px rgba(0, 0, 0, 0.08);
            min-height: 600px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow: hidden;
        }

        @media (prefers-color-scheme: dark) {
            .canvas-area {
                background: #1d1d1f;
                box-shadow: 2px 4px 24px rgba(0, 0, 0, 0.5);
            }
        }

        @media (max-width: 1200px) {
            .canvas-area {
                padding: 32px;
            }
        }

        @media (max-width: 968px) {
            .canvas-area {
                padding: 24px;
                min-height: 500px;
            }
        }

        .section-title {
            font-size: 21px;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 20px;
            letter-spacing: -0.003em;
        }

        @media (prefers-color-scheme: dark) {
            .section-title {
                color: #f5f5f7;
            }
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1d1d1f;
            font-size: 15px;
        }

        @media (prefers-color-scheme: dark) {
            label {
                color: #f5f5f7;
            }
        }

        select, input[type="number"], input[type="text"], input[type="color"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d2d2d7;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            background: #fff;
            color: #1d1d1f;
            transition: all 0.2s cubic-bezier(0.28, 0.11, 0.32, 1);
        }

        @media (prefers-color-scheme: dark) {
            select, input[type="number"], input[type="text"], input[type="color"] {
                background: #2d2d2f;
                border-color: #424245;
                color: #f5f5f7;
            }
        }

        select:focus, input:focus {
            outline: none;
            border-color: #0071e3;
            box-shadow: 0 0 0 4px rgba(0, 113, 227, 0.1);
        }

        @media (prefers-color-scheme: dark) {
            select:focus, input:focus {
                border-color: #2997ff;
                box-shadow: 0 0 0 4px rgba(41, 151, 255, 0.15);
            }
        }

        .upload-zone {
            border: 2px dashed #d2d2d7;
            border-radius: 18px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.28, 0.11, 0.32, 1);
            margin-bottom: 24px;
            background: rgba(0, 113, 227, 0.02);
            -webkit-tap-highlight-color: rgba(0, 113, 227, 0.1);
            user-select: none;
            -webkit-user-select: none;
            touch-action: manipulation;
            position: relative;
        }

        @media (prefers-color-scheme: dark) {
            .upload-zone {
                border-color: #424245;
                background: rgba(41, 151, 255, 0.05);
            }
        }

        @media (hover: hover) {
            .upload-zone:hover {
                border-color: #0071e3;
                background: rgba(0, 113, 227, 0.05);
            }
        }

        @media (prefers-color-scheme: dark) and (hover: hover) {
            .upload-zone:hover {
                border-color: #2997ff;
                background: rgba(41, 151, 255, 0.1);
            }
        }

        .upload-zone.dragover {
            border-color: #0071e3;
            background: rgba(0, 113, 227, 0.1);
            transform: scale(1.01);
            border-style: solid;
        }

        .upload-zone:active {
            background: rgba(0, 113, 227, 0.08);
            transform: scale(0.99);
        }

        @media (prefers-color-scheme: dark) {
            .upload-zone:active {
                background: rgba(41, 151, 255, 0.12);
            }
        }

        .upload-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .upload-text {
            font-size: 17px;
            color: #1d1d1f;
            margin-bottom: 8px;
        }

        @media (prefers-color-scheme: dark) {
            .upload-text {
                color: #f5f5f7;
            }
        }

        .upload-hint {
            font-size: 13px;
            color: #6e6e73;
        }

        @media (prefers-color-scheme: dark) {
            .upload-hint {
                color: #a1a1a6;
            }
        }

        .photo-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 12px;
            margin-top: 20px;
            min-height: 40px;
        }

        @media (max-width: 768px) {
            .photo-preview {
                grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
            }
        }

        .photo-thumb {
            position: relative;
            aspect-ratio: 1;
            border-radius: 12px;
            overflow: hidden;
            background: #f5f5f7;
            cursor: move;
        }

        @media (prefers-color-scheme: dark) {
            .photo-thumb {
                background: #2d2d2f;
            }
        }

        .photo-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-thumb-remove {
            position: absolute;
            top: 4px;
            right: 4px;
            background: rgba(255, 59, 48, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.2s;
        }

        .photo-thumb:hover .photo-thumb-remove {
            opacity: 1;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #0071e3;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.28, 0.11, 0.32, 1);
            box-shadow: 0 4px 16px rgba(0, 113, 227, 0.15);
            min-height: 44px; /* Touch-friendly minimum */
        }

        @media (hover: hover) {
            button:hover {
                background: #0077ed;
                transform: scale(1.02);
                box-shadow: 0 6px 20px rgba(0, 113, 227, 0.25);
            }
        }

        button:active {
            transform: scale(0.98);
        }

        button:disabled {
            background: #d2d2d7;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
            opacity: 0.6;
        }

        @media (prefers-color-scheme: dark) {
            button:disabled {
                background: #424245;
            }
        }

        button.secondary {
            background: #f5f5f7;
            color: #1d1d1f;
            box-shadow: none;
            margin-top: 0;
        }

        @media (prefers-color-scheme: dark) {
            button.secondary {
                background: #2d2d2f;
                color: #f5f5f7;
            }
        }

        @media (hover: hover) {
            button.secondary:hover {
                background: #e8e8ed;
            }
        }

        @media (prefers-color-scheme: dark) and (hover: hover) {
            button.secondary:hover {
                background: #3d3d3f;
            }
        }

        .canvas-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 500px;
            border: 1px solid #d2d2d7;
            border-radius: 18px;
            background: repeating-conic-gradient(#f5f5f7 0% 25%, #fff 0% 50%) 50% / 20px 20px;
            padding: 20px;
            overflow: auto;
            max-width: 100%;
            width: 100%;
            position: relative;
        }

        .canvas-wrapper canvas {
            max-width: 100%;
            height: auto !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            display: block;
        }

        /* Mobile-specific canvas scaling */
        @media (max-width: 768px) {
            .canvas-wrapper {
                min-height: auto;
                padding: 12px;
                overflow: visible;
            }

            .canvas-wrapper canvas {
                width: 100% !important;
                height: auto !important;
                max-height: none !important;
            }
        }

        @media (prefers-color-scheme: dark) {
            .canvas-wrapper {
                border-color: #424245;
                background: repeating-conic-gradient(#1d1d1f 0% 25%, #2d2d2f 0% 50%) 50% / 20px 20px;
            }
        }

        .canvas-controls {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .canvas-controls button {
            min-width: 0;
            padding: 12px;
            font-size: 14px;
        }

        @media (max-width: 968px) {
            .canvas-controls {
                gap: 8px;
            }

            .canvas-controls button {
                padding: 11px;
                font-size: 13px;
            }
        }

        .info-box {
            background: rgba(0, 113, 227, 0.05);
            border: 1px solid rgba(0, 113, 227, 0.2);
            border-radius: 12px;
            padding: 16px;
            font-size: 13px;
            color: #1d1d1f;
            margin-top: 20px;
        }

        @media (prefers-color-scheme: dark) {
            .info-box {
                background: rgba(41, 151, 255, 0.08);
                border-color: rgba(41, 151, 255, 0.3);
                color: #f5f5f7;
            }
        }

        .info-box strong {
            display: block;
            margin-bottom: 4px;
            color: #0071e3;
        }

        @media (prefers-color-scheme: dark) {
            .info-box strong {
                color: #2997ff;
            }
        }

        .loading {
            text-align: center;
            color: #0071e3;
            padding: 40px;
            font-size: 17px;
            display: none;
        }

        @media (prefers-color-scheme: dark) {
            .loading {
                color: #2997ff;
            }
        }

        .loading p {
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        .result {
            margin-top: 24px;
            padding: 24px;
            border-radius: 18px;
            display: none;
            animation: slideUp 0.6s cubic-bezier(0.28, 0.11, 0.32, 1);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .result.success {
            background: rgba(52, 199, 89, 0.1);
            border: 1px solid rgba(52, 199, 89, 0.3);
        }

        @media (prefers-color-scheme: dark) {
            .result.success {
                background: rgba(52, 199, 89, 0.15);
                border-color: rgba(52, 199, 89, 0.4);
            }
        }

        .result.error {
            background: rgba(255, 59, 48, 0.1);
            border: 1px solid rgba(255, 59, 48, 0.3);
        }

        @media (prefers-color-scheme: dark) {
            .result.error {
                background: rgba(255, 59, 48, 0.15);
                border-color: rgba(255, 59, 48, 0.4);
            }
        }

        .result h3 {
            margin: 0 0 12px 0;
            font-size: 21px;
            font-weight: 600;
        }

        .result.success h3 {
            color: #34c759;
        }

        .result.error h3 {
            color: #ff3b30;
        }

        .result a {
            display: inline-block;
            margin-top: 12px;
            color: #0071e3;
            text-decoration: none;
            font-weight: 500;
        }

        @media (prefers-color-scheme: dark) {
            .result a {
                color: #2997ff;
            }
        }

        .result a:hover {
            text-decoration: underline;
        }

        input[type="file"] {
            position: absolute;
            opacity: 0.01;  /* Slightly visible for iOS - can't be 0 */
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            cursor: pointer;
            z-index: 10;
            font-size: 0;  /* Hide the "Choose File" text */
        }

        .btn-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 20px;
        }

        .btn-group button {
            font-size: 14px;
            padding: 12px;
            background: #f5f5f7;
            color: #1d1d1f;
            box-shadow: none;
        }

        @media (prefers-color-scheme: dark) {
            .btn-group button {
                background: #2d2d2f;
                color: #f5f5f7;
            }
        }

        .btn-group button.active {
            background: #0071e3;
            color: white;
            box-shadow: 0 2px 8px rgba(0, 113, 227, 0.2);
        }

        @media (prefers-color-scheme: dark) {
            .btn-group button.active {
                background: #2997ff;
            }
        }

        @media (max-width: 968px) {
            .btn-group {
                gap: 6px;
            }

            .btn-group button {
                font-size: 13px;
                padding: 11px;
            }
        }

        /* Mobile optimizations */
        @media (max-width: 640px) {
            .container {
                padding: 16px 12px;
            }

            .header {
                margin-bottom: 20px;
            }

            .logo {
                font-size: 28px;
                margin-bottom: 6px;
            }

            .subtitle {
                font-size: 15px;
            }

            .sidebar {
                padding: 20px;
                border-radius: 18px;
            }

            .canvas-area {
                padding: 20px;
                border-radius: 18px;
                min-height: auto;
            }

            .section-title {
                font-size: 18px;
                margin-bottom: 14px;
            }

            .upload-zone {
                padding: 28px 16px;
                margin-bottom: 16px;
            }

            .upload-icon {
                font-size: 32px;
                margin-bottom: 6px;
            }

            .upload-text {
                font-size: 15px;
            }

            .upload-hint {
                font-size: 12px;
            }

            .form-group {
                margin-bottom: 14px;
            }

            label {
                font-size: 14px;
                margin-bottom: 6px;
            }

            select, input[type="number"], input[type="text"], input[type="color"] {
                font-size: 14px;
                padding: 10px 12px;
            }

            .info-box {
                padding: 12px;
                font-size: 12px;
                margin-top: 14px;
            }

            .photo-preview {
                grid-template-columns: repeat(auto-fill, minmax(65px, 1fr));
                gap: 10px;
            }

            .canvas-wrapper {
                min-height: 250px;
                padding: 10px;
            }

            #canvasStatus {
                font-size: 11px;
                padding: 5px 10px;
                top: 8px;
                right: 8px;
            }

            button {
                font-size: 14px;
            }

            #btnGenerate {
                margin-top: 20px !important;
            }

            hr {
                margin: 18px 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="logo">Photo Collage Creator</h1>
            <p class="subtitle">Design and export printable photo collages</p>
        </div>

        <div class="main-content">
            <!-- Sidebar -->
            <div class="sidebar">
                <h2 class="section-title">Canvas Settings</h2>

                <div class="form-group">
                    <label for="format">Paper Format</label>
                    <select id="format">
                        <option value="a4">A4 (210×297 mm)</option>
                        <option value="a5">A5 (148×210 mm)</option>
                        <option value="10x15">10×15 cm</option>
                        <option value="13x18">13×18 cm</option>
                        <option value="square">Square (20×20 cm)</option>
                        <option value="custom">Custom Size</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="orientation">Orientation</label>
                    <select id="orientation">
                        <option value="portrait">Portrait</option>
                        <option value="landscape" selected>Landscape</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="dpi">DPI (Print Quality)</label>
                    <select id="dpi">
                        <option value="150" selected>150 DPI (Mobile Friendly)</option>
                        <option value="200">200 DPI (Good Quality)</option>
                        <option value="300">300 DPI (High Quality)</option>
                    </select>
                </div>

                <div class="info-box">
                    <strong>Canvas Size:</strong>
                    <span id="canvasInfo">1754 × 1240 px</span>
                    <br>
                    <small style="opacity: 0.8; font-size: 11px; margin-top: 4px; display: block;">Canvas matches paper proportions. Scroll to view full area on mobile.</small>
                </div>

                <hr style="border: none; border-top: 1px solid #d2d2d7; margin: 24px 0;">

                <h2 class="section-title">Upload Photos</h2>

                <div class="upload-zone" id="uploadZone">
                    <input type="file" id="fileInput" accept="image/*,.heic,.heif" multiple onchange="window.handleFileInputChange(this)">
                    <div class="upload-icon" style="pointer-events: none;">📸</div>
                    <div class="upload-text" style="pointer-events: none;">Tap to choose photos or take a picture</div>
                    <div class="upload-hint" style="pointer-events: none;">JPG, PNG, WEBP, HEIC • Max 30MB total</div>
                </div>

                <div class="photo-preview" id="photoPreview"></div>

                <hr style="border: none; border-top: 1px solid #d2d2d7; margin: 24px 0;">

                <h2 class="section-title">Background</h2>

                <div class="form-group">
                    <label for="bgColor">Background Color</label>
                    <input type="color" id="bgColor" value="#ffffff">
                </div>
            </div>

            <!-- Canvas Area -->
            <div class="canvas-area">
                <h2 class="section-title">Collage Canvas</h2>

                <div class="btn-group">
                    <button id="layoutManual" class="active">Manual</button>
                    <button id="layoutGrid">Grid</button>
                    <button id="layoutAuto">Artistic</button>
                </div>

                <div class="canvas-controls">
                    <button id="btnClear" class="secondary">Clear Canvas</button>
                    <button id="btnUndo" class="secondary">Undo</button>
                    <button id="btnRedo" class="secondary">Redo</button>
                </div>

                <div class="canvas-wrapper">
                    <canvas id="collageCanvas"></canvas>
                    <div id="canvasStatus" style="position: absolute; top: 10px; right: 10px; background: rgba(0, 113, 227, 0.9); color: white; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 500; display: none; z-index: 100;">0 photos</div>
                </div>

                <div class="loading" id="loading">
                    <p>Generating your collage...</p>
                </div>

                <div class="result" id="result"></div>

                <button id="btnGenerate" style="margin-top: 24px;" disabled>Generate Collage</button>
            </div>
        </div>
    </div>

    <input type="hidden" id="csrfToken" value="<?php echo $_SESSION['csrf_token']; ?>">

    <script>
        // Silent Debug Logger - logs to server only
        window.debugLog = function(msg) {
            const time = new Date().toLocaleTimeString();
            const fullMsg = `[${time}] ${msg}`;
            console.log('[DEBUG]', msg);

            // Send to server silently
            fetch('/collage/log.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'message=' + encodeURIComponent(fullMsg)
            }).catch(err => console.error('Log save failed:', err));
        };

        // Catch all errors
        window.addEventListener('error', function(e) {
            debugLog('ERROR: ' + e.message + ' at ' + e.filename + ':' + e.lineno);
        });

        debugLog('Page loaded');
        debugLog('User agent: ' + navigator.userAgent);

        // File input handler - defined early so inline onchange can call it
        window.handleFileInputChange = function(input) {
            debugLog('handleFileInputChange called!');
            debugLog('Files selected: ' + input.files.length);

            if (input.files.length === 0) {
                debugLog('No files selected');
                return;
            }

            // Store files globally so app.js can access them
            window.pendingFiles = Array.from(input.files);
            debugLog('Files stored, waiting for app.js to process...');

            // Trigger event that app.js will listen for
            const event = new CustomEvent('filesReady', { detail: { files: window.pendingFiles } });
            window.dispatchEvent(event);
        };
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script>
    <script src="/collage/assets/js/app.js"></script>
</body>
</html>
