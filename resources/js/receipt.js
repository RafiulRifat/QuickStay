import QRCode from 'qrcode';

const canvas = document.querySelector('#receipt-code');
if (canvas) {
    // Only the authenticated receipt URL. Never send booking data to another service.
    QRCode.toCanvas(canvas, window.location.origin + window.location.pathname, {
        width: 156, margin: 2, errorCorrectionLevel: 'M'
    }).then(() => { canvas.hidden=false; }).catch(() => { canvas.hidden=true; });
}
