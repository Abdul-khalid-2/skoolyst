// [SK-FEAT-002 | 2026-12-20] school ke "Chat on WhatsApp" button ka click ginna (sirf ek counter, school_id ke hisaab se).
// Link normal khulta hai (target=_blank); ginti peeche se bheji jati hai, fail ho to user ko kuch nahi dikhta.
(function () {
    'use strict';

    var csrf = document.querySelector('meta[name="csrf-token"]');
    var spam = document.querySelector('meta[name="spam-token"]');

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[data-whatsapp-click-url]') : null;
        if (!link || !spam) { return; }

        var body = new FormData();
        body.append(spam.dataset.field, spam.content);

        try {
            fetch(link.dataset.whatsappClickUrl, {
                method: 'POST',
                body: body,
                keepalive: true,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf ? csrf.content : ''
                }
            }).catch(function () { /* ginti na bhi pahunche to link phir bhi khulta hai */ });
        } catch (e) { /* purana browser: chup chap chhod do */ }
    });
})();
