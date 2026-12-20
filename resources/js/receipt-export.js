import { toJpeg, toPng } from 'html-to-image';
import { jsPDF } from 'jspdf';

window.downloadReceiptAsImage = async (selector, filename, buttonEl) => {
    const node = document.querySelector(selector);
    if (!node) return;

    const originalText = buttonEl ? buttonEl.textContent : '';
    if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.textContent = 'Membuat gambar...';
    }

    try {
        const dataUrl = await toPng(node, {
            pixelRatio: 2,
            cacheBust: true,
            backgroundColor: '#faf6ef',
        });

        const link = document.createElement('a');
        link.download = filename.endsWith('.png') ? filename : `${filename}.png`;
        link.href = dataUrl;
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch {
        window.alert('Gagal membuat gambar nota. Pastikan semua gambar selesai dimuat, lalu coba lagi.');
    } finally {
        if (buttonEl) {
            buttonEl.disabled = false;
            buttonEl.textContent = originalText;
        }
    }
};

window.downloadReceiptAsPdf = async (selector, filename, buttonEl) => {
    const node = document.querySelector(selector);
    if (!node) return;

    const originalText = buttonEl ? buttonEl.textContent : '';
    if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.textContent = 'Mengunduh PDF...';
    }

    try {
        const imgData = await toJpeg(node, {
            quality: 0.94,
            pixelRatio: 2,
            cacheBust: true,
            backgroundColor: '#faf5ea',
        });

        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true,
        });

        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const rect = node.getBoundingClientRect();
        const ratio = rect.width > 0 ? rect.height / rect.width : pageHeight / pageWidth;

        let renderWidth = pageWidth;
        let renderHeight = renderWidth * ratio;
        if (renderHeight > pageHeight) {
            renderHeight = pageHeight;
            renderWidth = renderHeight / ratio;
        }

        const offsetX = (pageWidth - renderWidth) / 2;
        pdf.addImage(imgData, 'JPEG', offsetX, 0, renderWidth, renderHeight, undefined, 'FAST');

        const safeName = filename.endsWith('.pdf') ? filename : `${filename}.pdf`;
        pdf.save(safeName);
    } catch {
        window.alert('Gagal mengunduh PDF nota. Pastikan semua gambar selesai dimuat, lalu coba lagi.');
    } finally {
        if (buttonEl) {
            buttonEl.disabled = false;
            buttonEl.textContent = originalText;
        }
    }
};
