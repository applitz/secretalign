/**
 * Tooltips for the signs on the Class and Resolutions tooth charts
 * (case overview and create/edit case form).
 *
 * Many signs have pointer-events: none so that clicks reach the tooth below,
 * and missing teeth are transparent, so the sign is found by pointer position
 * instead of by the hovered element. Works for charts loaded or changed later.
 */
(function () {
    // Image file name => label (same wording as the pickers in the prescription step)
    var SIGNS = [
        [/^button\./i, 'Button Cutout'],
        [/^precisioncut/i, 'Precision Cut'],
        [/^i-hook/i, 'I-Hook'],
        [/^power-ridge/i, 'Power Ridge'],
        [/^power-arm-attachment/i, 'Power Arm Attachment'],
        [/^bite-ramp/i, 'Bite Ramp'],
        [/^bite-turbos/i, 'Bite Turbos'],
        [/^extracted/i, 'To be Extracted'],
        [/^movement/i, 'Tooth Movement Restrictions'],
        [/^coil/i, 'Open space for future Prosthesis'],
        [/^bridge/i, 'Bridge']
    ];
    var CHARTS = '.teeth-layout-wrapper, .tooth-sign-chart';
    var tip = null;

    function labelsFor(img) {
        var labels = [];
        // Case overview: set by section2.blade.php. Form: kept up to date by clinicalPreferencesSection2.js.
        if (img.hasAttribute('data-tooth-missing') || img.getAttribute('data-section2-missing') === '1') {
            labels.push('Missing or Unerupted teeth');
        }
        if (img.hasAttribute('data-tooth-pontic') || img.getAttribute('data-section2-special') === 'pontic') {
            labels.push('Pontic');
        }
        var file = (img.getAttribute('src') || '').split('/').pop();
        SIGNS.forEach(function (sign) {
            if (sign[0].test(file)) {
                labels.push(sign[1]);
            }
        });
        return labels;
    }

    function labelsAt(chart, x, y) {
        var labels = [];
        chart.querySelectorAll('img').forEach(function (img) {
            var r = img.getBoundingClientRect();
            if (r.width && x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) {
                labelsFor(img).forEach(function (label) {
                    if (labels.indexOf(label) === -1) {
                        labels.push(label);
                    }
                });
            }
        });
        return labels;
    }

    function hide() {
        if (tip) {
            tip.style.display = 'none';
        }
    }

    function show(labels, x, y) {
        if (!tip) {
            tip = document.createElement('div');
            tip.id = 'tooth-sign-tooltip';
            tip.setAttribute('role', 'tooltip');
            tip.style.cssText = 'position:fixed;z-index:2000;pointer-events:none;background:#1f2933;color:#fff;' +
                'padding:4px 10px;border-radius:4px;font-size:13px;line-height:1.4;white-space:pre;text-align:center;';
            document.body.appendChild(tip);
        }
        tip.textContent = labels.join('\n');
        tip.style.display = 'block';

        var left = Math.min(Math.max(x - tip.offsetWidth / 2, 4), document.documentElement.clientWidth - tip.offsetWidth - 4);
        var top = y - tip.offsetHeight - 12;
        tip.style.left = left + 'px';
        tip.style.top = (top < 4 ? y + 20 : top) + 'px';
    }

    document.addEventListener('mousemove', function (e) {
        var chart = e.target.closest && e.target.closest(CHARTS);
        var labels = chart ? labelsAt(chart, e.clientX, e.clientY) : [];
        labels.length ? show(labels, e.clientX, e.clientY) : hide();
    });
    document.addEventListener('mouseleave', hide);
    document.addEventListener('scroll', hide, true);
    document.addEventListener('click', hide);
})();
