/**
 * Zero-dependency Pure-JS single-page PDF generator embedding a high-res JPEG canvas.
 */
(function () {
  function strToBytes(str) {
    var arr = new Uint8Array(str.length);
    for (var i = 0; i < str.length; i++) {
      arr[i] = str.charCodeAt(i) & 0xff;
    }
    return arr;
  }

  function dataUrlToJpegBytes(dataUrl) {
    var b64 = dataUrl.split(',')[1];
    var bin = atob(b64);
    var bytes = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) {
      bytes[i] = bin.charCodeAt(i);
    }
    return bytes;
  }

  window.DhishanPdfBuilder = {
    fromCanvas: function (canvas) {
      var jpegUrl = canvas.toDataURL('image/jpeg', 0.96);
      var imgBytes = dataUrlToJpegBytes(jpegUrl);
      var imgW = canvas.width;
      var imgH = canvas.height;
      // Exact 4:5 portrait pass size in PDF points (540 x 675 pt)
      var pageW = 540;
      var pageH = Math.round((imgH / imgW) * pageW);

      var contentStream = 'q\n' + pageW + ' 0 0 ' + pageH + ' 0 0 cm\n/Im0 Do\nQ\n';
      var chunks = [];
      var offsets = [];
      var pos = 0;

      function pushBytes(u8) {
        chunks.push(u8);
        pos += u8.length;
      }
      function pushStr(s) {
        pushBytes(strToBytes(s));
      }

      pushStr('%PDF-1.4\n%\xE2\xE3\xCF\xD3\n');

      // Obj 1: Catalog
      offsets.push(pos);
      pushStr('1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');

      // Obj 2: Pages
      offsets.push(pos);
      pushStr('2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n');

      // Obj 3: Page
      offsets.push(pos);
      pushStr('3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + pageW + ' ' + pageH + '] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>\nendobj\n');

      // Obj 4: Image XObject
      offsets.push(pos);
      pushStr('4 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + imgW + ' /Height ' + imgH + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + imgBytes.length + ' >>\nstream\n');
      pushBytes(imgBytes);
      pushStr('\nendstream\nendobj\n');

      // Obj 5: Content Stream
      offsets.push(pos);
      pushStr('5 0 obj\n<< /Length ' + contentStream.length + ' >>\nstream\n' + contentStream + 'endstream\nendobj\n');

      var xrefPos = pos;
      pushStr('xref\n0 6\n0000000000 65535 f \n');
      for (var i = 0; i < offsets.length; i++) {
        var offStr = String(offsets[i]).padStart(10, '0');
        pushStr(offStr + ' 00000 n \n');
      }
      pushStr('trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xrefPos + '\n%%EOF');

      return new Blob(chunks, { type: 'application/pdf' });
    }
  };
})();
