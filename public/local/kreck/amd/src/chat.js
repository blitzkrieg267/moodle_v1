// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * KRECK AI Assistant: floating chat drawer.
 *
 * Messages go to the session-only web service local_kreck_chat_send. Everything the assistant says is
 * written into the page with textContent / createElement, never innerHTML, so a reply can't inject markup.
 *
 * @module     local_kreck/chat
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Templates from 'core/templates';
import Policy from 'core_ai/policy';

const Selectors = {
    root: '[data-region="kreck-chat"]',
    panel: '[data-region="kreck-chat-panel"]',
    log: '[data-region="kreck-chat-log"]',
    form: '[data-region="kreck-chat-form"]',
    input: '[data-region="kreck-chat-input"]',
    open: '[data-action="kreck-chat-open"]',
    close: '[data-action="kreck-chat-close"]',
    newChat: '[data-action="kreck-chat-new"]',
    send: '[data-action="kreck-chat-send"]',
    policyAccept: '[data-action="accept"]',
    policyDecline: '[data-action="decline"]',
};

/**
 * Append a text block to a container as paragraphs/lists, with **bold** support. Never uses innerHTML.
 *
 * @param {HTMLElement} container
 * @param {string} text
 */
const renderText = (container, text) => {
    const addInline = (parent, line) => {
        line.split(/(\*\*[^*]+\*\*)/g).forEach((part) => {
            if (part.length > 4 && part.startsWith('**') && part.endsWith('**')) {
                const strong = document.createElement('strong');
                strong.textContent = part.slice(2, -2);
                parent.appendChild(strong);
            } else if (part !== '') {
                parent.appendChild(document.createTextNode(part));
            }
        });
    };

    let list = null;
    let listType = null;
    text.split(/\r?\n/).forEach((raw) => {
        const line = raw.trim();
        const bullet = line.match(/^[-*•]\s+(.*)$/);
        const numbered = line.match(/^\d+[.)]\s+(.*)$/);
        if (bullet || numbered) {
            const type = bullet ? 'ul' : 'ol';
            if (!list || listType !== type) {
                list = document.createElement(type);
                listType = type;
                container.appendChild(list);
            }
            const item = document.createElement('li');
            addInline(item, (bullet || numbered)[1]);
            list.appendChild(item);
            return;
        }
        list = null;
        listType = null;
        if (line === '') {
            return;
        }
        const p = document.createElement('p');
        addInline(p, line);
        container.appendChild(p);
    });
};

class KreckChat {

    /**
     * @param {HTMLElement} root The widget root.
     * @param {Object} config Settings from PHP.
     */
    constructor(root, config) {
        this.root = root;
        this.config = config;
        this.strings = config.strings;
        this.panel = root.querySelector(Selectors.panel);
        this.log = root.querySelector(Selectors.log);
        this.form = root.querySelector(Selectors.form);
        this.input = root.querySelector(Selectors.input);
        this.openButton = root.querySelector(Selectors.open);
        this.sendButton = root.querySelector(Selectors.send);
        this.pending = false;
        this.policyAccepted = !!config.policyaccepted;
        this.storageKey = 'local_kreck_chat:' + config.userid + ':' + M.cfg.sesskey;
        this.messages = [];
    }

    start() {
        this.restore();
        this.registerEvents();
        if (this.messages.length === 0) {
            this.addMessage('assistant', this.config.role === 'admin' ? this.strings.welcomeadmin : this.strings.welcome, false);
        }
        if (this.loadState().open) {
            this.openPanel(false);
        }
    }

