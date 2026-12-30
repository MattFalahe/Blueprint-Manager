/* The public shop. Runs without SeAT's scripts, as nobody here is signed in. */
(function () {
    'use strict';

    const shop = window.BlueprintShop, text = shop.text;
    const $ = id => document.getElementById(id);
    const PAGE = 48, COPIES_SHOWN = 3;
    const store = 'blueprint-shop-' + shop.slug;
    const types = new Map(shop.types.map(type => [type.id, type]));
    const opened = new Set();
    let branch = '', shown = PAGE, basket = [], sending = false, atBasket = false;
    let recipient = null, question = 0, soon = null;

    const esc = value => String(value ?? '').replace(/[&<>"']/g, mark => '&#' + mark.charCodeAt(0) + ';');
    const fill = (line, values) => line.replace(/:(\w+)/g, (all, key) => key in values ? values[key] : all);
    const isk = value => value === null ? text.on_request : value === 0 ? text.free : Number(value).toLocaleString('en-US') + ' ISK';
    const levels = copy => 'ME ' + copy.me + ', TE ' + copy.te + ', ' + fill(copy.runs === 1 ? text.run : text.runs, { count: copy.runs.toLocaleString('en-US') });
    const same = (line, copy) => line.me === copy.me && line.te === copy.te && line.runs === copy.runs;
    const copyOf = line => (types.get(line.type_id)?.copies || []).find(copy => same(line, copy));
    const inBasket = (id, copy) => basket.find(line => line.type_id === id && same(line, copy));
    const most = copy => Math.min(copy.free, shop.most.copies);

    function card(type) {
        const all = opened.has(type.id) ? type.copies : type.copies.slice(0, COPIES_SHOWN);
        const hidden = type.copies.length - all.length;
        return '<article class="shop-card"><div class="shop-card-top"><img src="https://images.evetech.net/types/' + type.id + '/bpc?size=64" alt="" width="64" height="64" loading="lazy">'
            + '<div><h3>' + esc(type.name) + '</h3><small class="shop-muted">' + esc(type.path) + '</small></div></div>'
            + all.map(copy => {
                const line = inBasket(type.id, copy), full = line && line.quantity >= most(copy);
                return '<div class="shop-copy"><div><strong>' + esc(isk(copy.price)) + '</strong><small class="shop-muted">' + esc(levels(copy)) + '</small><small class="shop-left">' + esc(fill(text.left, { count: copy.free })) + '</small></div>'
                    + '<button type="button" class="shop-add" data-add="' + type.id + ':' + copy.me + ':' + copy.te + ':' + copy.runs + '"' + (full ? ' disabled' : '') + ' title="' + esc(text.add) + '" aria-label="' + esc(text.add + ': ' + type.name + ', ' + levels(copy)) + '">' + (line ? line.quantity : '+') + '</button></div>';
            }).join('')
            + (hidden > 0 ? '<button type="button" class="shop-link" data-open="' + type.id + '">' + esc(fill(text.more_copies, { count: hidden })) + '</button>' : '')
            + '</article>';
    }

    function drawCards() {
        const words = $('shopSearch').value.toLowerCase().split(/\s+/).filter(Boolean);
        const found = shop.types.filter(type => (branch === '' || String(type.branch) === branch)
            && words.every(word => (type.name + ' ' + type.path).toLowerCase().includes(word)));
        $('shopCards').innerHTML = found.slice(0, shown).map(card).join('') || '<p class="shop-muted">' + esc(text.none_found) + '</p>';
        $('shopMore').hidden = found.length <= shown;
        $('shopMore').textContent = text.show_more + ' (' + (found.length - shown) + ')';
    }

    function place() {
        return shop.places.find(item => String(item.id) === $('basketPlace')?.value) || null;
    }

    function total() {
        const sum = basket.reduce((so_far, line) => {
            const price = copyOf(line).price;
            return so_far === null || price === null ? null : so_far + price * line.quantity;
        }, place()?.fee || 0);
        $('basketTotal').textContent = isk(sum);
        const copies = basket.reduce((count, line) => count + line.quantity, 0);
        $('shopJump').hidden = copies === 0 || atBasket;
        $('shopJump').textContent = shop.basket + ' (' + copies + ') ' + isk(sum);
    }

    function drawBasket() {
        $('basketEmpty').hidden = basket.length > 0;
        $('basketForm').hidden = basket.length === 0;
        $('basketLines').innerHTML = basket.map((line, at) => {
            const copy = copyOf(line), name = types.get(line.type_id).name;
            const step = (by, sign, label, off) => '<button type="button" class="shop-step" data-line="' + at + '" data-by="' + by + '" aria-label="' + esc(label + ': ' + name) + '"' + (off ? ' disabled' : '') + '>' + sign + '</button>';
            return '<li><div><strong>' + esc(name) + '</strong><small class="shop-muted">' + esc(levels(copy)) + ', ' + esc(isk(copy.price)) + (copy.price ? ' ' + esc(text.each) : '') + '</small></div>'
                + '<div class="shop-steps-row">' + step(-1, '&minus;', line.quantity > 1 ? text.less : text.remove, false) + '<span>' + line.quantity + '</span>' + step(1, '+', text.more, line.quantity >= most(copy)) + '</div></li>';
        }).join('');
        total();
        try {
            localStorage.setItem(store, JSON.stringify(basket));
        } catch (error) {
            // A private window may refuse. The basket then lasts as long as the page.
        }
    }

    function say(message) {
        $('basketError').hidden = !message;
        $('basketError').textContent = message || '';
    }

    function change(typeId, copy, by) {
        const line = inBasket(typeId, copy);
        if (!line && basket.length >= shop.most.lines) return say(text.full);
        const quantity = Math.min(most(copy), (line ? line.quantity : 0) + by);
        if (line && quantity < 1) basket = basket.filter(other => other !== line);
        else if (line) line.quantity = quantity;
        else basket.push({ type_id: typeId, me: copy.me, te: copy.te, runs: copy.runs, quantity: quantity });
        say('');
        drawBasket();
        drawCards();
    }

    // Kept from the last visit, less whatever has been sold since.
    function restore() {
        let kept = [];
        try {
            kept = JSON.parse(localStorage.getItem(store)) || [];
        } catch (error) {
            return;
        }
        if (!Array.isArray(kept)) return;
        const before = JSON.stringify(kept);
        basket = kept.filter(line => line && copyOf(line) && line.quantity > 0)
            .map(line => Object.assign({}, line, { quantity: Math.min(most(copyOf(line)), Math.floor(line.quantity)) }));
        if (JSON.stringify(basket) !== before && basket.length) say(text.changed);
    }

    $('shopCards').addEventListener('click', function (event) {
        const add = event.target.closest('[data-add]'), open = event.target.closest('[data-open]');
        if (open) {
            opened.add(Number(open.dataset.open));
            return drawCards();
        }
        if (!add) return;
        const [id, me, te, runs] = add.dataset.add.split(':').map(Number);
        change(id, types.get(id).copies.find(copy => same({ me, te, runs }, copy)), 1);
        // The cards were drawn again. Keep whoever uses the keyboard where they were.
        document.querySelector('[data-add="' + add.dataset.add + '"]')?.focus({ preventScroll: true });
    });
    $('basketLines').addEventListener('click', function (event) {
        const step = event.target.closest('[data-line]');
        if (step) {
            const line = basket[Number(step.dataset.line)];
            change(line.type_id, copyOf(line), Number(step.dataset.by));
        }
    });
    $('shopBranches').addEventListener('click', function (event) {
        const button = event.target.closest('[data-branch]');
        if (!button) return;
        branch = button.dataset.branch;
        this.querySelectorAll('button').forEach(other => other.classList.toggle('active', other === button));
        shown = PAGE;
        drawCards();
    });
    $('shopSearch').addEventListener('input', () => { shown = PAGE; drawCards(); });
    $('shopMore').addEventListener('click', () => { shown += PAGE; drawCards(); });

    if ($('basketPlace')) {
        const pickup = shop.places.some(item => item.kind === 'pickup');
        $('basketPlace').innerHTML = (pickup ? '' : '<option value="">' + esc(text.pick_up) + '</option>') + shop.places.map(item =>
            '<option value="' + item.id + '">' + esc(fill(text['at_' + item.kind], { place: item.name, fee: isk(item.fee) })) + '</option>').join('');
        $('basketPlace').addEventListener('change', total);
    }

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify(body)
    });

    // Only a name that was found can order.
    function lock() {
        $('basketSend').disabled = sending || (!shop.known && recipient === null);
    }

    function tell(line, bad) {
        $('basketFound').innerHTML = line ? '<p' + (bad ? ' class="bad"' : '') + '>' + esc(line) + '</p>' : '';
    }

    function drawFound(found) {
        const picture = one => 'https://images.evetech.net/' + (one.kind === 'corporation' ? 'corporations/' + one.id + '/logo' : 'characters/' + one.id + '/portrait') + '?size=64';
        $('basketFound').innerHTML = (found.length > 1 ? '<p>' + esc(text.which) + '</p>' : '') + found.map((one, at) =>
            '<label' + (one === recipient ? ' class="picked"' : '') + '>' + (found.length > 1 ? '<input type="radio" name="recipient" value="' + at + '"' + (one === recipient ? ' checked' : '') + '>' : '')
            + '<img src="' + picture(one) + '" alt="" width="32" height="32"><span><strong>' + esc(one.name) + '</strong><small>' + esc(text[one.kind]) + '</small></span>'
            + (one === recipient ? '<b class="tick" aria-hidden="true">&#10003;</b>' : '') + '</label>').join('');
        $('basketFound').querySelectorAll('input').forEach(input => input.addEventListener('change', function () {
            recipient = found[Number(this.value)];
            drawFound(found);
            $('basketFound').querySelector('input:checked').focus();
            lock();
        }));
    }

    async function lookUp() {
        const name = $('basketName').value.trim(), mine = ++question;
        if (name.length < 3) return tell('');
        tell(text.checking);
        let found = null, wrong = text.unchecked, again = true;
        try {
            const response = await post(shop.name, { name: name });
            const answer = await response.json().catch(() => ({}));
            if (response.ok) found = answer.found;
            else if (response.status === 419) [wrong, again] = [text.expired, false];
            else if (response.status === 422) [wrong, again] = [answer.errors ? Object.values(answer.errors)[0][0] : answer.message, false];
        } catch (error) {
            // Said below, and tried again.
        }
        // They typed on while this was being looked up.
        if (mine !== question) return;
        if (found === null) {
            tell(wrong, true);
            if (again) soon = setTimeout(lookUp, 20000);
            return;
        }
        if (!found.length) return tell(text.nobody, true);
        recipient = found.length === 1 ? found[0] : null;
        drawFound(found);
        lock();
    }

    if (!shop.known) {
        $('basketName').addEventListener('input', () => {
            clearTimeout(soon);
            question++;
            recipient = null;
            tell('');
            lock();
            soon = setTimeout(lookUp, 600);
        });
        // A browser can fill it in again after a reload.
        if ($('basketName').value.trim()) lookUp();
    }
    lock();

    $('basketForm').addEventListener('submit', async function (event) {
        event.preventDefault();
        if (sending) return;
        if (!shop.known && recipient === null) return say(text.need_name);
        sending = true;
        lock();
        say('');
        try {
            const response = await post(shop.send, {
                name: recipient?.name, kind: recipient?.kind, destination_id: Number($('basketPlace')?.value) || null, notes: $('basketNote').value.trim() || null, lines: basket
            });
            const answer = await response.json().catch(() => ({}));
            if (response.ok && answer.url) {
                basket = [];
                drawBasket();
                location.assign(answer.url);
                return;
            }
            say(response.status === 419 ? text.expired : response.status === 429 ? text.slow_down
                : (answer.errors ? Object.values(answer.errors)[0][0] : answer.message) || text.failed);
        } catch (error) {
            say(text.failed);
        }
        sending = false;
        lock();
    });

    // On a phone the basket is below the blueprints. The way there is no use once it's in view.
    new IntersectionObserver(seen => {
        atBasket = seen[seen.length - 1].isIntersecting;
        $('shopJump').hidden = atBasket || basket.length === 0;
    }).observe($('shopBasket'));

    restore();
    drawBasket();
    drawCards();
})();
