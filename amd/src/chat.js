// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * The assistant chat: sends messages, shows replies, and handles Confirm / Cancel.
 *
 * Replies arrive as HTML already cleaned by Moodle (format_text); what the user typed is shown
 * with textContent, never as HTML. Message markup matches templates/chat.mustache.
 *
 * @module     local_assistant/chat
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification', 'core/str', 'core/templates', 'core_ai/policy'],
function(Ajax, Notification, Str, Templates, PolicyModule) {

    const Policy = PolicyModule.default || PolicyModule;

    /** Same markup as templates/avatar.mustache. */
    const AVATAR = '<span class="local-assistant-avatar" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" ' +
        'height="16" focusable="false"><path fill="currentColor" d="M12 2l1.9 6.1L20 10l-6.1 1.9L12 18l-1.9-6.1L4 ' +
        '10l6.1-1.9zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg></span>';

    let root;
    let log;
    let input;
    let busy = false;
    let strings = {};
    let policyAccepted = false;

    /**
     * Create an element.
     *
     * @param {string} className Classes.
     * @param {string} [html] Inner HTML (only trusted, server-cleaned HTML).
     * @returns {HTMLElement}
     */
    const el = (className, html) => {
        const div = document.createElement('div');
        div.className = className;
        if (html !== undefined) {
            div.innerHTML = html;
        }
        return div;
    };

    /**
     * Scroll the messages to the newest one.
     */
    const scrollDown = () => {
        log.scrollTop = log.scrollHeight;
    };

    /**
     * Size the panel so it ends at the bottom of the window. The page itself doesn't scroll
     * (styles.css), so everything above the panel stays put and only the conversation scrolls.
     *
     * @param {boolean} [toEnd=true] Also jump to the newest message.
     */
    const fit = (toEnd = true) => {
        document.documentElement.classList.add('local-assistant-locked');
        const page = document.getElementById('page');
        if (page) {
            page.scrollTop = 0;
        }
        window.scrollTo(0, 0);
        document.documentElement.scrollTop = 0;
        const top = root.getBoundingClientRect().top;
        root.style.height = Math.max(288, window.innerHeight - top - 16) + 'px';
        if (toEnd) {
            scrollDown();
        }
    };

    /**
     * Add the user's message.
     *
     * @param {string} text What they typed.
     */
    const addUser = (text) => {
        const bubble = el('local-assistant-bubble local-assistant-user');
        bubble.textContent = text;
        const row = el('local-assistant-row local-assistant-row-user');
        row.append(bubble);
        log.append(row);
    };

    /**
     * Add an item from the server.
     *
     * @param {Object} item {type, html}
     */
    const addItem = (item) => {
        if (item.type === 'assistant') {
            const row = el('local-assistant-row', AVATAR);
            row.append(el('local-assistant-bubble local-assistant-assistant', item.html));
            log.append(row);
        } else if (item.type === 'tool') {
            log.append(el('local-assistant-tool', item.html));
        } else if (item.type === 'error') {
            const notice = el('local-assistant-notice local-assistant-error', item.html);
            notice.setAttribute('role', 'alert');
            log.append(notice);
        } else if (item.type === 'confirm') {
            const notice = el('local-assistant-notice local-assistant-confirm');
            const title = document.createElement('p');
            title.className = 'font-weight-bold fw-bold mb-1';
            title.textContent = strings.confirmtitle;
            notice.append(title);
            notice.insertAdjacentHTML('beforeend', item.html);
            const buttons = el('local-assistant-decide',
                '<button type="button" class="btn btn-sm btn-primary" data-action="approve"></button>' +
                '<button type="button" class="btn btn-sm btn-outline-secondary" data-action="cancel"></button>');
            buttons.dataset.region = 'decide';
            buttons.children[0].textContent = strings.confirm;
            buttons.children[1].textContent = strings.cancel;
            notice.append(buttons);
            log.append(notice);
            buttons.children[0].focus();
        } else if (item.type === 'user') {
            log.append(el('local-assistant-row local-assistant-row-user',
                '<div class="local-assistant-bubble local-assistant-user">' + item.html + '</div>'));
        }
    };

    /**
     * Show or hide the typing indicator and lock the controls while a request runs.
     *
     * @param {boolean} on True while working.
     */
    const setBusy = (on) => {
        busy = on;
        root.querySelector('[data-region="status"]').textContent = on ? strings.working : '';
        root.querySelectorAll('[data-action]').forEach((button) => {
            button.disabled = on;
        });
        const typing = log.querySelector('[data-region="typing"]');
        if (on && !typing) {
            const row = el('local-assistant-row', AVATAR +
                '<div class="local-assistant-bubble local-assistant-assistant local-assistant-typing">' +
                '<span></span><span></span><span></span></div>');
            row.dataset.region = 'typing';
            log.append(row);
        } else if (!on && typing) {
            typing.remove();
        }
        scrollDown();
    };

    /**
     * Call a web service and add the items it returns.
     *
     * @param {string} methodname local_assistant_send_message or local_assistant_decide.
     * @param {Object} args Arguments (conversationid and courseid are added).
     * @returns {Promise}
     */
    const call = async(methodname, args) => {
        setBusy(true);
        try {
            const response = await Ajax.call([{methodname, args: Object.assign({
                conversationid: parseInt(root.dataset.conversationid, 10),
                courseid: parseInt(root.dataset.courseid, 10),
            }, args)}])[0];
            root.dataset.conversationid = response.conversationid;
            setBusy(false);
            response.items.forEach(addItem);
        } catch (error) {
            setBusy(false);
            Notification.exception(error);
        }
        scrollDown();
    };

    /**
     * Grow the input with its text, up to the CSS max-height.
     */
    const autosize = () => {
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 2 + 'px';
    };

    /**
     * Send a message.
     *
     * @param {string} text The message.
     */
    const send = (text) => {
        text = text.trim();
        if (!text || busy || !policyAccepted) {
            return;
        }
        input.value = '';
        autosize();
        const empty = log.querySelector('[data-region="empty"]');
        if (empty) {
            empty.remove();
        }
        // A new message cancels waiting changes on the server; drop their buttons here too.
        log.querySelectorAll('[data-region="decide"]').forEach((buttons) => buttons.remove());
        addUser(text);
        call('local_assistant_send_message', {message: text}).then(() => input.focus()).catch(Notification.exception);
    };

    /**
     * Enable or disable the message box and send button.
     *
     * @param {boolean} on True to enable.
     */
    const setComposer = (on) => {
        input.disabled = !on;
        root.querySelector('[data-region="form"] [data-action="send"]').disabled = !on;
    };

    /**
     * Ask the user to accept Moodle's AI usage policy before the first message.
     *
     * @returns {Promise}
     */
    const checkPolicy = async() => {
        try {
            policyAccepted = await Policy.getPolicyStatus(M.cfg.userId);
        } catch (error) {
            Notification.exception(error);
            policyAccepted = false;
        }
        if (policyAccepted) {
            return;
        }
        setComposer(false);
        const {html, js} = await Templates.renderForPromise('core_ai/policyblock', {});
        const block = el('local-assistant-policy');
        block.dataset.region = 'policy';
        log.prepend(block);
        Templates.replaceNodeContents(block, html, js);
        block.querySelector('[data-action="accept"]')?.focus();
    };

    const init = async() => {
        root = document.querySelector('[data-region="local-assistant"]');
        if (!root) {
            return;
        }
        log = root.querySelector('[data-region="log"]');
        input = root.querySelector('[data-region="input"]');
        const keys = ['confirm', 'confirmtitle', 'working'].map((key) => ({key, component: 'local_assistant'}));
        keys.push({key: 'cancel', component: 'core'});
        const values = await Str.get_strings(keys);
        keys.forEach((k, i) => {
            strings[k.key] = values[i];
        });
        fit();
        await checkPolicy();
        window.addEventListener('resize', () => fit(false));
        // Opening or closing a side drawer moves the panel; refit when it finishes (not on every hover).
        document.addEventListener('transitionend', (e) => {
            if (e.target.matches && e.target.matches('.drawer, #page')) {
                fit(false);
            }
        });

        root.querySelector('[data-region="form"]').addEventListener('submit', (e) => {
            e.preventDefault();
            send(input.value);
        });
        input.addEventListener('input', autosize);
        input.addEventListener('keydown', (e) => {
            // Enter sends; Shift+Enter adds a new line.
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                e.preventDefault();
                send(input.value);
            }
        });
        log.addEventListener('click', (e) => {
            const button = e.target.closest('[data-action]');
            if (!button || busy) {
                return;
            }
            if (button.dataset.action === 'accept') {
                Policy.acceptPolicy().then(() => {
                    policyAccepted = true;
                    button.closest('[data-region="policy"]').remove();
                    setComposer(true);
                    input.focus();
                    return null;
                }).catch(Notification.exception);
            } else if (!policyAccepted) {
                return;
            } else if (button.dataset.action === 'suggest') {
                send(button.textContent);
            } else if (button.dataset.action === 'approve' || button.dataset.action === 'cancel') {
                button.closest('[data-region="decide"]').remove();
                call('local_assistant_decide', {approve: button.dataset.action === 'approve'}).catch(Notification.exception);
            }
        });
        if (policyAccepted) {
            input.focus();
        }
    };

    return {init: init};
});
