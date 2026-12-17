/**
 * DHISHAN High-Resolution Individual Pass Renderer (1080x1350)
 * Grand Times New Roman typography matching the approved GCEK Event Pass design,
 * plus PNG, PDF, and WhatsApp sharing with welcome message.
 */
(function () {
  var templatePromise = null;
  var TIMES_FONT = '"Times New Roman", Times, Georgia, serif';

  function loadTemplate() {
    if (templatePromise) return templatePromise;
    templatePromise = new Promise(function (resolve, reject) {
      var img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = function () { resolve(img); };
      img.onerror = function () { reject(new Error('Failed to load pass template artwork.')); };
      img.src = (window.DHISHAN_CONFIG?.basePath || '') + '/assets/images/pass-template.png';
    });
    return templatePromise;
  }

  function sanitizeFilename(name) {
    var clean = String(name || 'Attendee').trim().replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    return clean || 'Attendee';
  }

  function shortBranchName(dept) {
    var raw = String(dept || '').trim();
    if (!raw) return '';
    var map = {
      'civil engineering': 'Civil',
      'civil': 'Civil',
      'mechanical engineering': 'Mechanical',
      'mechanical': 'Mechanical',
      'electrical engineering': 'Electrical',
      'electrical': 'Electrical',
      'electronics & telecommunication engineering': 'ENTC',
      'electronics and telecommunication engineering': 'ENTC',
      'electronics and telecommunications': 'ENTC',
      'e&tc': 'ENTC',
      'entc': 'ENTC',
      'information technology': 'IT',
      'it': 'IT',
      'computer science & engineering': 'CSE',
      'computer science and engineering': 'CSE',
      'cse': 'CSE',
      'mca': 'MCA',
      'mtech.': 'MTech.',
      'mtech': 'MTech.',
      'm.tech': 'MTech.',
      'm.tech / postgraduate': 'MTech.'
    };
    return map[raw.toLowerCase()] || raw;
  }

  function makeGoldGradient(ctx, x1, y1, x2, y2) {
    var g = ctx.createLinearGradient(x1, y1, x2, y2);
    g.addColorStop(0, '#F9E7AE');
    g.addColorStop(0.48, '#D7B263');
    g.addColorStop(1, '#F3DA92');
    return g;
  }

  function drawFittedCenteredText(ctx, text, cx, y, maxWidth, startSize, weight, fillStyle) {
    var size = startSize;
    ctx.fillStyle = fillStyle;
    ctx.textAlign = 'center';
    while (size > 16) {
      ctx.font = weight + ' ' + size + 'px ' + TIMES_FONT;
      if (ctx.measureText(text).width <= maxWidth) break;
      size -= 1;
    }
    ctx.fillText(text, cx, y);
  }

  function drawFittedLeftText(ctx, text, x, y, maxWidth, startSize, weight, fillStyle) {
    var size = startSize;
    ctx.fillStyle = fillStyle;
    ctx.textAlign = 'left';
    while (size > 18) {
      ctx.font = weight + ' ' + size + 'px ' + TIMES_FONT;
      if (ctx.measureText(text).width <= maxWidth) break;
      size -= 1;
    }
    ctx.fillText(text, x, y);
  }

  function drawWrappedText(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
    var words = String(text || '').split(/\s+/);
    var line = '';
    var lines = [];
    for (var i = 0; i < words.length; i++) {
      var test = line ? line + ' ' + words[i] : words[i];
      if (ctx.measureText(test).width > maxWidth && line) {
        lines.push(line);
        line = words[i];
      } else {
        line = test;
      }
    }
    if (line) lines.push(line);
    if (maxLines && lines.length > maxLines) {
      lines = lines.slice(0, maxLines);
      lines[maxLines - 1] = lines[maxLines - 1].slice(0, -1) + '…';
    }
    for (var j = 0; j < lines.length; j++) {
      ctx.fillText(lines[j], x, y + j * lineHeight);
    }
  }

  function drawGoldDivider(ctx, x1, x2, y) {
    var g = ctx.createLinearGradient(x1, y, x2, y);
    g.addColorStop(0, 'rgba(198, 164, 91, 0)');
    g.addColorStop(0.18, 'rgba(229, 200, 132, 0.72)');
    g.addColorStop(0.5, 'rgba(249, 231, 174, 0.95)');
    g.addColorStop(0.82, 'rgba(229, 200, 132, 0.72)');
    g.addColorStop(1, 'rgba(198, 164, 91, 0)');
    ctx.save();
    ctx.strokeStyle = g;
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(x1, y);
    ctx.lineTo(x2, y);
    ctx.stroke();
    ctx.restore();
  }

  // Crisp gold vector icons matching the reference pass design
  function drawPassIcon(ctx, type, x, y) {
    ctx.save();
    var g = makeGoldGradient(ctx, x, y, x + 46, y + 46);
    ctx.fillStyle = g;
    ctx.strokeStyle = g;
    ctx.lineWidth = 2.6;

    if (type === 'person') {
      ctx.beginPath();
      ctx.arc(x + 23, y + 13, 10.5, 0, Math.PI * 2);
      ctx.fill();
      ctx.beginPath();
      ctx.moveTo(x + 4, y + 44);
      ctx.quadraticCurveTo(x + 4, y + 27, x + 23, y + 27);
      ctx.quadraticCurveTo(x + 42, y + 27, x + 42, y + 44);
      ctx.closePath();
      ctx.fill();
    } else if (type === 'roll') {
      ctx.beginPath();
      ctx.roundRect ? ctx.roundRect(x + 6, y + 3, 34, 40, 4) : ctx.rect(x + 6, y + 3, 34, 40);
      ctx.stroke();
      ctx.fillRect(x + 11, y + 8, 24, 6);
      for (var r = 0; r < 3; r++) {
        for (var c = 0; c < 4; c++) {
          ctx.fillRect(x + 11 + c * 6.5, y + 18 + r * 6.5, 4.2, 4.2);
        }
      }
    } else if (type === 'phone') {
      ctx.beginPath();
      ctx.moveTo(x + 10, y + 7);
      ctx.quadraticCurveTo(x + 6, y + 12, x + 9, y + 21);
      ctx.quadraticCurveTo(x + 16, y + 34, x + 29, y + 38);
      ctx.quadraticCurveTo(x + 37, y + 40, x + 41, y + 34);
      ctx.lineTo(x + 35, y + 28);
      ctx.quadraticCurveTo(x + 31, y + 29, x + 28, y + 27);
      ctx.quadraticCurveTo(x + 22, y + 23, x + 20, y + 17);
      ctx.quadraticCurveTo(x + 18, y + 13, x + 19, y + 10);
      ctx.closePath();
      ctx.fill();
    } else if (type === 'branch') {
      ctx.beginPath();
      ctx.moveTo(x + 23, y + 2);
      ctx.lineTo(x + 23, y + 12);
      ctx.stroke();
      ctx.fillRect(x + 23, y + 2, 10, 6);
      ctx.beginPath();
      ctx.moveTo(x + 10, y + 20);
      ctx.lineTo(x + 23, y + 11);
      ctx.lineTo(x + 36, y + 20);
      ctx.closePath();
      ctx.stroke();
      ctx.strokeRect(x + 12, y + 20, 22, 22);
      ctx.strokeRect(x + 4, y + 25, 8, 17);
      ctx.strokeRect(x + 34, y + 25, 8, 17);
      ctx.fillRect(x + 20, y + 29, 6, 13);
    } else if (type === 'year') {
      ctx.beginPath();
      ctx.moveTo(x + 2, y + 18);
      ctx.lineTo(x + 23, y + 7);
      ctx.lineTo(x + 44, y + 18);
      ctx.lineTo(x + 23, y + 29);
      ctx.closePath();
      ctx.fill();
      ctx.beginPath();
      ctx.moveTo(x + 11, y + 24);
      ctx.lineTo(x + 11, y + 36);
      ctx.quadraticCurveTo(x + 23, y + 41, x + 35, y + 36);
      ctx.lineTo(x + 35, y + 24);
      ctx.fill();
      ctx.beginPath();
      ctx.moveTo(x + 41, y + 20);
      ctx.lineTo(x + 41, y + 36);
      ctx.stroke();
    }
    ctx.restore();
  }

  function drawScallopedQrBox(ctx, token, boxX, boxY, boxSize) {
    var qr = window.qrcode(0, 'M');
    qr.addData(token);
    qr.make();
    var count = qr.getModuleCount();
    var r = 24;

    ctx.save();
    ctx.shadowColor = 'rgba(198, 164, 91, 0.28)';
    ctx.shadowBlur = 18;
    ctx.beginPath();
    ctx.moveTo(boxX + r, boxY);
    ctx.lineTo(boxX + boxSize - r, boxY);
    ctx.arc(boxX + boxSize, boxY, r, Math.PI, Math.PI / 2, true);
    ctx.lineTo(boxX + boxSize, boxY + boxSize - r);
    ctx.arc(boxX + boxSize, boxY + boxSize, r, -Math.PI / 2, Math.PI, true);
    ctx.lineTo(boxX + r, boxY + boxSize);
    ctx.arc(boxX, boxY + boxSize, r, 0, -Math.PI / 2, true);
    ctx.lineTo(boxX, boxY + r);
    ctx.arc(boxX, boxY, r, Math.PI / 2, 0, true);
    ctx.closePath();

    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.shadowBlur = 0;
    ctx.lineWidth = 8;
    ctx.strokeStyle = makeGoldGradient(ctx, boxX, boxY, boxX + boxSize, boxY + boxSize);
    ctx.stroke();

    var pad = 22;
    var inner = boxSize - pad * 2;
    var cell = inner / count;
    ctx.fillStyle = '#08090C';
    for (var row = 0; row < count; row++) {
      for (var col = 0; col < count; col++) {
        if (qr.isDark(row, col)) {
          ctx.fillRect(
            Math.floor(boxX + pad + col * cell),
            Math.floor(boxY + pad + row * cell),
            Math.ceil(cell),
            Math.ceil(cell)
          );
        }
      }
    }
    ctx.restore();
  }

  async function renderToCanvas(ticket, targetCanvas) {
    var bg = await loadTemplate();
    var canvas = targetCanvas || document.createElement('canvas');
    canvas.width = 1080;
    canvas.height = 1350;
    var ctx = canvas.getContext('2d');

    ctx.clearRect(0, 0, 1080, 1350);
    ctx.drawImage(bg, 0, 0, 1080, 1350);

    // 1. Institutional Header — strictly inside top corner flourishes
    var headerGrad = makeGoldGradient(ctx, 180, 80, 900, 130);
    drawFittedCenteredText(ctx, 'Government College Of Engineering, Karad', 540, 114, 700, 39, '700', headerGrad);
    drawFittedCenteredText(ctx, '(An Autonomous Institute of Govt. of Maharashtra)', 540, 152, 680, 25, '400', '#FFFFFF');

    // 2. EVENT PASS Ornate Swallowtail Ribbon
    var bx = 280, by = 594, bw = 520, bh = 74;
    ctx.save();
    ctx.fillStyle = 'rgba(8, 9, 12, 0.95)';
    ctx.strokeStyle = makeGoldGradient(ctx, bx, by, bx + bw, by + bh);
    ctx.lineWidth = 2.4;
    ctx.beginPath();
    ctx.moveTo(bx, by);
    ctx.lineTo(bx + bw, by);
    ctx.lineTo(bx + bw - 26, by + bh / 2);
    ctx.lineTo(bx + bw, by + bh);
    ctx.lineTo(bx, by + bh);
    ctx.lineTo(bx + 26, by + bh / 2);
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    ctx.lineWidth = 1;
    ctx.strokeStyle = 'rgba(229, 200, 132, 0.55)';
    ctx.beginPath();
    ctx.moveTo(bx + 18, by + 6);
    ctx.lineTo(bx + bw - 18, by + 6);
    ctx.moveTo(bx + 18, by + bh - 6);
    ctx.lineTo(bx + bw - 18, by + bh - 6);
    ctx.stroke();

    ctx.textAlign = 'center';
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 37px ' + TIMES_FONT;
    ctx.fillText('E V E N T   P A S S', 540, by + 49);
    ctx.restore();

    // 3. EVENT DATE | VENUE (Larger grand Times New Roman)
    ctx.save();
    ctx.textAlign = 'center';
    ctx.fillStyle = makeGoldGradient(ctx, 160, 705, 920, 760);
    ctx.font = '700 35px ' + TIMES_FONT;
    ctx.fillText('EVENT DATE', 310, 742);
    ctx.fillText('VENUE', 775, 742);

    ctx.fillStyle = '#FFFFFF';
    ctx.font = '600 30px ' + TIMES_FONT;
    ctx.fillText(ticket.event_date_label || '09th January 2027', 310, 785);
    ctx.fillText(ticket.venue || 'Open Theatre, GCEK', 775, 785);

    ctx.strokeStyle = '#C6A45B';
    ctx.lineWidth = 2.6;
    ctx.beginPath();
    ctx.moveTo(540, 706);
    ctx.lineTo(540, 804);
    ctx.stroke();
    ctx.restore();

    drawGoldDivider(ctx, 108, 972, 822);

    // 4. Attendee Fields (Larger, crisp grand Times New Roman)
    ctx.save();
    ctx.textAlign = 'left';

    // Name
    drawPassIcon(ctx, 'person', 112, 848);
    ctx.fillStyle = '#E5C884';
    ctx.font = '700 25px ' + TIMES_FONT;
    ctx.fillText('Name', 176, 865);
    drawFittedLeftText(ctx, ticket.attendee_name || '', 176, 902, 520, 35, '700', '#FFFFFF');

    // Roll No. & Phone No.
    drawPassIcon(ctx, 'roll', 112, 946);
    ctx.fillStyle = '#E5C884';
    ctx.font = '700 24px ' + TIMES_FONT;
    ctx.fillText('Roll No.', 176, 962);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 32px ' + TIMES_FONT;
    ctx.fillText(ticket.roll_number || '', 176, 998);

    drawPassIcon(ctx, 'phone', 422, 946);
    ctx.fillStyle = '#E5C884';
    ctx.font = '700 24px ' + TIMES_FONT;
    ctx.fillText('Phone No.', 486, 962);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 32px ' + TIMES_FONT;
    ctx.fillText(ticket.phone_number || '', 486, 998);

    // Branch & Academic Year
    var branchLabel = shortBranchName(ticket.branch_short || ticket.department || '');
    drawPassIcon(ctx, 'branch', 112, 1044);
    ctx.fillStyle = '#E5C884';
    ctx.font = '700 24px ' + TIMES_FONT;
    ctx.fillText('Branch', 176, 1060);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 30px ' + TIMES_FONT;
    drawWrappedText(ctx, branchLabel, 176, 1094, 238, 32, 2);

    drawPassIcon(ctx, 'year', 422, 1044);
    ctx.fillStyle = '#E5C884';
    ctx.font = '700 24px ' + TIMES_FONT;
    ctx.fillText('Academic Year', 486, 1060);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 30px ' + TIMES_FONT;
    ctx.fillText(ticket.academic_year || '', 486, 1094);
    ctx.restore();

    // 5. Scalloped Gold-Framed QR Code (Right Column)
    drawScallopedQrBox(ctx, ticket.qr_token, 728, 846, 250);

    // 6. PASS ID Footer
    drawGoldDivider(ctx, 180, 900, 1144);
    ctx.save();
    ctx.textAlign = 'center';
    ctx.fillStyle = '#E5E8EF';
    ctx.font = '700 30px ' + TIMES_FONT;
    ctx.fillText('P A S S   I D', 540, 1188);

    ctx.shadowColor = 'rgba(198, 164, 91, 0.35)';
    ctx.shadowBlur = 12;
    ctx.fillStyle = makeGoldGradient(ctx, 320, 1200, 760, 1265);
    ctx.font = '700 60px ' + TIMES_FONT;
    ctx.fillText(ticket.ticket_reference || '', 540, 1246);
    ctx.restore();

    return canvas;
  }

  async function fetchTicketPayload(ticketId) {
    var base = window.DHISHAN_CONFIG?.basePath || '';
    var res = await fetch(base + '/api/tickets/' + encodeURIComponent(ticketId) + '/payload', {
      credentials: 'same-origin',
      cache: 'no-store'
    });
    var json = await res.json();
    if (!res.ok || !json.ok) {
      throw new Error(json.error || 'Unable to load authorized ticket.');
    }
    return json.ticket;
  }

  function triggerDownload(blob, filename) {
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    setTimeout(function () {
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    }, 500);
  }

  function buildWelcomeMessage(ticket) {
    return (
      'Welcome to DHISHAN 2027 — Keynote Talk Series!\n' +
      'Hosted by Government College Of Engineering, Karad\n\n' +
      'Dear ' + (ticket.attendee_name || 'Delegate') + ',\n' +
      'Your individual Event Pass is confirmed.\n\n' +
      '• Pass ID: ' + (ticket.ticket_reference || '') + '\n' +
      '• Roll No.: ' + (ticket.roll_number || '') + '\n' +
      '• Branch & Year: ' + shortBranchName(ticket.branch_short || ticket.department || '') + ' (' + (ticket.academic_year || '') + ')\n' +
      '• Event Date: ' + (ticket.event_date_label || '09th January 2027') + '\n' +
      '• Venue: ' + (ticket.venue || 'Open Theatre, GCEK') + '\n\n' +
      'Please carry your attached Event Pass PNG and your valid College ID card for gate QR verification. We look forward to welcoming you!'
    );
  }

  window.DhishanTicket = {
    renderToCanvas: renderToCanvas,
    downloadPng: async function (ticketOrId) {
      var ticket = typeof ticketOrId === 'string' ? await fetchTicketPayload(ticketOrId) : ticketOrId;
      var canvas = await renderToCanvas(ticket);
      var filename = 'DHISHAN_Ticket_' + sanitizeFilename(ticket.attendee_name) + '.png';
      return new Promise(function (resolve) {
        canvas.toBlob(function (blob) {
          triggerDownload(blob, filename);
          resolve();
        }, 'image/png');
      });
    },
    downloadPdf: async function (ticketOrId) {
      var ticket = typeof ticketOrId === 'string' ? await fetchTicketPayload(ticketOrId) : ticketOrId;
      var canvas = await renderToCanvas(ticket);
      var blob = window.DhishanPdfBuilder.fromCanvas(canvas);
      var filename = 'DHISHAN_Ticket_' + sanitizeFilename(ticket.attendee_name) + '.pdf';
      triggerDownload(blob, filename);
    },
    shareTicket: async function (ticketOrId) {
      var ticket = typeof ticketOrId === 'string' ? await fetchTicketPayload(ticketOrId) : ticketOrId;
      var canvas = await renderToCanvas(ticket);
      var filename = 'DHISHAN_Ticket_' + sanitizeFilename(ticket.attendee_name) + '.png';
      var blob = await new Promise(function (resolve) {
        canvas.toBlob(resolve, 'image/png');
      });
      var file = new File([blob], filename, { type: 'image/png' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        await navigator.share({
          title: 'DHISHAN 2027 Event Pass — ' + ticket.attendee_name,
          text: buildWelcomeMessage(ticket),
          files: [file]
        });
        return true;
      }
      return false;
    },
    shareViaWhatsApp: async function (ticketOrId) {
      var ticket = typeof ticketOrId === 'string' ? await fetchTicketPayload(ticketOrId) : ticketOrId;
      var canvas = await renderToCanvas(ticket);
      var filename = 'DHISHAN_Ticket_' + sanitizeFilename(ticket.attendee_name) + '.png';
      var blob = await new Promise(function (resolve) {
        canvas.toBlob(resolve, 'image/png');
      });
      var file = new File([blob], filename, { type: 'image/png' });
      var welcomeMsg = buildWelcomeMessage(ticket);

      // Mobile / OS Share Sheet: attaches the PNG pass image + welcome message directly to WhatsApp
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try {
          await navigator.share({
            title: 'DHISHAN 2027 Event Pass — ' + ticket.attendee_name,
            text: welcomeMsg,
            files: [file]
          });
          return { mode: 'native_share' };
        } catch (err) {
          if (err && err.name === 'AbortError') return { mode: 'cancelled' };
        }
      }

      // Desktop fallback: download the pass PNG & open WhatsApp Web/App targeted at their registered number with the welcome message
      triggerDownload(blob, filename);
      var digits = String(ticket.normalized_mobile_number || ((ticket.country_code || '+91') + (ticket.phone_number || ''))).replace(/\D/g, '');
      var waUrl = (digits ? 'https://wa.me/' + digits : 'https://wa.me/') + '?text=' + encodeURIComponent(welcomeMsg);
      window.open(waUrl, '_blank', 'noopener');
      return { mode: 'wa_link_with_download', filename: filename, phone: digits };
    }
  };
})();
