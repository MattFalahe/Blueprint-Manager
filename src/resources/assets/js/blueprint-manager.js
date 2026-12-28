/*
 * Shared by Blueprint Manager's pages. Needs jQuery, and Select2 for pickers.
 */
window.BlueprintManager = (function($) {
    'use strict';

    const MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };

    function esc(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, m => MAP[m]);
    }

    function fill(line, values) {
        return Object.entries(values || {}).reduce((text, [name, value]) => text.replace(':' + name, value), line);
    }

    function isk(value) {
        return Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ISK';
    }

    // For lists, where the exact figure sits in the tooltip.
    function shortIsk(value) {
        return Number(value).toLocaleString(undefined, { notation: 'compact', maximumFractionDigits: 2 }) + ' ISK';
    }

    function when(seconds) {
        return seconds ? new Date(seconds * 1000).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) : '';
    }

    function howLong(seconds) {
        const minutes = Math.max(1, Math.floor(seconds / 60));
        const days = Math.floor(minutes / 1440);
        const hours = Math.floor(minutes % 1440 / 60);
        if (days) return days + 'd ' + hours + 'h';
        return hours ? hours + 'h ' + minutes % 60 + 'm' : minutes + 'm';
    }

    // Copies of one blueprint wait for each other, those of different ones
    // don't. Null when nothing has to be copied, 0 when nobody knows how long.
    function longestCopying(lines) {
        const each = {};
        const toMake = lines.filter(line => line.source === 'order');
        toMake.forEach(line => each[line.type_id] = (each[line.type_id] || 0) + (line.copying || 0));
        return toMake.length ? Math.max(...Object.values(each)) : null;
    }

    // What went wrong, in the server's words when it has some.
    function reason(xhr, otherwise) {
        const answer = xhr.responseJSON || {};
        const first = answer.errors ? Object.values(answer.errors)[0] : null;
        return (first && first[0]) || (xhr.status < 500 && answer.message) || otherwise;
    }

    function send(method, url, data) {
        return $.ajax({
            url: url,
            method: method,
            contentType: 'application/json',
            data: method === 'GET' ? data : JSON.stringify(data || {}),
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });
    }

    function toast(kind, message) {
        let holder = $('#bpToasts');
        if (!holder.length) holder = $('<div id="bpToasts" class="blueprint-manager-wrapper bp-toasts" role="status" aria-live="polite"></div>').appendTo('body');
        const note = $('<div class="alert alert-' + kind + '"></div>').text(message).appendTo(holder);
        setTimeout(() => note.fadeOut(200, () => note.remove()), kind === 'danger' ? 8000 : 4000);
    }

    // http pages have no clipboard API, and many SeAT installs run on http.
    function copy(text) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
        const box = $('<textarea style="position:fixed;opacity:0"></textarea>').val(text).appendTo($('.modal.show').get(0) || 'body').trigger('select');
        const done = document.execCommand('copy');
        box.remove();
        return done ? Promise.resolve() : Promise.reject();
    }

    function search($select, url, placeholder, extra) {
        $select.select2(Object.assign({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: placeholder,
            minimumInputLength: 2,
            dropdownParent: $select.closest('.bp-dropdown-holder'),
            ajax: { url: url, delay: 250, data: params => ({ q: params.term }) }
        }, extra || {}));
    }

    return { esc, fill, isk, shortIsk, when, howLong, longestCopying, reason, send, toast, copy, search };
})(jQuery);
