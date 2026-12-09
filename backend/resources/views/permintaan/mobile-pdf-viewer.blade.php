<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=3.0, user-scalable=yes">
    <title>{{ $lampiran->nama_file }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 12px;
            background: #f4f4f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #18181b;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(6px);
            border: 1px solid #e4e4e7;
            border-radius: 10px;
            padding: 8px 12px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
        }
        .zoom-controls {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-zoom {
            border: 1px solid #d4d4d8;
            background: #ffffff;
            color: #18181b;
            border-radius: 6px;
            width: 28px;
            height: 28px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        #pagesContainer {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        canvas {
            background: #ffffff;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            max-width: 100%;
            height: auto !important;
        }
        .status-msg {
            text-align: center;
            padding: 36px 16px;
            color: #52525b;
            font-size: 13.5px;
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span id="pageInfo">Memuat dokumen PDF...</span>
        <div class="zoom-controls">
            <button type="button" class="btn-zoom" id="zoomOut">−</button>
            <span id="zoomLabel" style="min-width: 42px; text-align: center; font-weight: 600;">100%</span>
            <button type="button" class="btn-zoom" id="zoomIn">+</button>
        </div>
    </div>

    <div id="statusBox" class="status-msg">Sedang merender halaman PDF...</div>
    <div id="pagesContainer"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        (function () {
            const pdfUrl = @json($fileUrl);
            const container = document.getElementById('pagesContainer');
            const statusBox = document.getElementById('statusBox');
            const pageInfo = document.getElementById('pageInfo');
            const zoomLabel = document.getElementById('zoomLabel');
            let pdfDoc = null;
            let zoomFactor = 1.0;

            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

            async function renderAllPages() {
                if (!pdfDoc) return;
                container.innerHTML = '';
                const dpr = Math.min(window.devicePixelRatio || 1, 2.5);
                const availWidth = Math.max(container.clientWidth || (window.innerWidth - 24), 280);

                for (let num = 1; num <= pdfDoc.numPages; num++) {
                    const page = await pdfDoc.getPage(num);
                    const unscaled = page.getViewport({ scale: 1 });
                    const baseScale = (availWidth / unscaled.width) * zoomFactor;
                    const viewport = page.getViewport({ scale: baseScale * dpr });

                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    canvas.style.width = Math.round(unscaled.width * baseScale) + 'px';

                    container.appendChild(canvas);
                    await page.render({ canvasContext: ctx, viewport: viewport }).promise;
                }
            }

            pdfjsLib.getDocument(pdfUrl).promise
                .then(async function (doc) {
                    pdfDoc = doc;
                    statusBox.style.display = 'none';
                    pageInfo.textContent = doc.numPages + ' halaman PDF';
                    await renderAllPages();
                })
                .catch(function (err) {
                    statusBox.innerHTML = 'Gagal merender pratinjau PDF di dalam tampilan ini.<br><br><a href="' + pdfUrl + '" style="color:#18181b;font-weight:600;">Ketuk di sini untuk mengunduh/membuka berkas PDF</a>';
                    pageInfo.textContent = 'Galat memuat PDF';
                });

            document.getElementById('zoomIn').addEventListener('click', function () {
                if (zoomFactor < 2.0) {
                    zoomFactor = Math.round((zoomFactor + 0.25) * 100) / 100;
                    zoomLabel.textContent = Math.round(zoomFactor * 100) + '%';
                    renderAllPages();
                }
            });

            document.getElementById('zoomOut').addEventListener('click', function () {
                if (zoomFactor > 0.75) {
                    zoomFactor = Math.round((zoomFactor - 0.25) * 100) / 100;
                    zoomLabel.textContent = Math.round(zoomFactor * 100) + '%';
                    renderAllPages();
                }
            });
        })();
    </script>
</body>
</html>