    registerEvents() {
        this.openButton.addEventListener('click', () => this.togglePanel());
        this.root.querySelector(Selectors.close).addEventListener('click', () => this.closePanel(true));
        this.root.querySelector(Selectors.newChat).addEventListener('click', () => this.newChat());
        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submit();
        });
        this.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                e.preventDefault();
                this.submit();
            }
        });
        // Escape closes the panel wherever focus is, unless a Moodle modal is open on top of it.
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !this.panel.hidden && !document.querySelector('.modal.show')) {
                this.closePanel(true);
            }
        });
    }

    /**
     * Per-tab storage helpers. Storage can be unavailable (private mode, blocked): the chat still works.
     *
     * @returns {Object}
     */
    loadState() {
        try {
            return JSON.parse(window.sessionStorage.getItem(this.storageKey)) || {};
        } catch (e) {
            return {};
        }
    }

    saveState(extra = {}) {
        try {
            const state = Object.assign(this.loadState(), {messages: this.messages.slice(-40)}, extra);
            window.sessionStorage.setItem(this.storageKey, JSON.stringify(state));
        } catch (e) {
            // Ignore: transcript just won't survive a page change.
        }
    }

    restore() {
        const state = this.loadState();
        (state.messages || []).forEach((m) => this.addMessage(m.role, m.text, false));
    }

    togglePanel() {
        if (this.panel.hidden) {
            this.openPanel(true);
        } else {
            this.closePanel(true);
        }
    }

    openPanel(focus) {
        this.panel.hidden = false;
        this.openButton.setAttribute('aria-expanded', 'true');
        this.saveState({open: true});
        this.scrollToEnd();
        if (!this.policyAccepted) {
            this.showPolicy();
        } else if (focus) {
            this.input.focus();
        }
    }

    closePanel(returnFocus) {
        this.panel.hidden = true;
        this.openButton.setAttribute('aria-expanded', 'false');
        this.saveState({open: false});
        if (returnFocus) {
            this.openButton.focus();
        }
    }

    scrollToEnd() {
        this.log.scrollTop = this.log.scrollHeight;
    }

    /**
     * Add a message bubble.
     *
     * @param {string} role 'user', 'assistant' or 'error'
     * @param {string} text
     * @param {boolean} persist
     * @returns {HTMLElement}
     */
    addMessage(role, text, persist = true) {
        const bubble = document.createElement('div');
        bubble.className = 'kreck-chat-msg kreck-chat-msg-' + role;
        const who = document.createElement('span');
        who.className = 'kreck-chat-msg-who';
        who.textContent = role === 'user' ? this.strings.you : (role === 'error' ? this.strings.error : this.strings.assistant);
        bubble.appendChild(who);
        renderText(bubble, text);
        this.log.appendChild(bubble);
        if (persist) {
            this.messages.push({role, text});
            this.saveState();
        } else if (role !== 'error') {
            this.messages.push({role, text});
        }
        this.scrollToEnd();
        return bubble;
    }

    setPending(on) {
        this.pending = on;
        this.sendButton.disabled = on;
        this.input.disabled = on;
        this.log.setAttribute('aria-busy', on ? 'true' : 'false');
    }

    async submit() {
        const message = this.input.value.trim();
        if (this.pending || message === '') {
            return;
        }
        if (!this.policyAccepted) {
            this.showPolicy();
            return;
        }

        this.addMessage('user', message);
        this.input.value = '';
        this.setPending(true);
        const thinking = document.createElement('div');
        thinking.className = 'kreck-chat-msg kreck-chat-msg-assistant kreck-chat-msg-pending';
        thinking.textContent = this.strings.thinking;
        this.log.appendChild(thinking);
        this.scrollToEnd();

        try {
            const reply = await Ajax.call([{methodname: 'local_kreck_chat_send', args: {message}}])[0];
            thinking.remove();
            if (reply.success) {
                this.addMessage('assistant', reply.reply);
            } else if (reply.error === 'policy') {
                this.policyAccepted = false;
                this.showPolicy();
            } else {
                this.addMessage('error', reply.errormessage || this.strings.error, false);
            }
        } catch (e) {
            thinking.remove();
            this.addMessage('error', this.strings.neterror, false);
        } finally {
            this.setPending(false);
            if (!this.panel.hidden) {
                this.input.focus();
            }
        }
    }

    async newChat() {
        this.log.textContent = '';
        this.messages = [];
        this.saveState({messages: []});
        this.addMessage('assistant', this.config.role === 'admin' ? this.strings.welcomeadmin : this.strings.welcome, false);
        try {
            await Ajax.call([{methodname: 'local_kreck_chat_clear', args: {}}])[0];
        } catch (e) {
            Notification.exception(e);
        }
        this.input.focus();
    }

    /**
     * Show Moodle's own AI usage policy block (core_ai/policyblock) until accepted.
     */
    async showPolicy() {
        if (this.log.querySelector('.ai-policy-block')) {
            return;
        }
        try {
            const {html, js} = await Templates.renderForPromise('core_ai/policyblock', {});
            const holder = document.createElement('div');
            holder.setAttribute('data-region', 'kreck-chat-policy');
            this.log.appendChild(holder);
            Templates.replaceNodeContents(holder, html, js);
            holder.querySelector(Selectors.policyAccept).addEventListener('click', async(e) => {
                e.preventDefault();
                try {
                    await Policy.acceptPolicy();
                    this.policyAccepted = true;
                    holder.remove();
                    this.input.focus();
                } catch (error) {
                    Notification.exception(error);
                }
            });
            holder.querySelector(Selectors.policyDecline).addEventListener('click', (e) => {
                e.preventDefault();
                holder.remove();
                this.closePanel(true);
            });
            this.scrollToEnd();
        } catch (error) {
            Notification.exception(error);
        }
    }
}

/**
 * Entry point, called from the footer hook.
 *
 * @param {Object} config
 */
export const init = (config) => {
    const root = document.querySelector(Selectors.root);
    if (!root || root.dataset.kreckChatReady) {
        return;
    }
    root.dataset.kreckChatReady = '1';
    new KreckChat(root, config).start();
};
