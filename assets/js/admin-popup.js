jQuery(function ($) {
    // Popup Templates tab: update the picked-template highlight and the custom-design button when a template is picked.
    $(document).on('change', '.rishii-template-radio', function () {
        $('.rishii-template-card').removeClass('rishii-template-selected');
        $(this).closest('.rishii-template-card').addClass('rishii-template-selected');
    });
    // Popup Templates tab: live preview — typing in any box updates
    // every template card at once, without saving. Empty badge/footer
    // falls back to each template's own text.
    function rishiiUpdateTemplatePreviews() {
        var badge = $('#rishii_popup_badge').val();
        var title = $('#rishii_popup_title').val();
        var text = $('#rishii_popup_text').val();
        var btnText = $('#rishii_popup_button_text').val();
        var btnUrl = $('#rishii_popup_button_url').val() || '#';
        var coupon = $('#rishii_coupon_code').val();
        var foot = $('#rishii_popup_foot').val();
        var countdownOn = $('input[name="rishii_popup_settings[countdown_enabled]"]:checked').val() === '1';
        var countdownEnd = $('#rishii_countdown_end').val();
        $('.rishii-template-card').each(function () {
            var card = $(this);
            if (!card.find('.rishii-popup-card').length) { return; } // the Create card
            card.find('.rishii-popup-badge').text(badge ? badge : card.data('default-badge'));
            card.find('.rishii-popup-title').text(title);
            card.find('.rishii-popup-text').text(text);
            var btn = card.find('.rishii-popup-btn');
            if (btnText) {
                if (btn.length) {
                    btn.text(btnText + ' \u2192').attr('href', btnUrl).show();
                } else {
                    card.find('.rishii-popup-text').after($('<a>', { 'class': 'rishii-popup-btn', href: btnUrl, text: btnText + ' \u2192' }));
                }
            } else if (btn.length) {
                btn.hide();
            }
            card.find('.rishii-popup-foot').text(foot ? foot : card.data('default-foot'));
            var couponBox = card.find('.rishii-popup-coupon');
            if (coupon) {
                if (couponBox.length) {
                    couponBox.find('.rishii-popup-coupon-code').text(coupon);
                    couponBox.show();
                } else {
                    var after = card.find('.rishii-popup-countdown');
                    if (!after.length) { after = card.find('.rishii-popup-btn'); }
                    if (!after.length) { after = card.find('.rishii-popup-text'); }
                    after.after($('<div>', { 'class': 'rishii-popup-coupon' }).append($('<span>', { 'class': 'rishii-popup-coupon-code', text: coupon })).append($('<button>', { type: 'button', 'class': 'rishii-popup-coupon-copy', text: 'Copy' })));
                }
            } else if (couponBox.length) {
                couponBox.hide();
            }
            var cd = card.find('.rishii-popup-countdown');
            if (countdownOn && countdownEnd) {
                if (cd.length) {
                    cd.attr('data-countdown-end', countdownEnd).show();
                } else {
                    var anchor = card.find('.rishii-popup-btn');
                    if (!anchor.length) { anchor = card.find('.rishii-popup-text'); }
                    anchor.after($('<div>', { 'class': 'rishii-popup-countdown', 'data-countdown-end': countdownEnd }).append($('<span>', { 'class': 'rishii-popup-countdown-label', text: 'Offer ends in' })).append(' ').append($('<span>', { 'class': 'rishii-popup-countdown-time', html: '&hellip;' })));
                }
            } else if (cd.length) {
                cd.hide();
            }
        });
    }
    $(document).on('input', '#rishii_popup_badge, #rishii_popup_title, #rishii_popup_text, #rishii_popup_button_text, #rishii_popup_button_url, #rishii_coupon_code, #rishii_popup_foot, #rishii_countdown_end', rishiiUpdateTemplatePreviews);
    $(document).on('change', 'input[name="rishii_popup_settings[countdown_enabled]"]', rishiiUpdateTemplatePreviews);
    // Success alerts on the Popup Templates tab (they also have a
    // cross button from WordPress): hide them after a few seconds.
    setTimeout(function () {
        $('.rishii-auto-notice').fadeOut(400, function () { $(this).remove(); });
    }, 5000);
    // The preview X takes the Shop Now button's colour, so it stays
    // visible on dark templates (gold on Festival Gold, pink on Valentine's...).
    // Falls back to the default colour when the popup has no button.
    function rishiiMatchCloseToButton(bodySelector, closeSelector) {
        var btn = $(bodySelector).find('.rishii-popup-btn').first();
        if (btn.length) {
            $(closeSelector).css('color', btn.css('background-color'));
        }
    }
    // Coupon code: one-click copy in the previews and the template
    // cards. popup.js only loads on the front end, so the admin needs
    // its own handler — without it the Copy button here does nothing.
    $(document).on('click', '.rishii-popup-coupon-copy', function () {
        var btn = $(this);
        var code = btn.closest('.rishii-popup-coupon').find('.rishii-popup-coupon-code').text().trim();
        if (!code) { return; }
        var done = function () {
            btn.text('Copied \u2713');
            setTimeout(function () { btn.text('Copy'); }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done, function () { fallbackCopy(code); done(); });
        } else {
            fallbackCopy(code);
            done();
        }
        function fallbackCopy(text) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
        }
    });
    // Saved templates table: preview a saved template in an overlay.
    $(document).on('click', '.rishii-preview-template-btn', function () {
        var id = $(this).data('template');
        var data = $('.rishii-saved-template-preview-data[data-template="' + id + '"]');
        var html = data.find('.rishii-saved-template-preview-html').html() || '';
        $('#rishii-saved-template-preview-body').html(html);
        rishiiMatchCloseToButton('#rishii-saved-template-preview-body', '#rishii-saved-template-preview-close');
        $('#rishii-saved-template-preview').css('display', 'flex');
    });
    $('#rishii-saved-template-preview-close').on('click', function () {
        $('#rishii-saved-template-preview').hide();
    });
    // Custom tab: Save Template needs a Template Name first
    // (unless editing a saved design, which keeps its own name).
    $('#rishii-save-template-btn').on('click', function (e) {
        var editing = $('input[name="rishii_popup_settings[editing_design_id]"]').val();
        if (!editing && !$('#rishii_save_as_name').val().trim()) {
            e.preventDefault();
            alert('Please enter a Template Name first.');
            $('#rishii_save_as_name').focus();
        }
    });
    // Custom tab: media library upload.
    $('#rishii-upload-image').on('click', function (e) {
        e.preventDefault();
        var frame = wp.media({ title: 'Choose a banner image', button: { text: 'Use this image' }, multiple: false });
        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#rishii_image_url').val(attachment.url);
            var preview = $('#rishii-image-preview');
            preview.attr('src', attachment.url).show();
            $('#rishii-remove-image').show();
        });
        frame.open();
    });
    // Custom tab: remove the banner image (clears the field and preview;
    // click Save Changes to make it permanent).
    $('#rishii-remove-image').on('click', function (e) {
        e.preventDefault();
        $('#rishii_image_url').val('');
        $('#rishii-image-preview').attr('src', '').hide();
        $(this).hide();
    });
    // Custom tab: preview buttons (one beside each section heading).
    $(document).on('click', '.rishii-preview-custom-btn', function () {
        var body = $('#rishii-custom-preview-body');
        body.empty();
        // Banner image size: desktop width on wide screens, mobile width on phones.
        var previewBox = $('#rishii-custom-preview-box');
        {
            var wDesktop = parseInt($('#rishii_image_width_desktop').val(), 10) || 480;
            var wMobile = parseInt($('#rishii_image_width_mobile').val(), 10) || 320;
            previewBox.css('max-width', (window.innerWidth <= 768 ? wMobile : wDesktop) + 'px');
            var url = $('#rishii_image_url').val();
            var link = $('#rishii_image_link').val();
            var alt = $('#rishii_image_alt').val() || 'Offer banner';
            if (!url) {
                alert('Upload or paste a banner image first.');
                return;
            }
            var banner = $('<div>').addClass('rishii-popup-banner');
            var bTitle = $('#rishii_banner_title').val();
            if (bTitle) {
                banner.append($('<h2>').addClass('rishii-popup-title').text(bTitle));
            }
            var bText = $('#rishii_banner_text').val();
            if (bText) {
                banner.append($('<p>').addClass('rishii-popup-text').text(bText));
            }
            var imgWrap = $('<div>').addClass('rishii-popup-banner-image');
            var img = $('<img>').attr('src', url).attr('alt', alt).css({ display: 'block', width: '100%', height: 'auto', 'border-radius': '16px' });
            if (link) {
                imgWrap.append($('<a>').attr('href', link).append(img));
            } else {
                imgWrap.append(img);
            }
            banner.append(imgWrap);
            var bCoupon = $('#rishii_banner_coupon').val();
            if (bCoupon) {
                banner.append($('<div>').addClass('rishii-popup-coupon').append($('<span>').addClass('rishii-popup-coupon-code').text(bCoupon)).append($('<button type="button">').addClass('rishii-popup-coupon-copy').text('Copy')));
            }
            var bFoot = $('#rishii_banner_foot').val();
            if (bFoot) {
                banner.append($('<p>').addClass('rishii-popup-foot').text(bFoot));
            }
            body.append(banner);
        }
        rishiiMatchCloseToButton('#rishii-custom-preview-body', '#rishii-custom-preview-close');
        $('#rishii-custom-preview').css('display', 'flex');
    });
    // Saved templates table: one-click Preview button.
    $(document).on('click', '.rishii-preview-saved-btn', function () {
        var id = $(this).data('design');
        var data = $('.rishii-saved-preview-data[data-design="' + id + '"]');
        if (!data.length) {
            return;
        }
        var html = data.find('.rishii-saved-preview-html').html() || '';
        var wD = parseInt(data.data('width-desktop'), 10) || 480;
        var wM = parseInt(data.data('width-mobile'), 10) || 320;
        $('#rishii-custom-preview-box').css('max-width', (window.innerWidth <= 768 ? wM : wD) + 'px');
        $('#rishii-custom-preview-body').html(html);
        rishiiMatchCloseToButton('#rishii-custom-preview-body', '#rishii-custom-preview-close');
        $('#rishii-custom-preview').css('display', 'flex');
    });
    $('#rishii-custom-preview-close').on('click', function () {
        $('#rishii-custom-preview').hide();
    });
    // Schedule tab: Preview button in the All Schedules table. Shows the
    // popup exactly as it will look when that schedule goes live —
    // saved template, saved custom design, pre-built template or banner
    // image — with the schedule's end as the countdown end.
    $(document).on('click', '.rishii-preview-schedule-btn', function () {
        var id = $(this).data('schedule');
        var data = $('.rishii-schedule-preview-data[data-schedule="' + id + '"]');
        if (!data.length) {
            return;
        }
        var html = data.find('.rishii-schedule-preview-html').html() || '';
        if (!html) {
            alert('This schedule\'s saved template or design was deleted or does not exist. Save it again on the Popup Templates or Custom Popup / Banner tab, then edit this schedule to pick it.');
            return;
        }
        var wD = parseInt(data.data('width-desktop'), 10) || 480;
        var wM = parseInt(data.data('width-mobile'), 10) || 320;
        $('#rishii-schedule-preview-box').css('max-width', (window.innerWidth <= 768 ? wM : wD) + 'px');
        $('#rishii-schedule-preview-body').html(html);
        rishiiMatchCloseToButton('#rishii-schedule-preview-body', '#rishii-schedule-preview-close');
        $('#rishii-schedule-preview').css('display', 'flex');
    });
    $('#rishii-schedule-preview-close').on('click', function () {
        $('#rishii-schedule-preview').hide();
    });
    // The preview stays open until the user clicks its X button.
    // Clicking outside the preview does NOT close it.

    // Header Offer Bar Text tab: bar design gallery. Picking a design
    // fills the form fields below (messages, link, button, colours,
    // label, separator, style, speed) — nothing is saved until Save
    // Changes. The design radio is not a settings field, so it is
    // never stored.
    function rishiiBarDesignMatches(d) {
        var messages = $('#rishii_messages').val() || '';
        var mode = $('input[name="rishii_settings[mode]"]:checked').val() || 'static';
        return messages === d.messages
            && $('#rishii_link_url').val() === d.link_url
            && $('#rishii_link_text').val() === d.link_text
            && ($('#rishii_bg_color').val() || '').toLowerCase() === d.bg_color.toLowerCase()
            && ($('#rishii_text_color').val() || '').toLowerCase() === d.text_color.toLowerCase()
            && $('#rishii_label_text').val() === d.label_text
            && ($('#rishii_label_bg').val() || '').toLowerCase() === d.label_bg.toLowerCase()
            && ($('#rishii_label_color').val() || '').toLowerCase() === d.label_color.toLowerCase()
            && $('#rishii_separator').val() === d.separator
            && mode === d.mode
            && parseInt($('#rishii_speed').val(), 10) === d.speed
            && ($('#rishii_countdown_enabled').is(':checked') ? 1 : 0) === (parseInt(d.countdown_days || 0, 10) > 0 ? 1 : 0)
            && ($('#rishii_coupon_code').val() || '') === (d.coupon_code || '');
    }
    // A Date as "YYYY-MM-DDTHH:MM" in local time, for datetime-local fields.
    function rishiiLocalDatetime(d) {
        function p(n) { return (n < 10 ? '0' : '') + n; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T' + p(d.getHours()) + ':' + p(d.getMinutes());
    }
    function rishiiBarDesignHighlight() {
        if (typeof rishiiBarDesigns === 'undefined') { return; }
        $('.rishii-bar-design-radio').each(function () {
            var d = rishiiBarDesigns[$(this).val()];
            var match = !!(d && rishiiBarDesignMatches(d));
            $(this).closest('.rishii-bar-design-card').toggleClass('rishii-template-selected', match);
            $(this).prop('checked', match);
        });
    }
    $(document).on('change', '.rishii-bar-design-radio', function () {
        var d = (typeof rishiiBarDesigns !== 'undefined') ? rishiiBarDesigns[$(this).val()] : null;
        if (!d) { return; }
        $('#rishii_messages').val(d.messages);
        $('#rishii_link_url').val(d.link_url);
        $('#rishii_link_text').val(d.link_text);
        $('#rishii_bg_color').val(d.bg_color);
        $('#rishii_text_color').val(d.text_color);
        $('#rishii_label_text').val(d.label_text);
        $('#rishii_label_bg').val(d.label_bg);
        $('#rishii_label_color').val(d.label_color);
        $('#rishii_separator').val(d.separator);
        $('input[name="rishii_settings[mode]"][value="' + d.mode + '"]').prop('checked', true);
        $('#rishii_speed').val(d.speed);
        var cdDays = parseInt(d.countdown_days || 0, 10);
        $('#rishii_countdown_enabled').prop('checked', cdDays > 0);
        $('#rishii_countdown_end').val(cdDays > 0 ? rishiiLocalDatetime(new Date(Date.now() + cdDays * 86400000)) : '');
        $('#rishii_coupon_code').val(d.coupon_code || '');
        $('.rishii-bar-design-card').removeClass('rishii-template-selected');
        $(this).closest('.rishii-bar-design-card').addClass('rishii-template-selected');
        rishiiBarPreviewUpdate();
    });
    // Editing any design field by hand means the bar is custom now —
    // clear the picked design.
    $(document).on('input change', '#rishii_messages, #rishii_link_url, #rishii_link_text, #rishii_bg_color, #rishii_text_color, #rishii_label_text, #rishii_label_bg, #rishii_label_color, #rishii_separator, #rishii_speed, #rishii_countdown_enabled, #rishii_countdown_end, #rishii_countdown_bg, #rishii_countdown_color, #rishii_coupon_code, input[name="rishii_settings[mode]"]', function () {
        $('.rishii-bar-design-card').removeClass('rishii-template-selected');
        $('.rishii-bar-design-radio').prop('checked', false);
        rishiiBarPreviewUpdate();
    });
    // Category + search filter for the gallery.
    function rishiiBarDesignFilter() {
        var cat = $('.rishii-bar-design-filter-active').data('category') || 'all';
        var q = ($('#rishii-bar-design-search').val() || '').toLowerCase();
        $('.rishii-bar-design-card').each(function () {
            var card = $(this);
            var hay = (card.find('strong').text() + ' ' + card.find('.description').text()).toLowerCase();
            var catOk = (cat === 'all' || card.data('category') === cat);
            // The blank "Start from scratch" card shows in All, and
            // whenever the search matches it — like Runline's.
            if (card.hasClass('rishii-bar-design-card--blank')) {
                catOk = (cat === 'all' || q !== '');
            }
            card.toggle(catOk && (q === '' || hay.indexOf(q) !== -1));
        });
    }
    $(document).on('click', '.rishii-bar-design-filter', function (e) {
        e.preventDefault();
        $('.rishii-bar-design-filter').removeClass('rishii-bar-design-filter-active');
        $(this).addClass('rishii-bar-design-filter-active');
        rishiiBarDesignFilter();
    });
    $(document).on('input', '#rishii-bar-design-search', rishiiBarDesignFilter);
    // Live preview strip above the gallery — shows the bar exactly as
    // the current form values would render it (label, text, colours,
    // separator, scrolling when Scrolling mode is picked).
    function rishiiBarPreviewUpdate() {
        var preview = $('#rishii-bar-preview');
        if (!preview.length) { return; }
        var label = $('#rishii_label_text').val() || '';
        var bg = $('#rishii_bg_color').val() || '#ffc107';
        var color = $('#rishii_text_color').val() || '#000000';
        var labelBg = $('#rishii_label_bg').val() || '#111111';
        var labelColor = $('#rishii_label_color').val() || '#ffffff';
        var sep = $('#rishii_separator').val() || '✦';
        var mode = $('input[name="rishii_settings[mode]"]:checked').val() || 'static';
        var speed = parseInt($('#rishii_speed').val(), 10) || 10;
        var lines = ($('#rishii_messages').val() || '').split('\n').map(function (l) { return $.trim(l); }).filter(function (l) { return l !== ''; });
        var text = lines.join('  ' + sep + '  ');
        if (mode === 'scroll') {
            // The text twice, so the track loops without a gap.
            text = text + '  ' + sep + '  ' + text + '  ' + sep + '  ';
        }
        preview.css({ background: bg, color: color });
        preview.toggleClass('rishii-bar-preview--scroll', mode === 'scroll');
        preview.toggleClass('rishii-bar-preview--static', mode !== 'scroll');
        var html = '';
        if ($.trim(label) !== '') {
            html += '<span class="rishii-bar-preview-label" style="background:' + labelBg + ';color:' + labelColor + ';">' + $('<div>').text(label).html() + '</span>';
        }
        html += '<span class="rishii-bar-preview-track"' + (mode === 'scroll' ? ' style="animation-duration:' + speed + 's;"' : '') + '>' + $('<div>').text(text).html() + '</span>';
        // Offers: countdown + coupon code, as on the site.
        var cdOn = $('#rishii_countdown_enabled').is(':checked');
        var cdEnd = $('#rishii_countdown_end').val() || '';
        var cdBg = $('#rishii_countdown_bg').val() || '#fde047';
        var cdColor = $('#rishii_countdown_color').val() || '#111111';
        var coupon = $('#rishii_coupon_code').val() || '';
        var offers = '';
        if (cdOn && cdEnd) {
            offers += '<span class="rishii-ticker-countdown" style="background:' + cdBg + ';color:' + cdColor + ';"><span class="rishii-ticker-cd-label">Ends in</span> <span class="rishii-ticker-cd" data-countdown-end="' + $('<div>').text(cdEnd).html() + '"></span></span>';
        }
        if ($.trim(coupon) !== '') {
            var code = $('<div>').text($.trim(coupon)).html();
            offers += '<span class="rishii-ticker-coupon"><span class="rishii-ticker-coupon-code">' + code + '</span> <button type="button" class="rishii-ticker-copy" data-code="' + code + '">Copy</button></span>';
        }
        if (offers !== '') {
            html += '<span class="rishii-ticker-offers">' + offers + '</span>';
        }
        preview.html(html);
        rishiiTickCountdowns();
    }
    // Countdowns on this page (preview strip + gallery cards): tick once a second.
    function rishiiCdText(left) {
        if (left <= 0) { return '00:00:00'; }
        var d = Math.floor(left / 86400);
        var h = Math.floor((left % 86400) / 3600);
        var m = Math.floor((left % 3600) / 60);
        var s = left % 60;
        function p(n) { return (n < 10 ? '0' : '') + n; }
        return (d ? d + 'd ' : '') + p(h) + ':' + p(m) + ':' + p(s);
    }
    function rishiiTickCountdowns() {
        $('.rishii-ticker-cd').each(function () {
            var end = new Date($(this).data('countdown-end'));
            if (isNaN(end)) { return; }
            var left = Math.floor((end - Date.now()) / 1000);
            if (left <= 0) {
                $(this).closest('.rishii-ticker-countdown').hide();
                return;
            }
            $(this).text(rishiiCdText(left));
        });
    }
    rishiiTickCountdowns();
    setInterval(rishiiTickCountdowns, 1000);
    // Copy buttons in the preview strip and the gallery cards.
    $(document).on('click', '.rishii-ticker-copy', function () {
        var btn = $(this);
        var code = btn.data('code') || '';
        function done() {
            var old = btn.text();
            btn.text('Copied');
            setTimeout(function () { btn.text(old); }, 2000);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done, function () { done(); });
        } else { done(); }
    });
    // On load, highlight the design matching the saved values, if any.
    rishiiBarDesignHighlight();
    rishiiBarPreviewUpdate();
});
