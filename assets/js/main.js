/* ============================================================
   ETERNAL — frontend behaviour
   ============================================================ */
(function () {
  'use strict';
  var cfg = window.TRIBUTE || {};

  /* ---- sticky nav ---- */
  var nav = document.getElementById('nav');
  window.addEventListener('scroll', function () {
    if (nav) nav.classList.toggle('scrolled', window.scrollY > 40);
  });

  /* ---- mobile menu ---- */
  var burger = document.getElementById('burger');
  var links = document.querySelector('.nav__links');
  if (burger && links) {
    burger.addEventListener('click', function () { links.classList.toggle('open'); });
    links.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { links.classList.remove('open'); });
    });
  }

  /* ---- scroll reveal ---- */
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    });
  }, { threshold: 0.12 });
  document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });

  /* ---- lightbox ---- */
  var lb = document.getElementById('lightbox');
  if (lb) {
    var lbImg = lb.querySelector('img');
    var lbCap = lb.querySelector('figcaption');
    document.querySelectorAll('.grid__item').forEach(function (item) {
      item.addEventListener('click', function () {
        lbImg.src = item.getAttribute('data-full');
        lbCap.textContent = item.getAttribute('data-cap') || '';
        lb.classList.add('open');
      });
    });
    function closeLb() { lb.classList.remove('open'); }
    lb.querySelector('.lightbox__close').addEventListener('click', closeLb);
    lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLb(); });
  }

  /* ---- QR code ---- */
  var qrBox = document.getElementById('qrcode');
  if (qrBox && window.QRCode && cfg.siteUrl) {
    var qr = new QRCode(qrBox, {
      text: cfg.siteUrl,
      width: 108, height: 108,
      colorDark: '#0b0d13', colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.H
    });
    var dl = document.getElementById('downloadQr');
    if (dl) {
      dl.addEventListener('click', function () {
        var canvas = qrBox.querySelector('canvas');
        var img = qrBox.querySelector('img');
        var url = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
        if (!url) return;
        var a = document.createElement('a');
        a.href = url; a.download = 'memorial-qr.png'; a.click();
      });
    }
  }

  /* ---- amount chips ---- */
  var amountInput = document.getElementById('amount');
  document.querySelectorAll('#amountChips button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('#amountChips button').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
      if (amountInput) amountInput.value = b.getAttribute('data-amt');
    });
  });

  /* ---- Paystack payment ---- */
  var payBtn = document.getElementById('payBtn');
  var status = document.getElementById('payStatus');

  function setStatus(msg, type) {
    if (!status) return;
    status.textContent = msg;
    status.className = 'donate__status' + (type ? ' ' + type : '');
  }

  if (payBtn) {
    payBtn.addEventListener('click', function () {
      var amount = parseFloat((amountInput && amountInput.value) || '0');
      var phone = (document.getElementById('donorPhone').value || '').trim();
      var email = (document.getElementById('donorEmail').value || '').trim();
      var name = (document.getElementById('donorName').value || '').trim();
      var note = (document.getElementById('donorMsg').value || '').trim();

      if (!amount || amount < 1) { setStatus('Please enter a valid amount.', 'err'); return; }
      if (!phone || phone.replace(/\D/g, '').length < 7) { setStatus('Please enter a valid phone number.', 'err'); return; }
      if (email && email.indexOf('@') < 0) { setStatus('That email address looks invalid.', 'err'); return; }
      if (!cfg.paystackKey || cfg.paystackKey.indexOf('pk_') !== 0) {
        setStatus('Payment is not configured yet. Please add a Paystack public key in the admin panel.', 'err');
        return;
      }
      if (typeof PaystackPop === 'undefined') {
        setStatus('Could not load Paystack. Check your internet connection.', 'err');
        return;
      }

      // Paystack requires a valid email — build one from the phone if none given.
      // example.com is an RFC-reserved domain Paystack accepts and that never delivers real mail.
      var payEmail = email || ('donor' + phone.replace(/\D/g, '') + '@example.com');

      setStatus('Opening secure payment…', '');

      var handler = PaystackPop.setup({
        key: cfg.paystackKey,
        email: payEmail,
        amount: Math.round(amount * 100), // kobo / pesewas
        currency: cfg.currency || 'GHS',
        metadata: {
          custom_fields: [
            { display_name: 'Donor Name', variable_name: 'donor_name', value: name },
            { display_name: 'Phone', variable_name: 'phone', value: phone },
            { display_name: 'Message', variable_name: 'message', value: note }
          ]
        },
        callback: function (response) {
          setStatus('Verifying your gift…', '');
          // verify server-side
          fetch('verify_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              reference: response.reference,
              name: name, email: email, phone: phone, message: note
            })
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (data.status === 'success') {
                setStatus('Thank you, ' + (name || 'friend') + '. Your gift of ' +
                  (cfg.currency || '') + ' ' + amount.toFixed(2) + ' was received with gratitude. 🕯️', 'ok');
                setTimeout(function () { location.reload(); }, 3500);
              } else {
                setStatus(data.message || 'We could not verify the payment. If you were charged, please contact the family.', 'err');
              }
            })
            .catch(function () {
              setStatus('Verification error. If you were charged, please contact the family.', 'err');
            });
        },
        onClose: function () {
          setStatus('Payment window closed. You can try again anytime.', '');
        }
      });
      handler.openIframe();
    });
  }
})();