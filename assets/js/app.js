// Photo Collage Creator - Main JavaScript
(function() {
    'use strict';

    // Global variables
    let canvas;
    let uploadedFiles = [];
    let currentFormat = 'a4';
    let currentOrientation = 'landscape'; // Default to landscape (wider, shorter)
    let currentDPI = 150; // Default to mobile-friendly 150 DPI
    let currentLayout = 'manual';
    let canvasWidth = 1754; // Landscape: width and height swapped
    let canvasHeight = 1240;
    const history = {
        states: [],
        currentIndex: -1,
        maxStates: 20
    };

    // Format definitions (in mm)
    const formats = {
        'a4': { width: 210, height: 297 },
        'a5': { width: 148, height: 210 },
        '10x15': { width: 100, height: 150 },
        '13x18': { width: 130, height: 180 },
        'square': { width: 200, height: 200 }
    };

    // DOM Elements
    const fileInput = document.getElementById('fileInput');
    const uploadZone = document.getElementById('uploadZone');
    const photoPreview = document.getElementById('photoPreview');
    const formatSelect = document.getElementById('format');
    const orientationSelect = document.getElementById('orientation');
    const dpiSelect = document.getElementById('dpi');
    const canvasInfo = document.getElementById('canvasInfo');
    const bgColorInput = document.getElementById('bgColor');
    const btnGenerate = document.getElementById('btnGenerate');
    const btnClear = document.getElementById('btnClear');
    const btnUndo = document.getElementById('btnUndo');
    const btnRedo = document.getElementById('btnRedo');
    const layoutManual = document.getElementById('layoutManual');
    const layoutGrid = document.getElementById('layoutGrid');
    const layoutAuto = document.getElementById('layoutAuto');
    const loading = document.getElementById('loading');
    const result = document.getElementById('result');
    const csrfToken = document.getElementById('csrfToken').value;

    // Initialize
    function init() {
        console.log('Initializing Photo Collage Creator...');
        if (window.debugLog) debugLog('Init started');

        // Wait for Fabric.js to load
        if (typeof fabric === 'undefined') {
            console.error('Fabric.js not loaded!');
            if (window.debugLog) debugLog('ERROR: Fabric.js not loaded!');
            showError('Failed to load canvas library. Please refresh the page.');
            return;
        }

        if (window.debugLog) debugLog('Fabric.js loaded OK');

        initCanvas();
        attachEventListeners();
        updateCanvasSize();

        console.log('Initialization complete');
        if (window.debugLog) debugLog('Init complete - Ready to upload');
    }

    // Initialize Fabric.js canvas
    function initCanvas() {
        canvas = new fabric.Canvas('collageCanvas', {
            backgroundColor: '#ffffff',
            preserveObjectStacking: true,
            selection: true,
            renderOnAddRemove: true
        });

        // Update canvas size
        updateCanvasDimensions();

        // Canvas events
        canvas.on('object:modified', () => {
            saveState();
            checkCanvasContent();
        });
        canvas.on('object:added', () => {
            console.log('Object added to canvas');
            saveState();
            checkCanvasContent();
            canvas.renderAll(); // Force re-render
        });
        canvas.on('object:removed', () => {
            saveState();
            checkCanvasContent();
        });

        // Initial state
        saveState();

        console.log('Canvas initialized:', canvasWidth, 'x', canvasHeight);
    }

    // Check if canvas has content
    function checkCanvasContent() {
        const hasObjects = canvas.getObjects().length > 0;
        btnGenerate.disabled = !hasObjects;

        // Update canvas info to show object count
        const objectCount = canvas.getObjects().length;

        // Update status indicator
        const statusEl = document.getElementById('canvasStatus');
        if (statusEl) {
            if (objectCount > 0) {
                statusEl.textContent = `${objectCount} photo${objectCount > 1 ? 's' : ''} on canvas`;
                statusEl.style.display = 'block';
            } else {
                statusEl.style.display = 'none';
            }
        }

        if (objectCount > 0 && window.debugLog) {
            debugLog(`Canvas now has ${objectCount} objects`);
        }
    }

    // Attach event listeners
    function attachEventListeners() {
        if (window.debugLog) debugLog('Attaching event listeners...');

        // Listen for the custom event from inline handler (iOS Safari workaround)
        window.addEventListener('filesReady', function(e) {
            if (window.debugLog) debugLog('filesReady event received!');
            const files = e.detail.files;
            if (window.debugLog) debugLog('Processing ' + files.length + ' files from event');

            // Create fake event for handleFileSelect
            const fakeEvent = { target: { files: files } };
            handleFileSelect(fakeEvent);
        });
        if (window.debugLog) debugLog('filesReady listener attached');

        // NOTE: Do NOT add fileInput change listener - it's handled by inline onchange
        // fileInput.addEventListener('change', handleFileSelect);

        // Drag and drop support
        uploadZone.addEventListener('dragover', handleDragOver);
        uploadZone.addEventListener('dragleave', handleDragLeave);
        uploadZone.addEventListener('drop', handleDrop);

        // Settings
        formatSelect.addEventListener('change', handleFormatChange);
        orientationSelect.addEventListener('change', handleOrientationChange);
        dpiSelect.addEventListener('change', handleDPIChange);
        bgColorInput.addEventListener('change', handleBgColorChange);

        // Layout buttons
        layoutManual.addEventListener('click', () => setLayout('manual'));
        layoutGrid.addEventListener('click', () => setLayout('grid'));
        layoutAuto.addEventListener('click', () => setLayout('auto'));

        // Controls
        btnClear.addEventListener('click', clearCanvas);
        btnUndo.addEventListener('click', undo);
        btnRedo.addEventListener('click', redo);
        btnGenerate.addEventListener('click', generateCollage);

        console.log('Event listeners attached');
    }

    // Convert mm to pixels based on DPI
    function mmToPixels(mm, dpi) {
        return Math.round((mm / 25.4) * dpi);
    }

    // Update canvas dimensions
    function updateCanvasDimensions() {
        const format = formats[currentFormat];
        if (!format) return;

        let width = format.width;
        let height = format.height;

        if (currentOrientation === 'landscape') {
            [width, height] = [height, width];
        }

        canvasWidth = mmToPixels(width, currentDPI);
        canvasHeight = mmToPixels(height, currentDPI);

        // Set canvas size
        canvas.setWidth(canvasWidth);
        canvas.setHeight(canvasHeight);

        // Scale canvas for mobile viewing
        scaleCanvasForDisplay();

        canvas.renderAll();
    }

    // Scale canvas for mobile display
    function scaleCanvasForDisplay() {
        const canvasElement = document.getElementById('collageCanvas');
        if (!canvasElement) return;

        const wrapper = canvasElement.parentElement;
        if (!wrapper) return;

        // Get wrapper width
        const wrapperWidth = wrapper.clientWidth;
        const wrapperPadding = 40; // padding on both sides
        const availableWidth = wrapperWidth - wrapperPadding;

        // On mobile, just use CSS to scale - don't set explicit dimensions
        if (window.innerWidth <= 768) {
            canvasElement.style.width = '100%';
            canvasElement.style.height = 'auto';
            if (window.debugLog) debugLog('Canvas: mobile auto-scale mode');
        } else if (canvasWidth > availableWidth) {
            // Desktop: scale down if too wide
            const scale = availableWidth / canvasWidth;
            canvasElement.style.width = availableWidth + 'px';
            canvasElement.style.height = (canvasHeight * scale) + 'px';
            if (window.debugLog) debugLog('Canvas scaled to ' + Math.round(scale * 100) + '%');
        } else {
            // Desktop: show at actual size
            canvasElement.style.width = canvasWidth + 'px';
            canvasElement.style.height = canvasHeight + 'px';
            if (window.debugLog) debugLog('Canvas at 100% (actual size)');
        }
    }

    // Update canvas size info
    function updateCanvasSize() {
        updateCanvasDimensions();
        canvasInfo.textContent = `${canvasWidth} × ${canvasHeight} px`;
    }

    // Handle format change
    function handleFormatChange(e) {
        currentFormat = e.target.value;
        updateCanvasSize();
    }

    // Handle orientation change
    function handleOrientationChange(e) {
        currentOrientation = e.target.value;
        updateCanvasSize();
    }

    // Handle DPI change
    function handleDPIChange(e) {
        currentDPI = parseInt(e.target.value);
        updateCanvasSize();
    }

    // Handle background color change
    function handleBgColorChange(e) {
        canvas.backgroundColor = e.target.value;
        canvas.renderAll();
    }

    // Handle drag over
    function handleDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
        uploadZone.classList.add('dragover');
    }

    // Handle drag leave
    function handleDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        uploadZone.classList.remove('dragover');
    }

    // Handle drop
    function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        uploadZone.classList.remove('dragover');

        const files = Array.from(e.dataTransfer.files);
        console.log('Files dropped:', files.length);
        uploadFiles(files);
    }

    // Handle file select
    function handleFileSelect(e) {
        if (window.debugLog) debugLog('handleFileSelect triggered!');

        const files = Array.from(e.target.files);
        console.log('Files selected:', files.length);
        if (window.debugLog) debugLog(`Files selected: ${files.length}`);

        if (files.length === 0) {
            console.log('No files selected');
            if (window.debugLog) debugLog('No files selected (cancelled)');
            return;
        }

        // Show file details
        files.forEach((f, i) => {
            if (window.debugLog) debugLog(`File ${i+1}: ${f.name} (${f.type}, ${Math.round(f.size/1024)}KB)`);
        });

        // Show immediate feedback
        uploadZone.style.borderColor = '#0071e3';
        uploadZone.style.background = 'rgba(0, 113, 227, 0.1)';

        // Add loading text
        const uploadText = uploadZone.querySelector('.upload-text');
        const originalText = uploadText.textContent;
        uploadText.textContent = `Uploading ${files.length} photo${files.length > 1 ? 's' : ''}...`;
        if (window.debugLog) debugLog('Starting upload...');

        uploadFiles(files).then(() => {
            if (window.debugLog) debugLog('Upload promise resolved');
            // Reset visual feedback
            uploadZone.style.borderColor = '';
            uploadZone.style.background = '';
            uploadText.textContent = originalText;
        }).catch((error) => {
            if (window.debugLog) debugLog('Upload promise rejected: ' + error.message);
            uploadZone.style.borderColor = '';
            uploadZone.style.background = '';
            uploadText.textContent = originalText;
        });

        // Reset input so same file can be selected again
        e.target.value = '';
    }

    // Upload files to server
    async function uploadFiles(files) {
        if (files.length === 0) {
            return Promise.resolve();
        }

        console.log('Uploading files...', files.length);
        if (window.debugLog) debugLog('uploadFiles called with ' + files.length + ' files');

        const formData = new FormData();
        files.forEach(file => {
            console.log('Adding file:', file.name, file.type, file.size);
            formData.append('photos[]', file);
        });
        formData.append('csrf_token', csrfToken);
        if (window.debugLog) debugLog('FormData prepared, CSRF added');

        try {
            console.log('Sending to server...');
            if (window.debugLog) debugLog('Fetching /collage/upload.php...');

            const response = await fetch('/collage/upload.php', {
                method: 'POST',
                body: formData
            });

            console.log('Response status:', response.status);
            if (window.debugLog) debugLog('Response status: ' + response.status);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('Server error:', errorText);
                if (window.debugLog) debugLog('ERROR: HTTP ' + response.status + ' - ' + errorText.substring(0, 200));
                throw new Error(`Upload failed (${response.status}): ${errorText.substring(0, 100)}`);
            }

            const data = await response.json();
            console.log('Upload response:', data);
            if (window.debugLog) debugLog('JSON received: ' + JSON.stringify(data).substring(0, 100));

            if (data.success) {
                console.log('Upload successful:', data.count, 'files');
                if (window.debugLog) debugLog('SUCCESS! ' + data.count + ' files uploaded');
                uploadedFiles = uploadedFiles.concat(data.files);
                if (window.debugLog) debugLog('Calling displayPhotoThumbnails...');
                displayPhotoThumbnails();

                // Show success message briefly
                const uploadText = uploadZone.querySelector('.upload-text');
                const originalText = uploadText.textContent;
                uploadText.textContent = `✓ ${data.count} photo${data.count > 1 ? 's' : ''} added!`;
                uploadText.style.color = '#34c759';

                setTimeout(() => {
                    uploadText.textContent = originalText;
                    uploadText.style.color = '';
                }, 2000);

                // Auto-add to canvas if manual mode
                if (currentLayout === 'manual') {
                    addPhotosToCanvas(data.files);
                }

                return Promise.resolve();
            } else {
                const errorMsg = data.error || 'Upload failed';
                console.error('Upload error:', errorMsg);
                alert('Upload error: ' + errorMsg);
                throw new Error(errorMsg);
            }
        } catch (error) {
            console.error('Upload error:', error);
            alert('Upload failed: ' + error.message + '\n\nPlease try again or check your internet connection.');
            return Promise.reject(error);
        }
    }

    // Display photo thumbnails
    function displayPhotoThumbnails() {
        photoPreview.innerHTML = '';

        if (uploadedFiles.length === 0) {
            return;
        }

        uploadedFiles.forEach((file, index) => {
            const thumb = document.createElement('div');
            thumb.className = 'photo-thumb';
            thumb.draggable = true;
            thumb.dataset.index = index;

            thumb.innerHTML = `
                <img src="${file.url}" alt="${file.original_name}">
                <button class="photo-thumb-remove" data-index="${index}">&times;</button>
            `;

            // Remove button event
            thumb.querySelector('.photo-thumb-remove').addEventListener('click', (e) => {
                e.stopPropagation();
                removePhoto(index);
            });

            photoPreview.appendChild(thumb);
        });

        // Scroll to show the thumbnails (especially important on mobile)
        setTimeout(() => {
            photoPreview.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);

        console.log('Displayed', uploadedFiles.length, 'thumbnails');
    }

    // Remove photo
    function removePhoto(index) {
        uploadedFiles.splice(index, 1);
        displayPhotoThumbnails();
        checkCanvasContent();
    }

    // Add photos to canvas (manual mode)
    function addPhotosToCanvas(files) {
        files.forEach((file, i) => {
            fabric.Image.fromURL(file.url, (img) => {
                if (!img) {
                    console.error('Failed to load image:', file.url);
                    return;
                }

                // Scale image to fit nicely
                const maxSize = Math.min(canvasWidth, canvasHeight) / 4;
                const scale = Math.min(maxSize / img.width, maxSize / img.height);

                img.scale(scale);
                img.set({
                    left: 100 + (i * 50),
                    top: 100 + (i * 50),
                    cornerSize: 10,
                    transparentCorners: false,
                    cornerColor: '#0071e3',
                    cornerStrokeColor: '#fff',
                    borderColor: '#0071e3',
                    rotatingPointOffset: 40
                });

                canvas.add(img);
                canvas.setActiveObject(img);
                canvas.renderAll();
            }, {
                crossOrigin: 'anonymous'
            });
        });
    }

    // Set layout mode
    function setLayout(mode) {
        console.log('setLayout called:', mode);
        if (window.debugLog) debugLog('setLayout: ' + mode + ', uploadedFiles: ' + uploadedFiles.length);

        currentLayout = mode;

        // Update button states
        [layoutManual, layoutGrid, layoutAuto].forEach(btn => btn.classList.remove('active'));

        if (mode === 'manual') layoutManual.classList.add('active');
        if (mode === 'grid') layoutGrid.classList.add('active');
        if (mode === 'auto') layoutAuto.classList.add('active');

        // Apply layout if photos exist
        if (uploadedFiles.length > 0) {
            if (window.debugLog) debugLog('Applying layout...');
            applyLayout(mode);
        } else {
            if (window.debugLog) debugLog('No uploaded files to layout');
        }
    }

    // Apply layout
    function applyLayout(mode) {
        clearCanvas();

        if (mode === 'grid') {
            applyGridLayout();
        } else if (mode === 'auto') {
            applyAutoLayout();
        } else {
            // Manual - add all photos
            addPhotosToCanvas(uploadedFiles);
        }
    }

    // Apply grid layout
    function applyGridLayout() {
        const count = uploadedFiles.length;
        console.log('applyGridLayout called, count:', count);
        if (window.debugLog) debugLog('applyGridLayout: ' + count + ' photos');

        if (count === 0) return;

        // Calculate optimal grid
        const cols = Math.ceil(Math.sqrt(count));
        const rows = Math.ceil(count / cols);

        const cellWidth = canvasWidth / cols;
        const cellHeight = canvasHeight / rows;
        const padding = Math.min(40, cellWidth * 0.05); // 5% padding or 40px max

        if (window.debugLog) debugLog(`Grid: ${cols}x${rows}, cell: ${Math.round(cellWidth)}x${Math.round(cellHeight)}`);

        let imagesLoaded = 0;

        uploadedFiles.forEach((file, i) => {
            const col = i % cols;
            const row = Math.floor(i / cols);

            fabric.Image.fromURL(file.url, (img) => {
                if (!img) {
                    console.error('Failed to load image:', file.url);
                    if (window.debugLog) debugLog('ERROR: Failed to load ' + file.url);
                    return;
                }

                if (window.debugLog) debugLog(`Grid image ${i+1}: cell [${col},${row}]`);

                const availWidth = cellWidth - (padding * 2);
                const availHeight = cellHeight - (padding * 2);

                // Scale to fit cell while maintaining aspect ratio
                const scale = Math.min(availWidth / img.width, availHeight / img.height);

                // Center image in cell
                const scaledWidth = img.width * scale;
                const scaledHeight = img.height * scale;
                const leftPos = (col * cellWidth) + padding + ((availWidth - scaledWidth) / 2);
                const topPos = (row * cellHeight) + padding + ((availHeight - scaledHeight) / 2);

                img.scale(scale);
                img.set({
                    left: leftPos,
                    top: topPos,
                    selectable: true,
                    cornerSize: 10,
                    transparentCorners: false,
                    cornerColor: '#0071e3',
                    borderColor: '#0071e3'
                });

                canvas.add(img);
                imagesLoaded++;

                if (imagesLoaded === count) {
                    canvas.renderAll();
                    if (window.debugLog) debugLog('All grid images loaded and rendered');
                }
            }, { crossOrigin: 'anonymous' });
        });

        // Scroll to canvas
        setTimeout(() => {
            const canvasElement = document.getElementById('collageCanvas');
            if (canvasElement) {
                canvasElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (window.debugLog) debugLog('Scrolled to canvas');
            }
        }, 500);
    }

    // Apply auto/artistic layout
    function applyAutoLayout() {
        const count = uploadedFiles.length;
        console.log('applyAutoLayout called, count:', count);
        if (window.debugLog) debugLog('applyAutoLayout: ' + count + ' photos');

        if (count === 0) return;

        uploadedFiles.forEach((file, i) => {
            console.log('Loading image:', file.url);
            if (window.debugLog) debugLog('Loading image ' + (i+1) + ': ' + file.url);

            fabric.Image.fromURL(file.url, (img) => {
                if (!img) {
                    console.error('Failed to load image:', file.url);
                    if (window.debugLog) debugLog('ERROR: Failed to load ' + file.url);
                    return;
                }

                if (window.debugLog) debugLog('Image ' + (i+1) + ' loaded OK, adding to canvas');

                const maxSize = Math.min(canvasWidth, canvasHeight) / 3;
                const scale = Math.min(maxSize / img.width, maxSize / img.height);

                // Random position with some overlap
                const x = Math.random() * (canvasWidth - (maxSize * 0.5));
                const y = Math.random() * (canvasHeight - (maxSize * 0.5));

                // Random rotation
                const angle = (Math.random() - 0.5) * 30; // -15 to +15 degrees

                img.scale(scale);
                img.set({
                    left: x,
                    top: y,
                    angle: angle,
                    selectable: true,
                    cornerSize: 10,
                    transparentCorners: false,
                    cornerColor: '#0071e3',
                    borderColor: '#0071e3'
                });

                canvas.add(img);
                canvas.renderAll();

                if (window.debugLog) debugLog('Image ' + (i+1) + ' added to canvas at x=' + Math.round(x) + ', y=' + Math.round(y));
            }, { crossOrigin: 'anonymous' });
        });

        // Scroll to canvas
        setTimeout(() => {
            const canvasElement = document.getElementById('collageCanvas');
            if (canvasElement) {
                canvasElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (window.debugLog) debugLog('Scrolled to canvas');
            }
        }, 500);
    }

    // Clear canvas
    function clearCanvas() {
        canvas.clear();
        canvas.backgroundColor = bgColorInput.value;
        canvas.renderAll();
        saveState();
    }

    // Save state for undo/redo
    function saveState() {
        const json = JSON.stringify(canvas.toJSON());

        // Remove future states if we're not at the end
        if (history.currentIndex < history.states.length - 1) {
            history.states = history.states.slice(0, history.currentIndex + 1);
        }

        history.states.push(json);

        // Limit history size
        if (history.states.length > history.maxStates) {
            history.states.shift();
        } else {
            history.currentIndex++;
        }

        updateUndoRedoButtons();
    }

    // Undo
    function undo() {
        if (history.currentIndex > 0) {
            history.currentIndex--;
            loadState(history.states[history.currentIndex]);
            updateUndoRedoButtons();
        }
    }

    // Redo
    function redo() {
        if (history.currentIndex < history.states.length - 1) {
            history.currentIndex++;
            loadState(history.states[history.currentIndex]);
            updateUndoRedoButtons();
        }
    }

    // Load state
    function loadState(state) {
        canvas.loadFromJSON(state, () => {
            canvas.renderAll();
        });
    }

    // Update undo/redo buttons
    function updateUndoRedoButtons() {
        btnUndo.disabled = history.currentIndex <= 0;
        btnRedo.disabled = history.currentIndex >= history.states.length - 1;
    }

    // Generate collage
    async function generateCollage() {
        if (canvas.getObjects().length === 0) {
            showError('Please add some photos to the canvas first');
            return;
        }

        console.log('Generating collage...');
        loading.style.display = 'block';
        result.style.display = 'none';
        btnGenerate.disabled = true;

        try {
            // Deselect all objects
            canvas.discardActiveObject();
            canvas.renderAll();

            // Export canvas as high-quality data URL
            const dataURL = canvas.toDataURL({
                format: 'jpeg',
                quality: 0.95,
                multiplier: 1 // Use actual canvas size
            });

            console.log('Canvas exported, data URL length:', dataURL.length);

            // Send to server
            const formData = new FormData();
            formData.append('image_data', dataURL);
            formData.append('format', 'jpeg');
            formData.append('csrf_token', csrfToken);

            const response = await fetch('/collage/generate.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`Server error: ${response.statusText}`);
            }

            const data = await response.json();

            loading.style.display = 'none';
            btnGenerate.disabled = false;

            if (data.success) {
                console.log('Collage generated successfully:', data.filename);
                showSuccess(data);
            } else {
                showError(data.error || 'Generation failed');
            }
        } catch (error) {
            console.error('Generation error:', error);
            loading.style.display = 'none';
            btnGenerate.disabled = false;
            showError('Failed to generate collage: ' + error.message);
        }
    }

    // Show success result
    function showSuccess(data) {
        result.className = 'result success';
        result.innerHTML = `
            <h3>Collage Generated Successfully!</h3>
            <p>Your collage is ready for download (${formatFileSize(data.size)}).</p>
            <a href="${data.download_url}" download="${data.filename}">
                <button style="margin-top: 16px; width: 100%;">Download Collage</button>
            </a>
        `;
        result.style.display = 'block';
        result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Show error
    function showError(message) {
        console.error('Error:', message);
        result.className = 'result error';
        result.innerHTML = `
            <h3>Error</h3>
            <p>${message}</p>
        `;
        result.style.display = 'block';
        result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Format file size
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    // Initialize app when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Rescale canvas on window resize (debounced)
    let resizeTimeout;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            if (canvas) {
                scaleCanvasForDisplay();
            }
        }, 250);
    });

    // Debug: expose canvas to console
    window.collageCanvas = canvas;

})();
